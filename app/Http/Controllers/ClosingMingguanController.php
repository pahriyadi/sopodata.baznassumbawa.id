<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\ClosingMingguan;
use App\Models\ClosingMingguanItem;
use App\Models\KategoriPengeluaranAmil;
use App\Models\KeputusanPleno;
use App\Models\Mustahik;
use App\Models\PengajuanDanaAmil;
use App\Models\PengaturanDokumen;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\Sppd;
use App\Models\StatusBerkas;
use App\Models\SystemSetting;
use App\Models\TrackingBerkas;
use App\Support\DataTableHelper;
use App\Services\AdminNotificationService;
use App\Support\RekapPenyaluranHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClosingMingguanController extends Controller
{
    private function isClosingMingguanOpen(): bool
    {
        $setting = SystemSetting::first();

        return $setting
            ? $setting->isClosingOpenFor(auth()->user())
            : (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']) || (now('Asia/Makassar')->dayOfWeekIso === 4 && now('Asia/Makassar')->format('H:i') >= '08:00'));
    }

    private function ensureClosingScheduleOpen(?ClosingMingguan $closing = null): ?RedirectResponse
    {
        if ($closing && $closing->jenis_closing === 'harian') {
            return null;
        }

        if (! $this->isClosingMingguanOpen()) {
            $setting = SystemSetting::first();
            $hari = SystemSetting::namaHari((int) ($setting?->closing_hari ?: 4));
            $jam = $setting?->closing_jam_mulai ?: '08:00';

            return redirect()
                ->route('closing.index', ['tab' => 'harian'])
                ->with('error', "Tab Closing Mingguan hanya dibuka setiap hari {$hari} mulai pukul {$jam} WITA. Gunakan Closing Harian atau hubungi Admin / Pimpinan.");
        }

        return null;
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $canMingguan = \App\Support\RoleAccess::can($user, 'closing.mingguan');
        $canHarian = \App\Support\RoleAccess::can($user, 'closing.harian');
        $closingMingguanOpen = $this->isClosingMingguanOpen();

        $requestedTab = $request->query('tab');
        if (! $canMingguan && $canHarian) {
            $activeTab = 'harian';
        } elseif ($canMingguan && ! $canHarian) {
            $activeTab = 'mingguan';
        } else {
            $activeTab = in_array($requestedTab, ['mingguan', 'harian'], true)
                ? $requestedTab
                : ($closingMingguanOpen ? 'mingguan' : 'harian');
        }

        $closings = ClosingMingguan::with('bendahara')
            ->latest('tanggal_closing')
            ->paginate(12);

        // Kandidat siap closing mingguan: Permohonan Disetujui Rapat Pleno dan belum masuk closing manapun
        $siapClosing = KeputusanPleno::with(['permohonan.mustahik.desa.kecamatan', 'permohonan.mustahik.asnaf', 'permohonan.programBantuan', 'rapatPleno'])
            ->where('keputusan', 'Disetujui')
            ->whereHas('permohonan', fn ($q) => $q->whereDoesntHave('closingItem'))
            ->latest()
            ->get();

        // Kandidat siap closing harian: 1) Pengajuan Dana Amil (Diajukan/Disetujui) belum masuk closing
        $siapHarianDanaAmil = PengajuanDanaAmil::with('user')
            ->whereIn('status_pengajuan', ['Diajukan', 'Disetujui'])
            ->whereDoesntHave('closingItem')
            ->latest('tanggal_surat')
            ->get();

        // 2) Permohonan Mendesak / Perintah Pimpinan (Jalur Harian, tanpa pleno) belum masuk closing
        $siapHarianPermohonan = Permohonan::with(['mustahik.desa.kecamatan', 'mustahik.asnaf', 'programBantuan', 'jalurHarianBy'])
            ->where('is_jalur_harian', true)
            ->whereDoesntHave('closingItem')
            ->latest()
            ->get();

        // 3) SPPD (Draft / Disetujui) belum masuk closing
        $siapHarianSppd = Sppd::with('user')
            ->whereIn('status_sppd', ['Draft', 'Disetujui'])
            ->whereDoesntHave('closingItem')
            ->latest('tanggal_berangkat')
            ->get();

        $asnafs = Asnaf::orderBy('id')->get();
        $jenisDanaOptions = ClosingMingguanItem::JENIS_DANA_OPTIONS;
        $sifatOptions = ClosingMingguanItem::SIFAT_PENYALURAN_OPTIONS;
        $ikkOptions = ClosingMingguanItem::PROGRAM_PRIORITAS_IKK_OPTIONS;
        $kurbanOptions = ClosingMingguanItem::JENIS_HEWAN_KURBAN_OPTIONS;

        return view('closing.index', compact(
            'closings',
            'activeTab',
            'canMingguan',
            'canHarian',
            'closingMingguanOpen',
            'siapClosing',
            'siapHarianDanaAmil',
            'siapHarianPermohonan',
            'siapHarianSppd',
            'asnafs',
            'jenisDanaOptions',
            'sifatOptions',
            'ikkOptions',
            'kurbanOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(\App\Support\RoleAccess::can(auth()->user(), 'closing.mingguan'), 403, 'Anda tidak memiliki hak akses untuk Closing Mingguan.');

        if ($redirect = $this->ensureClosingScheduleOpen()) {
            return $redirect;
        }
        $validJenisDana = implode(',', array_keys(ClosingMingguanItem::JENIS_DANA_OPTIONS));
        $validSifat = implode(',', array_keys(ClosingMingguanItem::SIFAT_PENYALURAN_OPTIONS));
        $validIkk = implode(',', array_filter(array_keys(ClosingMingguanItem::PROGRAM_PRIORITAS_IKK_OPTIONS)));
        $validKurban = implode(',', array_filter(array_keys(ClosingMingguanItem::JENIS_HEWAN_KURBAN_OPTIONS)));

        $validated = $request->validate([
            'tanggal_closing' => ['required', 'date'],
            'periode_awal' => ['required', 'date'],
            'periode_akhir' => ['required', 'date', 'after_or_equal:periode_awal'],
            'keputusan_ids' => ['required', 'array', 'min:1'],
            'keputusan_ids.*' => ['exists:keputusan_plenos,id'],
            'items' => ['nullable', 'array'],
            'items.*.jenis_dana' => ['nullable', "in:{$validJenisDana}"],
            'items.*.asnaf_id' => ['nullable', 'exists:asnafs,id'],
            'items.*.is_dana_titipan' => ['nullable', 'boolean'],
            'items.*.sifat_penyaluran' => ['nullable', "in:{$validSifat}"],
            'items.*.program_prioritas_ikk' => ['nullable', "in:{$validIkk}"],
            'items.*.jenis_hewan_kurban' => ['nullable', "in:{$validKurban}"],
            'items.*.jumlah_ekor_kurban' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ], [
            'keputusan_ids.required' => 'Pilih minimal satu berkas hasil Rapat Pleno untuk dicairkan.',
        ]);

        $closing = DB::transaction(function () use ($validated) {
            $urut = ClosingMingguan::whereYear('tanggal_closing', date('Y'))->count() + 1;
            $kodeClosing = sprintf('CLS/%s/%s/M%02d', date('Y'), date('m'), $urut);

            $keputusans = KeputusanPleno::with(['permohonan.mustahik'])
                ->whereIn('id', $validated['keputusan_ids'])
                ->where('keputusan', 'Disetujui')
                ->get();

            $totalNominal = $keputusans->sum('nominal_disetujui');

            $closing = ClosingMingguan::create([
                'kode_closing' => $kodeClosing,
                'tanggal_closing' => $validated['tanggal_closing'],
                'periode_awal' => $validated['periode_awal'],
                'periode_akhir' => $validated['periode_akhir'],
                'bendahara_id' => auth()->id(),
                'total_nominal' => $totalNominal,
                'jumlah_berkas' => $keputusans->count(),
                'status_closing' => 'Dicairkan',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $statusClosing = StatusBerkas::where('kode_status', 'CLOSING_CAIR')->first();
            $itemInputs = $validated['items'] ?? [];

            foreach ($keputusans as $kep) {
                $permohonan = $kep->permohonan;
                if ($permohonan->closingItem()->exists()) {
                    continue;
                }

                $input = $itemInputs[$kep->id] ?? [];
                $jenisDana = $input['jenis_dana'] ?? 'zakat_maal';
                $isDanaTitipan = ! empty($input['is_dana_titipan']);

                ClosingMingguanItem::create([
                    'closing_mingguan_id' => $closing->id,
                    'permohonan_id' => $permohonan->id,
                    'keputusan_pleno_id' => $kep->id,
                    'nominal_cair' => $kep->nominal_disetujui,
                    'jenis_dana' => $jenisDana,
                    'is_dana_titipan' => $isDanaTitipan,
                    'sifat_penyaluran' => $input['sifat_penyaluran'] ?? 'pendistribusian',
                    'program_prioritas_ikk' => $input['program_prioritas_ikk'] ?: null,
                    'jenis_hewan_kurban' => $input['jenis_hewan_kurban'] ?: null,
                    'jumlah_ekor_kurban' => (int) ($input['jumlah_ekor_kurban'] ?? 0),
                ]);

                // Promosikan Calon Mustahik -> Mustahik Resmi BAZNAS & perbarui asnaf jika dipilih
                $mustahik = $permohonan->mustahik;
                $mustahikUpdates = [];
                if (! empty($input['asnaf_id']) && (int) $input['asnaf_id'] !== (int) $mustahik->asnaf_id) {
                    $mustahikUpdates['asnaf_id'] = (int) $input['asnaf_id'];
                }
                if ($mustahik->status_kepesertaan !== 'resmi') {
                    $resmiCount = Mustahik::withTrashed()->where('status_kepesertaan', 'resmi')->count() + 1;
                    $kodeResmi = $mustahik->kode_mustahik ?: 'MST-'.date('Y').'-'.str_pad((string) $resmiCount, 5, '0', STR_PAD_LEFT);
                    $mustahikUpdates['status_kepesertaan'] = 'resmi';
                    $mustahikUpdates['tanggal_resmi'] = $validated['tanggal_closing'];
                    $mustahikUpdates['kode_mustahik'] = $kodeResmi;
                }
                if ($mustahikUpdates) {
                    $mustahik->update($mustahikUpdates);
                }

                if ($statusClosing) {
                    $permohonan->update(['status_berkas_id' => $statusClosing->id]);
                    TrackingBerkas::create([
                        'permohonan_id' => $permohonan->id,
                        'status_berkas_id' => $statusClosing->id,
                        'user_id' => auth()->id(),
                        'keterangan' => "Masuk Closing Mingguan Bendahara ({$kodeClosing}) untuk pencairan Rp ".number_format((float) $kep->nominal_disetujui, 0, ',', '.').'.',
                        'tampil_ke_publik' => true,
                        'created_at' => now(),
                    ]);
                }
            }

            return $closing;
        });

        AdminNotificationService::dispatch(
            'closing',
            "Closing Mingguan {$closing->kode_closing}",
            "{$closing->jumlah_berkas} mustahik siap disalurkan senilai Rp ".number_format((float) $closing->total_nominal, 0, ',', '.').'.',
            route('closing.show', $closing)
        );

        return redirect()
            ->route('closing.show', $closing)
            ->with('success', "Closing Mingguan {$closing->kode_closing} berhasil dicatat. Calon Mustahik terpilih telah resmi menjadi Mustahik BAZNAS.");
    }

    public function storeHarian(Request $request): RedirectResponse
    {
        abort_unless(\App\Support\RoleAccess::can(auth()->user(), 'closing.harian'), 403, 'Anda tidak memiliki hak akses untuk Closing Harian.');

        $validated = $request->validate([
            'tanggal_closing' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
            'dana_amil_ids' => ['nullable', 'array'],
            'dana_amil_ids.*' => ['exists:pengajuan_dana_amils,id'],
            'dana_amil_nominal' => ['nullable', 'array'],
            'permohonan_ids' => ['nullable', 'array'],
            'permohonan_ids.*' => ['exists:permohonans,id'],
            'permohonan_nominal' => ['nullable', 'array'],
            'sppd_ids' => ['nullable', 'array'],
            'sppd_ids.*' => ['exists:sppds,id'],
            'sppd_nominal' => ['nullable', 'array'],
        ]);

        $danaAmilIds = collect($validated['dana_amil_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $permohonanIds = collect($validated['permohonan_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $sppdIds = collect($validated['sppd_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();

        if ($danaAmilIds->isEmpty() && $permohonanIds->isEmpty() && $sppdIds->isEmpty()) {
            return back()->with('error', 'Pilih minimal satu Pengajuan Dana Amil, SPPD, atau Permohonan Jalur Harian untuk di-closing.');
        }

        $closing = DB::transaction(function () use ($validated, $danaAmilIds, $permohonanIds, $sppdIds) {
            $tanggal = Carbon::parse($validated['tanggal_closing']);
            $urut = ClosingMingguan::where('jenis_closing', 'harian')
                ->whereDate('tanggal_closing', $tanggal->toDateString())
                ->count() + 1;
            $kodeClosing = sprintf('CLH/%s/%02d', $tanggal->format('Y/m/d'), $urut);

            $closing = ClosingMingguan::create([
                'kode_closing' => $kodeClosing,
                'jenis_closing' => 'harian',
                'tanggal_closing' => $tanggal->toDateString(),
                'periode_awal' => $tanggal->toDateString(),
                'periode_akhir' => $tanggal->toDateString(),
                'bendahara_id' => auth()->id(),
                'total_nominal' => 0,
                'jumlah_berkas' => 0,
                'status_closing' => 'Dicairkan',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $totalNominal = 0;
            $jumlahBerkas = 0;

            if ($danaAmilIds->isNotEmpty()) {
                $amils = PengajuanDanaAmil::whereIn('id', $danaAmilIds)->whereDoesntHave('closingItem')->get();
                $nominalInputs = $validated['dana_amil_nominal'] ?? [];

                foreach ($amils as $amil) {
                    $nom = (float) ($nominalInputs[$amil->id] ?? $amil->total_nominal);
                    ClosingMingguanItem::create([
                        'closing_mingguan_id' => $closing->id,
                        'pengajuan_dana_amil_id' => $amil->id,
                        'nominal_cair' => $nom,
                        'keterangan_item' => $amil->kategori_pengeluaran ?: $amil->perihal,
                        'sumber_dana' => 'amil',
                        'jenis_dana' => null,
                        'is_dana_titipan' => false,
                        'sifat_penyaluran' => 'pendistribusian',
                    ]);

                    $amil->update([
                        'total_nominal' => $nom,
                        'status_pengajuan' => 'Dicairkan',
                        'tanggal_persetujuan' => $amil->tanggal_persetujuan ?: now()->toDateString(),
                    ]);

                    $totalNominal += $nom;
                    $jumlahBerkas++;
                }
            }

            if ($permohonanIds->isNotEmpty()) {
                $statusClosing = StatusBerkas::where('kode_status', 'CLOSING')->first();
                $perms = Permohonan::with('mustahik')->whereIn('id', $permohonanIds)->whereDoesntHave('closingItem')->get();
                $permNominalInputs = $validated['permohonan_nominal'] ?? [];

                foreach ($perms as $permohonan) {
                    $nom = (float) ($permNominalInputs[$permohonan->id] ?? $permohonan->jalur_harian_nominal ?? 0);
                    ClosingMingguanItem::create([
                        'closing_mingguan_id' => $closing->id,
                        'permohonan_id' => $permohonan->id,
                        'nominal_cair' => $nom,
                        'keterangan_item' => $permohonan->jalur_harian_alasan ?: 'Jalur Harian / Perintah Pimpinan',
                        'sumber_dana' => 'zakat',
                        'jenis_dana' => 'zakat_maal',
                        'is_dana_titipan' => false,
                        'sifat_penyaluran' => 'pendistribusian',
                    ]);

                    if ($statusClosing) {
                        $permohonan->update(['status_berkas_id' => $statusClosing->id]);
                        TrackingBerkas::create([
                            'permohonan_id' => $permohonan->id,
                            'status_berkas_id' => $statusClosing->id,
                            'user_id' => auth()->id(),
                            'keterangan' => "Masuk Closing Harian ({$kodeClosing}) untuk pencairan Rp ".number_format($nom, 0, ',', '.').'.',
                            'tampil_ke_publik' => true,
                            'created_at' => now(),
                        ]);
                    }

                    $totalNominal += $nom;
                    $jumlahBerkas++;
                }
            }

            if ($sppdIds->isNotEmpty()) {
                $sppds = Sppd::whereIn('id', $sppdIds)->whereDoesntHave('closingItem')->get();
                $sppdNominalInputs = $validated['sppd_nominal'] ?? [];

                foreach ($sppds as $sppd) {
                    $nom = (float) ($sppdNominalInputs[$sppd->id] ?? $sppd->biaya_perjalanan);
                    $isAmil = ($sppd->sumber_dana ?? 'AMIL') === 'AMIL';

                    ClosingMingguanItem::create([
                        'closing_mingguan_id' => $closing->id,
                        'sppd_id' => $sppd->id,
                        'nominal_cair' => $nom,
                        'keterangan_item' => "SPPD {$sppd->nomor_sppd} — {$sppd->pegawai_nama} ({$sppd->tempat_tujuan})",
                        'sumber_dana' => $isAmil ? 'amil' : 'infak_sedekah',
                        'jenis_dana' => $isAmil ? null : 'infak_penyaluran',
                        'is_dana_titipan' => false,
                        'sifat_penyaluran' => 'pendistribusian',
                    ]);

                    $sppd->update([
                        'biaya_perjalanan' => $nom,
                        'status_sppd' => 'Selesai',
                    ]);

                    $totalNominal += $nom;
                    $jumlahBerkas++;
                }
            }

            $closing->update([
                'total_nominal' => $totalNominal,
                'jumlah_berkas' => $jumlahBerkas,
            ]);

            return $closing;
        });

        AdminNotificationService::dispatch(
            'closing',
            "Closing Harian {$closing->kode_closing}",
            "{$closing->jumlah_berkas} transaksi dicairkan senilai Rp ".number_format((float) $closing->total_nominal, 0, ',', '.').'.',
            route('closing.show', $closing)
        );

        return redirect()
            ->route('closing.show', $closing)
            ->with('success', "Closing Harian {$closing->kode_closing} berhasil dicatat.");
    }

    public function show(ClosingMingguan $closingMingguan): View|RedirectResponse
    {
        if ($redirect = $this->ensureClosingScheduleOpen($closingMingguan)) {
            return $redirect;
        }
        $closingMingguan->load([
            'bendahara',
            'items.permohonan.mustahik.desa.kecamatan',
            'items.permohonan.mustahik.asnaf',
            'items.permohonan.pemohon',
            'items.permohonan.programBantuan',
            'items.keputusanPleno',
            'items.pengajuanDanaAmil.user',
            'items.sppd.user',
        ]);

        $asnafs = Asnaf::orderBy('id')->get();
        $kategorisAmil = KategoriPengeluaranAmil::where('is_active', true)->orderBy('nama_kategori')->get();
        $sumberDanaOptions = ClosingMingguanItem::SUMBER_DANA_OPTIONS;
        $jenisDanaBySumber = ClosingMingguanItem::JENIS_DANA_BY_SUMBER;
        $jenisDanaOptions = ClosingMingguanItem::JENIS_DANA_OPTIONS;
        $sifatOptions = ClosingMingguanItem::SIFAT_PENYALURAN_OPTIONS;
        $ikkOptions = ClosingMingguanItem::PROGRAM_PRIORITAS_IKK_OPTIONS;
        $kurbanOptions = ClosingMingguanItem::JENIS_HEWAN_KURBAN_OPTIONS;
        $rekap = $this->buildRekapData($closingMingguan);
        $waGatewayReady = ! empty(SystemSetting::first()?->whatsapp_gateway_url);

        return view('closing.show', compact(
            'closingMingguan',
            'asnafs',
            'kategorisAmil',
            'sumberDanaOptions',
            'jenisDanaBySumber',
            'jenisDanaOptions',
            'sifatOptions',
            'ikkOptions',
            'kurbanOptions',
            'rekap',
            'waGatewayReady'
        ));
    }

    public function broadcastWa(Request $request, ClosingMingguan $closingMingguan): RedirectResponse
    {
        if ($redirect = $this->ensureClosingScheduleOpen($closingMingguan)) {
            return $redirect;
        }

        $setting = SystemSetting::first();
        if (! $setting || empty($setting->whatsapp_gateway_url)) {
            return back()->with('error', 'WhatsApp Gateway URL belum diisi di Pengaturan Sistem & API. Gunakan tombol "Salin Semua Nomor" atau ikon WA per baris untuk kirim langsung lewat WhatsApp Business.');
        }

        $validated = $request->validate([
            'hari_tanggal' => ['required', 'string', 'max:120'],
            'pukul' => ['required', 'string', 'max:60'],
            'lokasi' => ['required', 'string', 'max:255'],
            'template_pesan' => ['required', 'string'],
        ]);

        $closingMingguan->load(['items.permohonan.mustahik', 'items.permohonan.pemohon']);

        $sent = 0;
        $failed = 0;
        $visitedPhones = [];

        foreach ($closingMingguan->items as $item) {
            $rawPhone = $item->permohonan?->pemohon?->no_hp ?: $item->permohonan?->mustahik?->no_hp;
            $digits = preg_replace('/\D/', '', (string) $rawPhone);
            if (! $digits || strlen($digits) < 9) {
                continue;
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62'.$digits;
            }

            if (isset($visitedPhones[$digits])) {
                continue;
            }
            $visitedPhones[$digits] = true;

            $pesan = str_replace(
                ['{nama_pemohon}', '{nama_mustahik}', '{kode_tracking}', '{hari_tanggal}', '{pukul}', '{lokasi}'],
                [
                    $item->permohonan?->pemohon?->nama_lengkap ?? 'Bapak/Ibu',
                    $item->permohonan?->mustahik?->nama_lengkap ?? '-',
                    $item->permohonan?->kode_tracking ?? '-',
                    $validated['hari_tanggal'],
                    $validated['pukul'],
                    $validated['lokasi'],
                ],
                $validated['template_pesan']
            );

            $ok = AdminNotificationService::sendDirectWhatsApp(
                $digits,
                $pesan,
                'broadcast_ngabar',
                route('closing.show', $closingMingguan)
            );

            if ($ok) {
                $sent++;
            } else {
                $failed++;
            }
        }

        if ($sent === 0 && $failed === 0) {
            return back()->with('error', 'Tidak ada nomor WhatsApp valid yang ditemukan pada daftar closing ini.');
        }

        return back()->with('success', "Broadcast WA NGABAR selesai: {$sent} nomor terkirim, {$failed} gagal.");
    }

    public function update(Request $request, ClosingMingguan $closingMingguan): RedirectResponse
    {
        if ($redirect = $this->ensureClosingScheduleOpen($closingMingguan)) {
            return $redirect;
        }

        if (! auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return back()->with('error', 'Perubahan data Closing terkunci. Hanya Admin / Pimpinan yang berwenang.');
        }

        $validated = $request->validate([
            'tanggal_closing' => ['required', 'date'],
            'periode_awal' => ['required', 'date'],
            'periode_akhir' => ['required', 'date', 'after_or_equal:periode_awal'],
            'catatan' => ['nullable', 'string'],
        ]);

        $closingMingguan->update($validated);

        return back()->with('success', 'Informasi header Closing berhasil diperbarui.');
    }

    public function updateItem(Request $request, ClosingMingguan $closingMingguan, ClosingMingguanItem $item): RedirectResponse
    {
        if ($redirect = $this->ensureClosingScheduleOpen($closingMingguan)) {
            return $redirect;
        }

        if (! auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return back()->with('error', 'Perubahan item Closing Mingguan terkunci. Hanya Admin / Pimpinan yang berwenang mengubah riwayat closing.');
        }
        abort_unless((int) $item->closing_mingguan_id === (int) $closingMingguan->id, 404);

        $validSumber = implode(',', array_keys(ClosingMingguanItem::SUMBER_DANA_OPTIONS));
        $sumberDana = (string) $request->input('sumber_dana', 'zakat');
        $allowedJenisMap = ClosingMingguanItem::JENIS_DANA_BY_SUMBER[$sumberDana] ?? [];
        $validJenisDana = implode(',', array_keys($allowedJenisMap));
        $validSifat = implode(',', array_keys(ClosingMingguanItem::SIFAT_PENYALURAN_OPTIONS));
        $validIkk = implode(',', array_filter(array_keys(ClosingMingguanItem::PROGRAM_PRIORITAS_IKK_OPTIONS)));
        $validKurban = implode(',', array_filter(array_keys(ClosingMingguanItem::JENIS_HEWAN_KURBAN_OPTIONS)));

        $validated = $request->validate([
            'nominal_cair' => ['required', 'numeric', 'min:0'],
            'kategori_pengeluaran' => ['nullable', 'string', 'max:120'],
            'keterangan_item' => ['nullable', 'string', 'max:255'],
            'sumber_dana' => ['required', "in:{$validSumber}"],
            'jenis_dana' => $sumberDana === 'amil'
                ? ['nullable']
                : ['required', "in:{$validJenisDana}"],
            'asnaf_id' => ['nullable', 'exists:asnafs,id'],
            'is_dana_titipan' => ['nullable', 'boolean'],
            'sifat_penyaluran' => ['nullable', "in:{$validSifat}"],
            'program_prioritas_ikk' => ['nullable', "in:{$validIkk}"],
            'jenis_hewan_kurban' => ['nullable', "in:{$validKurban}"],
            'jumlah_ekor_kurban' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($closingMingguan, $item, $validated, $sumberDana) {
            $nominalCair = (float) $validated['nominal_cair'];

            $item->update([
                'nominal_cair' => $nominalCair,
                'keterangan_item' => ($validated['kategori_pengeluaran'] ?? null) ?: ($validated['keterangan_item'] ?? $item->keterangan_item),
                'sumber_dana' => $sumberDana,
                'jenis_dana' => $sumberDana === 'amil' ? null : ($validated['jenis_dana'] ?? null),
                'is_dana_titipan' => ! empty($validated['is_dana_titipan']),
                'sifat_penyaluran' => $validated['sifat_penyaluran'] ?? 'pendistribusian',
                'program_prioritas_ikk' => ($validated['program_prioritas_ikk'] ?? null) ?: null,
                'jenis_hewan_kurban' => ($validated['jenis_hewan_kurban'] ?? null) ?: null,
                'jumlah_ekor_kurban' => (int) ($validated['jumlah_ekor_kurban'] ?? 0),
            ]);

            if ($item->pengajuanDanaAmil) {
                $amilUpdate = ['total_nominal' => $nominalCair];
                if (! empty($validated['kategori_pengeluaran'])) {
                    $amilUpdate['kategori_pengeluaran'] = $validated['kategori_pengeluaran'];
                }
                $item->pengajuanDanaAmil->update($amilUpdate);
            }

            if ($item->sppd) {
                $item->sppd->update(['biaya_perjalanan' => $nominalCair]);
            }

            if (! empty($validated['asnaf_id']) && $item->permohonan?->mustahik) {
                $item->permohonan->mustahik->update([
                    'asnaf_id' => (int) $validated['asnaf_id'],
                ]);
            }

            $closingMingguan->update([
                'total_nominal' => $closingMingguan->items()->sum('nominal_cair'),
            ]);
        });

        return back()->with('success', 'Nominal & klasifikasi item closing berhasil diperbarui.');
    }

    public function data(Request $request): JsonResponse
    {
        $jenis = $request->query('jenis') === 'harian' ? 'harian' : 'mingguan';
        if ($jenis === 'mingguan' && ! $this->isClosingMingguanOpen()) {
            return response()->json(['message' => 'Jadwal Closing Mingguan sedang tutup.'], 403);
        }

        $canModify = (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);
        $query = ClosingMingguan::query()->with('bendahara')->where('jenis_closing', $jenis);

        return DataTableHelper::make(
            $request,
            $query,
            ['kode_closing', 'status_closing'],
            ['tanggal_closing', null, null, 'jumlah_berkas', 'total_nominal', null],
            function (ClosingMingguan $c) use ($canModify) {
                return [
                    'kode_closing' => $c->kode_closing,
                    'tanggal' => $c->tanggal_closing->format('d/m/Y'),
                    'periode' => $c->periode_awal->format('d/m/Y').' - '.$c->periode_akhir->format('d/m/Y'),
                    'bendahara' => $c->bendahara->name,
                    'jumlah_berkas' => $c->jumlah_berkas.' mustahik',
                    'total_nominal' => 'Rp '.number_format((float) $c->total_nominal, 0, ',', '.'),
                    'can_modify' => $canModify,
                    'show_url' => route('closing.show', $c),
                    'preview_url' => route('preview.closing-mingguan', $c),
                    'destroy_url' => route('closing.destroy', $c),
                ];
            }
        );
    }

    public function destroy(ClosingMingguan $closingMingguan): RedirectResponse
    {
        if ($redirect = $this->ensureClosingScheduleOpen($closingMingguan)) {
            return $redirect;
        }

        if (! auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return back()->with('error', 'Penghapusan riwayat Closing Mingguan terkunci. Hanya Admin / Pimpinan yang berwenang.');
        }
        $hasPenyaluran = $closingMingguan->items()
            ->whereHas('permohonan', fn ($q) => $q->whereHas('penyaluran'))
            ->exists();

        if ($hasPenyaluran) {
            return back()->with('error', 'Closing Mingguan tidak dapat dihapus karena sudah ada berkas yang direalisasikan penyalurannya.');
        }

        $closingMingguan->delete();

        return redirect()->route('closing.index')->with('success', 'Data closing mingguan berhasil dihapus.');
    }

    public function pdf(Request $request, ClosingMingguan $closingMingguan): Response|\Illuminate\Http\JsonResponse
    {
        $closingMingguan->load([
            'bendahara',
            'items.permohonan.mustahik.desa.kecamatan',
            'items.permohonan.mustahik.asnaf',
            'items.permohonan.programBantuan',
            'items.keputusanPleno',
        ]);

        $rekap = $this->buildRekapData($closingMingguan);
        $pengaturan = PengaturanDokumen::first();

        $pdf = Pdf::loadView('pdf.closing-mingguan', compact('closingMingguan', 'rekap', 'pengaturan'))->setPaper('a4', 'portrait');
        $safe = str_replace(['/', '\\'], '-', $closingMingguan->kode_closing);
        $filename = "Closing-Mingguan-{$safe}.pdf";

        if ($request->boolean('base64')) {
            return response()->json(['filename' => $filename, 'pdf' => base64_encode($pdf->output())]);
        }

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function buildRekapData(ClosingMingguan $closingMingguan): array
    {
        $tahunIni = (int) $closingMingguan->tanggal_closing->year;
        $tahunLalu = $tahunIni - 1;
        $bulanInt = (int) $closingMingguan->tanggal_closing->month;
        $bulanLabel = $closingMingguan->tanggal_closing->copy()->locale('id')->translatedFormat('F');

        $prevItems = ClosingMingguanItem::with([
            'permohonan.mustahik.asnaf',
            'permohonan.programBantuan',
        ])
            ->whereHas('closingMingguan', fn ($q) => $q
                ->whereYear('tanggal_closing', $tahunLalu)
                ->whereMonth('tanggal_closing', $bulanInt)
            )
            ->get();

        return RekapPenyaluranHelper::build(
            RekapPenyaluranHelper::mapClosingItems($closingMingguan->items),
            RekapPenyaluranHelper::mapClosingItems($prevItems),
            $tahunIni,
            $tahunLalu,
            $bulanLabel
        );
    }
}
