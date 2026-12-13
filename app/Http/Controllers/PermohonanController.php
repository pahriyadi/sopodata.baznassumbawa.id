<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\Jabatan;
use App\Models\JenisPermohonan;
use App\Models\Kecamatan;
use App\Models\LampiranPermohonan;
use App\Models\Mustahik;
use App\Models\Pemohon;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\ReferensiDokumen;
use App\Models\StatusBerkas;
use App\Models\SuratPermohonan;
use App\Models\TrackingBerkas;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Support\DataTableHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PermohonanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusId = $request->query('status_berkas_id');
        $programId = $request->query('program_bantuan_id');

        $permohonans = Permohonan::with([
            'mustahik.desa.kecamatan',
            'pemohon',
            'jenisPermohonan',
            'programBantuan',
            'statusBerkas',
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nomor_registrasi', 'like', "%{$search}%")
                        ->orWhere('kode_tracking', 'like', "%{$search}%")
                        ->orWhere('perihal', 'like', "%{$search}%")
                        ->orWhereHas('mustahik', fn ($m) => $m->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
                });
            })
            ->when($statusId, fn ($q) => $q->where('status_berkas_id', $statusId))
            ->when($programId, fn ($q) => $q->where('program_bantuan_id', $programId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = StatusBerkas::orderBy('urutan')->get();
        $programs = ProgramBantuan::where('is_active', true)->orderBy('nama_program')->get();

        return view('permohonan.index', compact('permohonans', 'statuses', 'programs', 'search', 'statusId', 'programId'));
    }

    public function data(Request $request): JsonResponse
    {
        $statusId = $request->query('status_berkas_id');
        $programId = $request->query('program_bantuan_id');

        $query = Permohonan::query()
            ->with(['mustahik.desa.kecamatan', 'pemohon', 'jenisPermohonan', 'programBantuan', 'statusBerkas', 'keputusanPlenos.rapatPleno', 'closingItem', 'penyaluran'])
            ->when($statusId, fn ($q) => $q->where('status_berkas_id', $statusId))
            ->when($programId, fn ($q) => $q->where('program_bantuan_id', $programId));

        return DataTableHelper::make(
            $request,
            $query,
            ['nomor_registrasi', 'kode_tracking', 'perihal'],
            ['tanggal_pengajuan', null, null, null, null, null],
            function (Permohonan $item) {
                return [
                    'id' => $item->id,
                    'kode_tracking' => $item->kode_tracking,
                    'nomor_registrasi' => $item->nomor_registrasi,
                    'tanggal' => $item->tanggal_pengajuan->format('d/m/Y'),
                    'mustahik_nama' => $item->mustahik->nama_lengkap,
                    'mustahik_nik' => $item->mustahik->nik,
                    'mustahik_hp' => $item->mustahik->no_hp ?: '-',
                    'mustahik_tipe' => $item->mustahik->tipe_mustahik ?? 'perorangan',
                    'mustahik_kategori' => $item->mustahik->kategori_lembaga,
                    'wilayah' => ($item->mustahik->desa->nama_desa ?? '-').', Kec. '.($item->mustahik->desa->kecamatan->nama_kecamatan ?? '-'),
                    'pemohon_nama' => $item->pemohon->nama_lengkap,
                    'pemohon_hp' => $item->pemohon->no_hp ?: '-',
                    'pemohon_hubungan' => $item->pemohon->hubungan_mustahik,
                    'program' => $item->programBantuan->nama_program,
                    'jenis' => $item->jenisPermohonan->nama_jenis,
                    'perihal' => $item->perihal ?: '-',
                    'status_id' => $item->status_berkas_id,
                    'status' => $item->statusBerkas->nama_status,
                    'is_jalur_harian' => (bool) $item->is_jalur_harian,
                    'status_url' => route('permohonan.status', $item),
                    'show_url' => route('permohonan.show', $item),
                    'edit_url' => route('permohonan.edit', $item),
                    'can_edit' => ! $item->isLockedForEdit(auth()->user()),
                    'can_delete' => $item->canBeDeletedBy(auth()->user()),
                    'destroy_url' => route('permohonan.destroy', $item),
                    'preview_tracking_url' => route('preview.tracking-card', $item),
                ];
            },
            function ($q, $searchValue) {
                $q->orWhereHas('mustahik', fn ($m) => $m->where('nama_lengkap', 'like', "%{$searchValue}%")->orWhere('nik', 'like', "%{$searchValue}%"));
            }
        );
    }

    public function create(): View
    {
        $kecamatans = Kecamatan::with(['desas' => fn ($q) => $q->orderBy('nama_desa')])->orderBy('nama_kecamatan')->get();
        $asnafs = Asnaf::orderBy('id')->get();
        $jenisPermohonans = JenisPermohonan::with(['programBantuan', 'referensiDokumens'])->where('is_active', true)->orderBy('nama_jenis')->get();
        $referensiDokumens = ReferensiDokumen::where('is_active', true)->orderBy('nama_dokumen')->get();

        return view('permohonan.create', compact('kecamatans', 'asnafs', 'jenisPermohonans', 'referensiDokumens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isLembaga = $request->input('mustahik_tipe', 'perorangan') === 'lembaga';

        $validated = $request->validate([
            // Mustahik
            'mustahik_tipe' => ['required', 'in:perorangan,lembaga'],
            'mustahik_kategori_lembaga' => [$isLembaga ? 'required' : 'nullable', 'string', 'max:60'],
            'mustahik_nik' => [$isLembaga ? 'nullable' : 'required', 'digits:16'],
            'mustahik_no_kk' => [$isLembaga ? 'nullable' : 'required', 'digits:16'],
            'mustahik_nama' => ['required', 'string', 'max:150'],
            'mustahik_jk' => [$isLembaga ? 'nullable' : 'required', 'in:L,P'],
            'mustahik_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'mustahik_tanggal_lahir' => ['nullable', 'date'],
            'mustahik_no_hp' => ['nullable', 'string', 'max:20'],
            'mustahik_alamat' => ['required', 'string'],
            'mustahik_desa_id' => ['required', 'exists:desas,id'],
            'mustahik_asnaf_id' => ['nullable', 'exists:asnafs,id'],
            'mustahik_pekerjaan' => ['nullable', 'string', 'max:100'],

            // Pemohon / Pendamping
            'pemohon_sama_mustahik' => ['nullable', 'boolean'],
            'pemohon_nik' => ['nullable', 'digits:16'],
            'pemohon_nama' => ['required_without:pemohon_sama_mustahik', 'nullable', 'string', 'max:150'],
            'pemohon_no_hp' => ['required_without:pemohon_sama_mustahik', 'nullable', 'string', 'max:20'],
            'pemohon_alamat' => ['nullable', 'string'],
            'pemohon_desa_id' => ['nullable', 'exists:desas,id'],
            'pemohon_hubungan' => ['required', 'string', 'max:50'],
            'pemohon_lembaga' => ['nullable', 'string', 'max:150'],

            // Permohonan
            'tanggal_pengajuan' => ['required', 'date'],
            'jenis_permohonan_id' => ['required', 'exists:jenis_permohonans,id'],
            'perihal' => ['required', 'string', 'max:255'],
            'catatan_admin' => ['nullable', 'string'],
            'diagnosa_sakit' => ['nullable', 'string', 'max:150'],
            'tindakan_perawatan' => ['nullable', 'string', 'max:150'],
            'rumah_sakit' => ['nullable', 'string', 'max:150'],
            'lokasi_usaha' => ['nullable', 'string', 'max:200'],

            // Lampiran Dinamis
            'dokumen_ids' => ['nullable', 'array'],
            'dokumen_ids.*' => ['exists:referensi_dokumens,id'],
            'dokumen_files' => ['nullable', 'array'],
            'dokumen_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'mustahik_nik.digits' => 'NIK Mustahik harus tepat 16 digit angka.',
            'mustahik_no_kk.required' => 'Nomor KK wajib diisi (16 digit) untuk deteksi 1 keluarga.',
            'mustahik_no_kk.digits' => 'Nomor KK harus tepat 16 digit angka.',
            'dokumen_files.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_files.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ]);

        $permohonan = DB::transaction(function () use ($validated, $request, $isLembaga) {
            $userId = auth()->id();

            // 1. Upsert Calon Mustahik (Perorangan by NIK, Lembaga/Masjid/Kegiatan by Nama + Desa)
            if ($isLembaga) {
                $mustahik = Mustahik::withTrashed()
                    ->where('tipe_mustahik', 'lembaga')
                    ->where('desa_id', $validated['mustahik_desa_id'])
                    ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [mb_strtolower(trim($validated['mustahik_nama']))])
                    ->first();
            } else {
                $mustahik = Mustahik::withTrashed()->where('nik', $validated['mustahik_nik'])->first();
            }

            if ($mustahik && $mustahik->trashed()) {
                $mustahik->restore();
            }
            if (! $mustahik) {
                $mustahikCount = Mustahik::withTrashed()->count() + 1;
                $prefix = $isLembaga ? 'CLN-LMB-' : 'CMST-';
                $mustahik = Mustahik::create([
                    'kode_mustahik' => null,
                    'kode_calon' => $prefix.date('Y').'-'.str_pad((string) $mustahikCount, 5, '0', STR_PAD_LEFT),
                    'tipe_mustahik' => $isLembaga ? 'lembaga' : 'perorangan',
                    'kategori_lembaga' => $isLembaga ? ($validated['mustahik_kategori_lembaga'] ?? null) : null,
                    'nik' => $isLembaga ? null : $validated['mustahik_nik'],
                    'no_kk' => $isLembaga ? null : ($validated['mustahik_no_kk'] ?? null),
                    'nama_lengkap' => trim($validated['mustahik_nama']),
                    'jenis_kelamin' => $isLembaga ? null : $validated['mustahik_jk'],
                    'tempat_lahir' => $isLembaga ? null : ($validated['mustahik_tempat_lahir'] ?? null),
                    'tanggal_lahir' => $isLembaga ? null : ($validated['mustahik_tanggal_lahir'] ?? null),
                    'no_hp' => $validated['mustahik_no_hp'] ?? null,
                    'alamat' => $validated['mustahik_alamat'],
                    'desa_id' => $validated['mustahik_desa_id'],
                    'asnaf_id' => $validated['mustahik_asnaf_id'] ?? null,
                    'status_kepesertaan' => 'calon',
                    'pekerjaan' => $isLembaga ? null : ($validated['mustahik_pekerjaan'] ?? null),
                    'created_by' => $userId,
                ]);
            } else {
                $mustahik->update([
                    'tipe_mustahik' => $isLembaga ? 'lembaga' : 'perorangan',
                    'kategori_lembaga' => $isLembaga ? ($validated['mustahik_kategori_lembaga'] ?? $mustahik->kategori_lembaga) : null,
                    'nama_lengkap' => trim($validated['mustahik_nama']),
                    'no_hp' => $validated['mustahik_no_hp'] ?? $mustahik->no_hp,
                    'alamat' => $validated['mustahik_alamat'],
                    'desa_id' => $validated['mustahik_desa_id'],
                    'asnaf_id' => $validated['mustahik_asnaf_id'] ?? $mustahik->asnaf_id,
                    'pekerjaan' => $isLembaga ? null : ($validated['mustahik_pekerjaan'] ?? $mustahik->pekerjaan),
                ]);
            }

            // 2. Pemohon / Pendamping (Untuk Lembaga wajib diisi pengurus/penanggung jawab)
            $isSame = $isLembaga ? false : $request->boolean('pemohon_sama_mustahik');
            $pemohon = Pemohon::create([
                'nik' => $isSame ? $mustahik->nik : ($validated['pemohon_nik'] ?? null),
                'nama_lengkap' => $isSame ? $mustahik->nama_lengkap : $validated['pemohon_nama'],
                'no_hp' => $isSame ? ($mustahik->no_hp ?? '-') : $validated['pemohon_no_hp'],
                'alamat' => $isSame ? $mustahik->alamat : ($validated['pemohon_alamat'] ?? null),
                'desa_id' => $isSame ? $mustahik->desa_id : ($validated['pemohon_desa_id'] ?? null),
                'hubungan_mustahik' => $isSame ? 'Diri Sendiri' : $validated['pemohon_hubungan'],
                'nama_lembaga' => $isSame ? null : ($validated['pemohon_lembaga'] ?? null),
                'created_by' => $userId,
            ]);

            // 3. Permohonan
            $jenis = JenisPermohonan::findOrFail($validated['jenis_permohonan_id']);
            $statusAwal = StatusBerkas::where('kode_status', 'REGISTRASI')->firstOrFail();

            $urut = Permohonan::withTrashed()->whereYear('created_at', date('Y'))->count() + 1;
            $nomorRegistrasi = sprintf('REG/BAZNAS-SBW/%s/%s/%04d', date('Y'), date('m'), $urut);
            $kodeTracking = 'SBW-'.strtoupper(Str::random(6));

            $permohonan = Permohonan::create([
                'nomor_registrasi' => $nomorRegistrasi,
                'kode_tracking' => $kodeTracking,
                'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
                'pemohon_id' => $pemohon->id,
                'mustahik_id' => $mustahik->id,
                'jenis_permohonan_id' => $jenis->id,
                'program_bantuan_id' => $jenis->program_bantuan_id,
                'perihal' => $validated['perihal'],
                'status_berkas_id' => $statusAwal->id,
                'admin_registrasi_id' => $userId,
                'catatan_admin' => $validated['catatan_admin'] ?? null,
            ]);

            // 4. Lampiran Dokumen Dinamis
            $dokIds = $validated['dokumen_ids'] ?? [];
            $files = $request->file('dokumen_files', []);
            if (! empty($dokIds)) {
                $refMap = ReferensiDokumen::whereIn('id', $dokIds)->get()->keyBy('id');
                foreach ($dokIds as $dokId) {
                    $ref = $refMap->get($dokId);
                    if (! $ref) {
                        continue;
                    }
                    $filePath = null;
                    if (isset($files[$dokId]) && $files[$dokId]->isValid()) {
                        $filePath = $files[$dokId]->store("lampiran/{$permohonan->id}", 'public');
                    }
                    LampiranPermohonan::create([
                        'permohonan_id' => $permohonan->id,
                        'referensi_dokumen_id' => $ref->id,
                        'nama_dokumen' => $ref->nama_dokumen,
                        'file_path' => $filePath,
                        'is_verified' => true,
                        'verified_by' => $userId,
                        'verified_at' => now(),
                    ]);
                }
            }

            // 5. Initial Surat Permohonan Record
            SuratPermohonan::create([
                'permohonan_id' => $permohonan->id,
                'tanggal_surat' => $validated['tanggal_pengajuan'],
                'asal_surat' => $pemohon->nama_lembaga ?: $pemohon->nama_lengkap,
                'perihal' => $validated['perihal'],
                'diagnosa_sakit' => $validated['diagnosa_sakit'] ?? null,
                'tindakan_perawatan' => $validated['tindakan_perawatan'] ?? null,
                'rumah_sakit' => $validated['rumah_sakit'] ?? null,
                'lokasi_usaha' => $validated['lokasi_usaha'] ?? null,
                'created_by' => $userId,
            ]);

            // 6. Initial Tracking Berkas
            TrackingBerkas::create([
                'permohonan_id' => $permohonan->id,
                'status_berkas_id' => $statusAwal->id,
                'user_id' => $userId,
                'keterangan' => 'Berkas permohonan telah diregistrasi oleh Admin Layanan.',
                'tampil_ke_publik' => true,
                'created_at' => now(),
            ]);

            return $permohonan;
        });

        if ($request->boolean('_embed')) {
            return redirect()
                ->route('permohonan.show', ['permohonan' => $permohonan, 'embed' => 1])
                ->with('success', "Permohonan berhasil diregistrasi! Nomor: {$permohonan->nomor_registrasi} | Kode Tracking: {$permohonan->kode_tracking}");
        }

        return redirect()
            ->route('permohonan.show', $permohonan)
            ->with('success', "Permohonan berhasil diregistrasi! Nomor: {$permohonan->nomor_registrasi} | Kode Tracking: {$permohonan->kode_tracking}");
    }

    public function show(Permohonan $permohonan): View
    {
        $permohonan->load([
            'mustahik.desa.kecamatan',
            'mustahik.asnaf',
            'pemohon.desa.kecamatan',
            'jenisPermohonan',
            'programBantuan',
            'statusBerkas',
            'adminRegistrasi',
            'lampirans.referensiDokumen',
            'trackingBerkas.statusBerkas',
            'trackingBerkas.user',
            'suratPermohonan',
            'lembarDisposisis.dariUser',
            'lembarDisposisis.kepadaJabatan',
            'lembarDisposisis.kepadaUser',
            'suratRekomendasi.penandatangan',
            'rumahSinggah',
            'latestKeputusanPleno.rapatPleno',
            'closingItem.closingMingguan',
            'penyaluran.petugasPenyalur',
        ]);

        $statuses = StatusBerkas::orderBy('urutan')->get();
        $jabatans = Jabatan::where('is_active', true)->orderBy('urutan_hierarki')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();
        $asnafs = Asnaf::orderBy('id')->get();

        return view('permohonan.show', compact('permohonan', 'statuses', 'jabatans', 'users', 'asnafs'));
    }

    public function updateStatus(Request $request, Permohonan $permohonan): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status_berkas_id' => ['required', 'exists:status_berkas,id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'tampil_ke_publik' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($permohonan, $validated, $request) {
            $permohonan->update([
                'status_berkas_id' => $validated['status_berkas_id'],
            ]);

            TrackingBerkas::create([
                'permohonan_id' => $permohonan->id,
                'status_berkas_id' => $validated['status_berkas_id'],
                'user_id' => auth()->id(),
                'keterangan' => $validated['keterangan'] ?? null,
                'tampil_ke_publik' => $request->boolean('tampil_ke_publik', true),
                'created_at' => now(),
            ]);
        });

        if ($request->expectsJson()) {
            $permohonan->load('statusBerkas');

            return response()->json([
                'ok' => true,
                'status_id' => $permohonan->status_berkas_id,
                'status' => $permohonan->statusBerkas->nama_status,
                'message' => 'Progres status berkas berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Progres status berkas berhasil diperbarui.');
    }

    public function toggleLampiran(LampiranPermohonan $lampiran): RedirectResponse
    {
        $newState = ! $lampiran->is_verified;
        $lampiran->update([
            'is_verified' => $newState,
            'verified_by' => $newState ? auth()->id() : null,
            'verified_at' => $newState ? now() : null,
        ]);

        return back()->with('success', 'Status verifikasi lampiran diperbarui.');
    }

    public function edit(Permohonan $permohonan): View|RedirectResponse
    {
        if ($permohonan->isLockedForEdit(auth()->user())) {
            return redirect()
                ->route('permohonan.show', $permohonan)
                ->with('error', 'Permohonan tidak dapat diedit karena sudah selesai melalui Rapat Pleno atau masuk tahap pencairan.');
        }

        $permohonan->load([
            'mustahik.desa.kecamatan',
            'pemohon',
            'jenisPermohonan',
            'programBantuan',
            'lampirans',
            'suratPermohonan',
        ]);
        $kecamatans = Kecamatan::with(['desas' => fn ($q) => $q->orderBy('nama_desa')])->orderBy('nama_kecamatan')->get();
        $jenisPermohonans = JenisPermohonan::with(['programBantuan', 'referensiDokumens'])->where('is_active', true)->orderBy('nama_jenis')->get();
        $referensiDokumens = ReferensiDokumen::where('is_active', true)->orderBy('nama_dokumen')->get();

        return view('permohonan.edit', compact('permohonan', 'kecamatans', 'jenisPermohonans', 'referensiDokumens'));
    }

    public function update(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if ($permohonan->isLockedForEdit(auth()->user())) {
            return redirect()
                ->route('permohonan.show', $permohonan)
                ->with('error', 'Permohonan tidak dapat diubah karena sudah selesai melalui Rapat Pleno atau masuk tahap pencairan.');
        }

        $isLembaga = $request->input('mustahik_tipe', $permohonan->mustahik->tipe_mustahik ?? 'perorangan') === 'lembaga';

        $validated = $request->validate([
            // Mustahik
            'mustahik_tipe' => ['required', 'in:perorangan,lembaga'],
            'mustahik_kategori_lembaga' => [$isLembaga ? 'required' : 'nullable', 'string', 'max:60'],
            'mustahik_nik' => [$isLembaga ? 'nullable' : 'required', 'digits:16', 'unique:mustahiks,nik,'.$permohonan->mustahik_id],
            'mustahik_no_kk' => [$isLembaga ? 'nullable' : 'required', 'digits:16'],
            'mustahik_nama' => ['required', 'string', 'max:150'],
            'mustahik_jk' => [$isLembaga ? 'nullable' : 'required', 'in:L,P'],
            'mustahik_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'mustahik_tanggal_lahir' => ['nullable', 'date'],
            'mustahik_no_hp' => ['nullable', 'string', 'max:20'],
            'mustahik_alamat' => ['required', 'string'],
            'mustahik_desa_id' => ['required', 'exists:desas,id'],
            'mustahik_pekerjaan' => ['nullable', 'string', 'max:100'],

            // Pemohon / Pendamping
            'pemohon_sama_mustahik' => ['nullable', 'boolean'],
            'pemohon_nik' => ['nullable', 'digits:16'],
            'pemohon_nama' => ['required_without:pemohon_sama_mustahik', 'nullable', 'string', 'max:150'],
            'pemohon_no_hp' => ['required_without:pemohon_sama_mustahik', 'nullable', 'string', 'max:20'],
            'pemohon_alamat' => ['nullable', 'string'],
            'pemohon_hubungan' => ['required', 'string', 'max:50'],
            'pemohon_lembaga' => ['nullable', 'string', 'max:150'],

            // Permohonan
            'tanggal_pengajuan' => ['required', 'date'],
            'jenis_permohonan_id' => ['required', 'exists:jenis_permohonans,id'],
            'perihal' => ['required', 'string', 'max:255'],
            'catatan_admin' => ['nullable', 'string'],
            'diagnosa_sakit' => ['nullable', 'string', 'max:150'],
            'tindakan_perawatan' => ['nullable', 'string', 'max:150'],
            'rumah_sakit' => ['nullable', 'string', 'max:150'],
            'lokasi_usaha' => ['nullable', 'string', 'max:200'],

            // Lampiran Dinamis
            'dokumen_ids' => ['nullable', 'array'],
            'dokumen_ids.*' => ['exists:referensi_dokumens,id'],
            'dokumen_files' => ['nullable', 'array'],
            'dokumen_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'mustahik_nik.digits' => 'NIK Mustahik harus tepat 16 digit angka.',
            'mustahik_nik.unique' => 'NIK tersebut sudah terdaftar pada data mustahik lain.',
            'mustahik_no_kk.required' => 'Nomor KK wajib diisi (16 digit) untuk deteksi 1 keluarga.',
            'mustahik_no_kk.digits' => 'Nomor KK harus tepat 16 digit angka.',
            'dokumen_files.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_files.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($validated, $request, $permohonan, $isLembaga) {
            $userId = auth()->id();

            // 1. Update Mustahik
            $mustahik = $permohonan->mustahik;
            $mustahik->update([
                'tipe_mustahik' => $isLembaga ? 'lembaga' : 'perorangan',
                'kategori_lembaga' => $isLembaga ? ($validated['mustahik_kategori_lembaga'] ?? null) : null,
                'nik' => $isLembaga ? null : $validated['mustahik_nik'],
                'no_kk' => $isLembaga ? null : $validated['mustahik_no_kk'],
                'nama_lengkap' => trim($validated['mustahik_nama']),
                'jenis_kelamin' => $isLembaga ? null : $validated['mustahik_jk'],
                'tempat_lahir' => $isLembaga ? null : ($validated['mustahik_tempat_lahir'] ?? null),
                'tanggal_lahir' => $isLembaga ? null : ($validated['mustahik_tanggal_lahir'] ?? null),
                'no_hp' => $validated['mustahik_no_hp'] ?? null,
                'alamat' => $validated['mustahik_alamat'],
                'desa_id' => $validated['mustahik_desa_id'],
                'pekerjaan' => $isLembaga ? null : ($validated['mustahik_pekerjaan'] ?? null),
            ]);

            // 2. Update Pemohon / Pendamping
            $isSame = $isLembaga ? false : (bool) ($validated['pemohon_sama_mustahik'] ?? false);
            $permohonan->pemohon->update([
                'nik' => $isSame ? $mustahik->nik : ($validated['pemohon_nik'] ?? null),
                'nama_lengkap' => $isSame ? $mustahik->nama_lengkap : $validated['pemohon_nama'],
                'no_hp' => $isSame ? ($mustahik->no_hp ?? '-') : $validated['pemohon_no_hp'],
                'alamat' => $isSame ? $mustahik->alamat : ($validated['pemohon_alamat'] ?? null),
                'desa_id' => $isSame ? $mustahik->desa_id : $permohonan->pemohon->desa_id,
                'hubungan_mustahik' => $isSame ? 'Diri Sendiri' : $validated['pemohon_hubungan'],
                'nama_lembaga' => $isSame ? null : ($validated['pemohon_lembaga'] ?? null),
            ]);

            // 3. Update Permohonan
            $jenis = JenisPermohonan::findOrFail($validated['jenis_permohonan_id']);
            $permohonan->update([
                'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
                'jenis_permohonan_id' => $jenis->id,
                'program_bantuan_id' => $jenis->program_bantuan_id,
                'perihal' => $validated['perihal'],
                'catatan_admin' => $validated['catatan_admin'] ?? null,
            ]);

            // 4. Sync Surat Permohonan details
            $permohonan->suratPermohonan()->updateOrCreate(
                ['permohonan_id' => $permohonan->id],
                [
                    'tanggal_surat' => $validated['tanggal_pengajuan'],
                    'asal_surat' => $permohonan->pemohon->nama_lembaga ?: $permohonan->pemohon->nama_lengkap,
                    'perihal' => $validated['perihal'],
                    'diagnosa_sakit' => $validated['diagnosa_sakit'] ?? null,
                    'tindakan_perawatan' => $validated['tindakan_perawatan'] ?? null,
                    'rumah_sakit' => $validated['rumah_sakit'] ?? null,
                    'lokasi_usaha' => $validated['lokasi_usaha'] ?? null,
                ]
            );

            // 5. Sync Lampiran Dinamis
            $dokIds = collect($validated['dokumen_ids'] ?? [])->map(fn ($id) => (int) $id)->values();
            $files = $request->file('dokumen_files', []);

            $permohonan->lampirans()
                ->whereNotNull('referensi_dokumen_id')
                ->whereNotIn('referensi_dokumen_id', $dokIds->all())
                ->delete();

            if ($dokIds->isNotEmpty()) {
                $refMap = ReferensiDokumen::whereIn('id', $dokIds)->get()->keyBy('id');
                $existingMap = $permohonan->lampirans()->get()->keyBy('referensi_dokumen_id');

                foreach ($dokIds as $dokId) {
                    $ref = $refMap->get($dokId);
                    if (! $ref) {
                        continue;
                    }
                    $existing = $existingMap->get($dokId);
                    $filePath = $existing?->file_path;
                    if (isset($files[$dokId]) && $files[$dokId]->isValid()) {
                        $filePath = $files[$dokId]->store("lampiran/{$permohonan->id}", 'public');
                    }

                    LampiranPermohonan::updateOrCreate(
                        [
                            'permohonan_id' => $permohonan->id,
                            'referensi_dokumen_id' => $ref->id,
                        ],
                        [
                            'nama_dokumen' => $ref->nama_dokumen,
                            'file_path' => $filePath,
                            'is_verified' => $existing ? $existing->is_verified : true,
                            'verified_by' => $existing?->verified_by ?? $userId,
                            'verified_at' => $existing?->verified_at ?? now(),
                        ]
                    );
                }
            }
        });

        if ($request->boolean('_embed')) {
            return redirect()->route('permohonan.show', ['permohonan' => $permohonan, 'embed' => 1])
                ->with('success', 'Data permohonan, mustahik, dan kelengkapan dokumen berhasil diperbarui.');
        }

        return redirect()->route('permohonan.show', $permohonan)->with('success', 'Data permohonan, mustahik, dan kelengkapan dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Permohonan $permohonan): RedirectResponse|JsonResponse
    {
        if ($permohonan->closingItem()->exists() || $permohonan->penyaluran()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Permohonan tidak dapat dihapus karena sudah masuk Closing Mingguan atau Penyaluran.'], 422);
            }

            return back()->with('error', 'Permohonan tidak dapat dihapus karena sudah masuk Closing Mingguan atau Penyaluran.');
        }

        if (! $permohonan->canBeDeletedBy(auth()->user())) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Penghapusan permohonan terkunci. Silakan ajukan izin hapus kepada Admin / Pimpinan terlebih dahulu.'], 403);
            }

            return back()->with('error', 'Penghapusan permohonan terkunci. Silakan ajukan izin hapus kepada Admin / Pimpinan terlebih dahulu.');
        }

        DB::transaction(function () use ($permohonan) {
            $mustahik = $permohonan->mustahik;
            $pemohon = $permohonan->pemohon;

            $permohonan->delete();

            if ($mustahik
                && $mustahik->status_kepesertaan === 'calon'
                && ! $mustahik->permohonans()->exists()
                && ! $mustahik->penyalurans()->exists()
            ) {
                $mustahik->delete();
            }

            if ($pemohon && ! $pemohon->permohonans()->exists()) {
                $pemohon->delete();
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Permohonan beserta data Calon Mustahik terkait berhasil dihapus.',
            ]);
        }

        return redirect()->route('permohonan.index')->with('success', 'Permohonan beserta data Calon Mustahik terkait berhasil dihapus.');
    }

    public function requestUnlock(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $requester = auth()->user();
        $mustahikNama = $permohonan->mustahik?->nama_lengkap ?? '-';

        AdminNotificationService::dispatch(
            'koreksi_darurat',
            "Permintaan Koreksi Darurat: {$permohonan->kode_tracking}",
            "{$requester->name} meminta akses buka kunci edit pasca-pleno untuk {$mustahikNama} ({$permohonan->nomor_registrasi}). Alasan: {$validated['alasan']}",
            route('permohonan.show', $permohonan),
            'Admin / Pimpinan'
        );

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $requester->id,
            'keterangan' => "Mengajukan permintaan buka kunci edit darurat ke Admin/Pimpinan: {$validated['alasan']}",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Permintaan koreksi darurat berhasil dikirim ke notifikasi Admin / Pimpinan.');
    }

    public function unlockEdit(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang membuka kunci edit pasca-pleno.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $permohonan->update([
            'edit_unlocked_at' => now(),
            'edit_unlocked_by' => $user->id,
            'edit_unlock_reason' => $validated['alasan'],
        ]);

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $user->id,
            'keterangan' => "Akses Edit Darurat dibuka oleh {$user->name}. Alasan: {$validated['alasan']}",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        AdminNotificationService::dispatch(
            'koreksi_darurat',
            "Kunci Edit Dibuka: {$permohonan->kode_tracking}",
            "{$user->name} membuka akses Edit Darurat untuk {$permohonan->nomor_registrasi}. Alasan: {$validated['alasan']}",
            route('permohonan.show', $permohonan),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Akses Edit Darurat dibuka untuk Admin / Pimpinan. Silakan klik tombol Edit atau kunci kembali setelah selesai.');
    }

    public function lockEdit(Permohonan $permohonan): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang mengunci kembali akses edit.');
        }

        $permohonan->update([
            'edit_unlocked_at' => null,
            'edit_unlocked_by' => null,
            'edit_unlock_reason' => null,
        ]);

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $user->id,
            'keterangan' => "Akses Edit Darurat dikunci kembali oleh {$user->name}.",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Akses edit permohonan telah dikunci kembali.');
    }

    public function requestDelete(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $requester = auth()->user();
        $mustahikNama = $permohonan->mustahik?->nama_lengkap ?? '-';

        AdminNotificationService::dispatch(
            'izin_hapus',
            "Permintaan Izin Hapus: {$permohonan->kode_tracking}",
            "{$requester->name} meminta izin menghapus permohonan {$mustahikNama} ({$permohonan->nomor_registrasi}). Alasan: {$validated['alasan']}",
            route('permohonan.show', $permohonan),
            'Admin / Pimpinan'
        );

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $requester->id,
            'keterangan' => "Mengajukan izin hapus permohonan ke Admin/Pimpinan: {$validated['alasan']}",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Permintaan izin hapus berhasil dikirim ke notifikasi Admin / Pimpinan.');
    }

    public function approveDelete(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang memberi izin hapus permohonan.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $permohonan->update([
            'delete_unlocked_at' => now(),
            'delete_unlocked_by' => $user->id,
            'delete_unlock_reason' => $validated['alasan'],
        ]);

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $user->id,
            'keterangan' => "Izin hapus permohonan diberikan oleh {$user->name}. Alasan: {$validated['alasan']}",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        AdminNotificationService::dispatch(
            'izin_hapus',
            "Izin Hapus Disetujui: {$permohonan->kode_tracking}",
            "{$user->name} menyetujui izin hapus untuk {$permohonan->nomor_registrasi}. Alasan: {$validated['alasan']}",
            route('permohonan.show', $permohonan),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Izin hapus permohonan telah dibuka.');
    }

    public function revokeDelete(Permohonan $permohonan): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang mencabut izin hapus.');
        }

        $permohonan->update([
            'delete_unlocked_at' => null,
            'delete_unlocked_by' => null,
            'delete_unlock_reason' => null,
        ]);

        TrackingBerkas::create([
            'permohonan_id' => $permohonan->id,
            'status_berkas_id' => $permohonan->status_berkas_id,
            'user_id' => $user->id,
            'keterangan' => "Izin hapus permohonan dikunci kembali oleh {$user->name}.",
            'tampil_ke_publik' => false,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Izin hapus permohonan telah dikunci kembali.');
    }

    public function jalurHarian(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang menyetujui pencairan jalur harian / mendesak.');
        }

        if ($permohonan->closingItem()->exists() || $permohonan->penyaluran()->exists()) {
            return back()->with('error', 'Berkas ini sudah masuk Closing atau sudah disalurkan.');
        }

        $validated = $request->validate([
            'nominal_estimasi' => ['required', 'numeric', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($permohonan, $validated, $user) {
            $permohonan->update([
                'is_jalur_harian' => true,
                'jalur_harian_nominal' => $validated['nominal_estimasi'],
                'jalur_harian_alasan' => $validated['alasan'],
                'jalur_harian_by' => $user->id,
                'jalur_harian_at' => now(),
            ]);

            $mustahik = $permohonan->mustahik;
            if ($mustahik && $mustahik->status_kepesertaan !== 'resmi') {
                $resmiCount = Mustahik::withTrashed()->where('status_kepesertaan', 'resmi')->count() + 1;
                $mustahik->update([
                    'status_kepesertaan' => 'resmi',
                    'kode_mustahik' => $mustahik->kode_mustahik ?: 'MST-'.date('Y').'-'.str_pad((string) $resmiCount, 5, '0', STR_PAD_LEFT),
                    'tanggal_resmi' => now()->toDateString(),
                ]);
            }

            TrackingBerkas::create([
                'permohonan_id' => $permohonan->id,
                'status_berkas_id' => $permohonan->status_berkas_id,
                'user_id' => $user->id,
                'keterangan' => "Disetujui Jalur Harian / Mendesak (Tanpa Pleno) oleh {$user->name}. Alasan: {$validated['alasan']}",
                'tampil_ke_publik' => false,
                'created_at' => now(),
            ]);
        });

        AdminNotificationService::dispatch(
            'closing',
            "Jalur Harian Disetujui: {$permohonan->kode_tracking}",
            "{$user->name} menyetujui berkas mendesak {$permohonan->mustahik?->nama_lengkap} masuk antrean Closing Harian.",
            route('closing.index', ['tab' => 'harian'])
        );

        return back()->with('success', 'Permohonan disetujui masuk antrean Closing Harian dan mustahik resmi tercatat.');
    }
}
