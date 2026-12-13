<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\PengaturanDokumen;
use App\Models\ReferensiPegawai;
use App\Models\Sppd;
use App\Services\AdminNotificationService;
use App\Support\DataTableHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SppdController extends Controller
{
    public function index(Request $request): View
    {
        $sumberDana = in_array($request->query('sumber_dana'), ['AMIL', 'APBD'], true)
            ? (string) $request->query('sumber_dana')
            : 'AMIL';

        $baseQuery = Sppd::query()->where('sumber_dana', $sumberDana);

        $totalSppd = (clone $baseQuery)->count();
        $totalDisetujui = (clone $baseQuery)->whereIn('status_sppd', ['Disetujui', 'Selesai'])->count();
        $totalBiaya = (clone $baseQuery)->whereIn('status_sppd', ['Disetujui', 'Selesai'])->sum('biaya_perjalanan');

        $countAmil = Sppd::where('sumber_dana', 'AMIL')->count();
        $countApbd = Sppd::where('sumber_dana', 'APBD')->count();

        return view('sppd.index', compact('totalSppd', 'totalDisetujui', 'totalBiaya', 'sumberDana', 'countAmil', 'countApbd'));
    }

    public function data(Request $request): JsonResponse
    {
        $sumberDana = in_array($request->query('sumber_dana'), ['AMIL', 'APBD'], true)
            ? (string) $request->query('sumber_dana')
            : 'AMIL';

        $query = Sppd::query()
            ->with('user')
            ->where('sumber_dana', $sumberDana);

        return DataTableHelper::make(
            $request,
            $query,
            ['nomor_surat_tugas', 'nomor_sppd', 'sumber_dana', 'kategori_perjalanan', 'pegawai_nama', 'tempat_tujuan', 'status_sppd'],
            ['tanggal_berangkat', 'pegawai_nama', 'tempat_tujuan', 'biaya_perjalanan', 'status_sppd', null],
            function (Sppd $s) {
                return [
                    'nomor_st' => $s->nomor_surat_tugas,
                    'nomor_sppd' => $s->nomor_sppd,
                    'sumber_dana' => $s->sumber_dana ?? 'AMIL',
                    'kategori_perjalanan' => $s->kategori_perjalanan ?? 'Dalam Daerah',
                    'pegawai' => $s->pegawai_nama,
                    'jabatan' => $s->pegawai_jabatan,
                    'tujuan' => $s->tempat_tujuan,
                    'tanggal_berangkat' => $s->tanggal_berangkat->format('d/m/Y'),
                    'lama_hari' => $s->lama_hari.' hari',
                    'biaya' => 'Rp '.number_format((float) $s->biaya_perjalanan, 0, ',', '.'),
                    'status' => $s->status_sppd,
                    'show_url' => route('sppd.show', $s),
                    'preview_url' => route('sppd.preview', ['sppd' => $s, 'jenis' => 'lengkap']),
                    'destroy_url' => route('sppd.destroy', $s),
                ];
            }
        );
    }

    public function create(Request $request): View
    {
        $pengaturan = PengaturanDokumen::first();
        [$defaultSt, $defaultSppd] = $this->generateNumbers();
        $pegawais = ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan']);
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get(['id', 'nama_kecamatan']);
        $sumberDana = $request->query('sumber_dana') === 'APBD' ? 'APBD' : 'AMIL';

        return view('sppd.create', compact('pengaturan', 'defaultSt', 'defaultSppd', 'pegawais', 'kecamatans', 'sumberDana'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $maxPengikut = $validated['sumber_dana'] === 'APBD' ? 15 : 5;
        $pengikut = $this->normalizePengikut(
            $request->input('pengikut_nama', []),
            $request->input('pengikut_jabatan', []),
            $request->input('pengikut_nominal', []),
            $maxPengikut
        );
        $lamaHari = $this->calculateLamaHari($validated['tanggal_berangkat'], $validated['tanggal_kembali']);
        $nominalPegawai = max(0, (float) ($validated['nominal_pegawai'] ?? 0));
        $totalPerOrang = $nominalPegawai + (float) collect($pengikut)->sum('nominal');
        $biayaPerjalanan = $totalPerOrang > 0 ? $totalPerOrang : (float) ($validated['biaya_perjalanan'] ?? 0);

        $sppd = Sppd::create([
            'nomor_surat_tugas' => $validated['nomor_surat_tugas'],
            'nomor_sppd' => $validated['nomor_sppd'],
            'sumber_dana' => $validated['sumber_dana'],
            'kategori_perjalanan' => $validated['kategori_perjalanan'],
            'tanggal_dikeluarkan' => $validated['tanggal_dikeluarkan'],
            'tempat_dikeluarkan' => $validated['tempat_dikeluarkan'],
            'pejabat_nama' => $validated['pejabat_nama'],
            'pejabat_jabatan' => $validated['pejabat_jabatan'],
            'pegawai_nama' => $validated['pegawai_nama'],
            'pegawai_jabatan' => $validated['pegawai_jabatan'],
            'nominal_pegawai' => $nominalPegawai,
            'maksud_perjalanan' => $validated['maksud_perjalanan'],
            'alat_angkut' => $validated['alat_angkut'],
            'tempat_berangkat' => $validated['tempat_berangkat'],
            'tempat_tujuan' => $validated['tempat_tujuan'],
            'tanggal_berangkat' => $validated['tanggal_berangkat'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'lama_hari' => $lamaHari,
            'pengikut' => $pengikut,
            'pembebanan_anggaran' => $validated['pembebanan_anggaran'],
            'biaya_perjalanan' => $biayaPerjalanan,
            'keterangan_lain' => $validated['keterangan_lain'] ?? null,
            'status_sppd' => 'Draft',
            'user_id' => auth()->id(),
        ]);

        AdminNotificationService::dispatch(
            'sppd',
            "SPPD Baru ({$sppd->sumber_dana}): {$sppd->nomor_sppd}",
            "{$sppd->pegawai_nama} menuju {$sppd->tempat_tujuan} ({$sppd->lama_hari} hari).",
            route('sppd.show', $sppd)
        );

        if ($request->boolean('_embed')) {
            return redirect()->route('sppd.show', ['sppd' => $sppd, 'embed' => 1])->with('success', "SPPD {$sppd->nomor_sppd} & Surat Tugas {$sppd->nomor_surat_tugas} berhasil dibuat.");
        }

        return redirect()->route('sppd.show', $sppd)->with('success', "SPPD {$sppd->nomor_sppd} & Surat Tugas {$sppd->nomor_surat_tugas} berhasil dibuat.");
    }

    public function show(Sppd $sppd): View
    {
        $sppd->load('user');

        return view('sppd.show', compact('sppd'));
    }

    public function edit(Sppd $sppd): View
    {
        $pegawais = ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan']);
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get(['id', 'nama_kecamatan']);

        return view('sppd.edit', compact('sppd', 'pegawais', 'kecamatans'));
    }

    public function update(Request $request, Sppd $sppd): RedirectResponse
    {
        if ($sppd->status_sppd === 'Selesai') {
            return back()->with('error', 'SPPD yang sudah berstatus Selesai tidak dapat diubah lagi.');
        }

        $validated = $this->validatePayload($request, $sppd->id);
        $maxPengikut = $validated['sumber_dana'] === 'APBD' ? 15 : 5;
        $pengikut = $this->normalizePengikut(
            $request->input('pengikut_nama', []),
            $request->input('pengikut_jabatan', []),
            $request->input('pengikut_nominal', []),
            $maxPengikut
        );
        $lamaHari = $this->calculateLamaHari($validated['tanggal_berangkat'], $validated['tanggal_kembali']);
        $nominalPegawai = max(0, (float) ($validated['nominal_pegawai'] ?? 0));
        $totalPerOrang = $nominalPegawai + (float) collect($pengikut)->sum('nominal');
        $biayaPerjalanan = $totalPerOrang > 0 ? $totalPerOrang : (float) ($validated['biaya_perjalanan'] ?? 0);

        $sppd->update([
            'nomor_surat_tugas' => $validated['nomor_surat_tugas'],
            'nomor_sppd' => $validated['nomor_sppd'],
            'sumber_dana' => $validated['sumber_dana'],
            'kategori_perjalanan' => $validated['kategori_perjalanan'],
            'tanggal_dikeluarkan' => $validated['tanggal_dikeluarkan'],
            'tempat_dikeluarkan' => $validated['tempat_dikeluarkan'],
            'pejabat_nama' => $validated['pejabat_nama'],
            'pejabat_jabatan' => $validated['pejabat_jabatan'],
            'pegawai_nama' => $validated['pegawai_nama'],
            'pegawai_jabatan' => $validated['pegawai_jabatan'],
            'nominal_pegawai' => $nominalPegawai,
            'maksud_perjalanan' => $validated['maksud_perjalanan'],
            'alat_angkut' => $validated['alat_angkut'],
            'tempat_berangkat' => $validated['tempat_berangkat'],
            'tempat_tujuan' => $validated['tempat_tujuan'],
            'tanggal_berangkat' => $validated['tanggal_berangkat'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'lama_hari' => $lamaHari,
            'pengikut' => $pengikut,
            'pembebanan_anggaran' => $validated['pembebanan_anggaran'],
            'biaya_perjalanan' => $biayaPerjalanan,
            'keterangan_lain' => $validated['keterangan_lain'] ?? null,
        ]);

        if ($request->boolean('_embed')) {
            return redirect()->route('sppd.show', ['sppd' => $sppd, 'embed' => 1])->with('success', 'Data SPPD & Surat Tugas berhasil diperbarui.');
        }

        return redirect()->route('sppd.show', $sppd)->with('success', 'Data SPPD & Surat Tugas berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Sppd $sppd): RedirectResponse
    {
        $validated = $request->validate([
            'status_sppd' => ['required', 'in:Draft,Disetujui,Selesai'],
        ]);

        $sppd->update(['status_sppd' => $validated['status_sppd']]);

        return back()->with('success', "Status SPPD diperbarui menjadi {$validated['status_sppd']}.");
    }

    public function destroy(Request $request, Sppd $sppd): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($sppd->status_sppd === 'Selesai') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'SPPD yang sudah Selesai tidak dapat dihapus.'], 422);
            }

            return back()->with('error', 'SPPD yang sudah Selesai tidak dapat dihapus.');
        }

        $sppd->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Data SPPD berhasil dihapus.']);
        }

        return redirect()->route('sppd.index')->with('success', 'Data SPPD berhasil dihapus.');
    }

    public function preview(Request $request, Sppd $sppd): View
    {
        $jenis = in_array($request->query('jenis'), ['surat-tugas', 'sppd', 'lengkap'], true)
            ? $request->query('jenis')
            : 'lengkap';

        $titles = [
            'surat-tugas' => 'Surat Tugas — '.$sppd->nomor_surat_tugas,
            'sppd' => 'SPPD — '.$sppd->nomor_sppd,
            'lengkap' => 'Surat Tugas & SPPD — '.$sppd->nomor_sppd,
        ];

        $pdfUrl = route('sppd.pdf', ['sppd' => $sppd, 'jenis' => $jenis]);

        return view('pdf.viewer', [
            'title' => $titles[$jenis],
            'base64Url' => $pdfUrl.'&base64=1',
            'downloadUrl' => $pdfUrl.'&download=1',
        ]);
    }

    public function pdf(Request $request, Sppd $sppd): Response|JsonResponse
    {
        $jenis = in_array($request->query('jenis'), ['surat-tugas', 'sppd', 'lengkap'], true)
            ? $request->query('jenis')
            : 'lengkap';

        $view = match ($jenis) {
            'surat-tugas' => 'pdf.sppd-surat-tugas',
            'sppd' => 'pdf.sppd-lembar',
            default => 'pdf.sppd-lengkap',
        };

        $pengaturan = PengaturanDokumen::first();
        $pdf = Pdf::loadView($view, compact('sppd', 'pengaturan'))->setPaper('a4', 'portrait');

        $safe = str_replace(['/', '\\'], '-', $jenis === 'surat-tugas' ? $sppd->nomor_surat_tugas : $sppd->nomor_sppd);
        $filename = strtoupper($jenis)."-{$safe}.pdf";

        if ($request->boolean('base64')) {
            return response()->json([
                'filename' => $filename,
                'pdf' => base64_encode($pdf->output()),
            ]);
        }

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nomor_surat_tugas' => ['required', 'string', 'max:80', 'unique:sppds,nomor_surat_tugas,'.($ignoreId ?? 'NULL')],
            'nomor_sppd' => ['required', 'string', 'max:80', 'unique:sppds,nomor_sppd,'.($ignoreId ?? 'NULL')],
            'sumber_dana' => ['required', 'in:AMIL,APBD'],
            'kategori_perjalanan' => ['required', 'in:Dalam Daerah,Luar Daerah'],
            'tanggal_dikeluarkan' => ['required', 'date'],
            'tempat_dikeluarkan' => ['required', 'string', 'max:100'],
            'pejabat_nama' => ['required', 'string', 'max:150'],
            'pejabat_jabatan' => ['required', 'string', 'max:150'],
            'pegawai_nama' => ['required', 'string', 'max:150'],
            'pegawai_jabatan' => ['required', 'string', 'max:150'],
            'nominal_pegawai' => ['nullable', 'numeric', 'min:0'],
            'maksud_perjalanan' => ['required', 'string'],
            'alat_angkut' => ['required', 'string', 'max:100'],
            'tempat_berangkat' => ['required', 'string', 'max:150'],
            'tempat_tujuan' => ['required', 'string', 'max:150'],
            'tanggal_berangkat' => ['required', 'date'],
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:tanggal_berangkat'],
            'pembebanan_anggaran' => ['required', 'string', 'max:150'],
            'biaya_perjalanan' => ['nullable', 'numeric', 'min:0'],
            'keterangan_lain' => ['nullable', 'string'],
            'pengikut_nominal' => ['nullable', 'array'],
            'pengikut_nominal.*' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function normalizePengikut(array $names, array $jabatans, array $nominals = [], int $limit = 5): array
    {
        $rows = [];
        foreach ($names as $idx => $name) {
            $nama = trim((string) $name);
            if ($nama === '') {
                continue;
            }
            $rows[] = [
                'nama' => $nama,
                'jabatan' => trim((string) ($jabatans[$idx] ?? '-')) ?: '-',
                'nominal' => max(0, (float) ($nominals[$idx] ?? 0)),
            ];
            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    private function calculateLamaHari(string $awal, string $akhir): int
    {
        $start = Carbon::parse($awal)->startOfDay();
        $end = Carbon::parse($akhir)->startOfDay();

        return max(1, (int) $start->diffInDays($end) + 1);
    }

    private function generateNumbers(): array
    {
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $bulan = $romawi[(int) date('n')];
        $count = Sppd::withTrashed()->whereYear('tanggal_dikeluarkan', date('Y'))->count();

        $stNum = sprintf('%02d/BAZNAS/ST/%s/%s', $count * 2 + 1, $bulan, date('Y'));
        $sppdNum = sprintf('%02d/BAZNAS/SPPD/%s/%s', $count * 2 + 2, $bulan, date('Y'));

        return [$stNum, $sppdNum];
    }
}
