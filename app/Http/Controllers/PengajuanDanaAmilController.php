<?php

namespace App\Http\Controllers;

use App\Models\KategoriPengeluaranAmil;
use App\Models\PengajuanDanaAmil;
use App\Models\PengaturanDokumen;
use App\Services\AdminNotificationService;
use App\Support\DataTableHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PengajuanDanaAmilController extends Controller
{
    public function index(): View
    {
        $totalDiajukan = PengajuanDanaAmil::where('status_pengajuan', 'Diajukan')->count();
        $totalDisetujui = PengajuanDanaAmil::whereIn('status_pengajuan', ['Disetujui', 'Dicairkan'])->sum('total_nominal');
        $totalDicairkan = PengajuanDanaAmil::where('status_pengajuan', 'Dicairkan')->sum('total_nominal');

        return view('dana-amil.index', compact('totalDiajukan', 'totalDisetujui', 'totalDicairkan'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = PengajuanDanaAmil::query()->with('user');

        return DataTableHelper::make(
            $request,
            $query,
            ['nomor_surat', 'perihal', 'kategori_pengeluaran', 'pengaju_nama', 'status_pengajuan'],
            ['tanggal_surat', 'perihal', 'pengaju_nama', 'total_nominal', 'status_pengajuan', null],
            function (PengajuanDanaAmil $p) {
                return [
                    'nomor_surat' => $p->nomor_surat,
                    'tanggal' => $p->tanggal_surat->format('d/m/Y'),
                    'perihal' => $p->perihal,
                    'kategori_pengeluaran' => $p->kategori_pengeluaran,
                    'pengaju' => $p->pengaju_nama,
                    'jabatan' => $p->pengaju_jabatan,
                    'total_nominal' => 'Rp '.number_format((float) $p->total_nominal, 0, ',', '.'),
                    'status' => $p->status_pengajuan,
                    'show_url' => route('dana-amil.show', $p),
                    'preview_url' => route('dana-amil.preview', $p),
                    'destroy_url' => route('dana-amil.destroy', $p),
                ];
            }
        );
    }

    public function create(): View
    {
        $defaultNomor = $this->generateNomorSurat();
        $kategoris = KategoriPengeluaranAmil::where('is_active', true)->orderBy('nama_kategori')->get();

        return view('dana-amil.create', compact('defaultNomor', 'kategoris'));
    }

    public function storeKategori(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:120'],
        ]);

        $nama = trim($validated['nama_kategori']);
        $kategori = KategoriPengeluaranAmil::firstOrCreate(
            ['nama_kategori' => $nama],
            ['is_active' => true]
        );

        return response()->json([
            'id' => $kategori->id,
            'nama_kategori' => $kategori->nama_kategori,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $items = $this->normalizeItems($request->input('uraian', []), $request->input('nominal', []));

        if (empty($items)) {
            return back()->withInput()->withErrors(['uraian' => 'Minimal satu rincian kebutuhan harus diisi.']);
        }

        $sumNominal = collect($items)->sum('nominal');
        $totalNominal = $sumNominal > 0 ? $sumNominal : (float) ($validated['total_nominal'] ?? 0);

        $pengajuan = PengajuanDanaAmil::create([
            'nomor_surat' => $validated['nomor_surat'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'lampiran' => $validated['lampiran'] ?? '-',
            'kepada_yth' => $validated['kepada_yth'],
            'perihal' => $validated['perihal'],
            'kategori_pengeluaran' => $validated['kategori_pengeluaran'],
            'paragraf_pembuka' => $validated['paragraf_pembuka'],
            'kalimat_rincian' => $validated['kalimat_rincian'],
            'daftar_kebutuhan' => $items,
            'paragraf_penutup' => $validated['paragraf_penutup'],
            'total_nominal' => $totalNominal,
            'mengetahui_jabatan' => $validated['mengetahui_jabatan'],
            'mengetahui_nama' => $validated['mengetahui_nama'],
            'pengaju_jabatan' => $validated['pengaju_jabatan'],
            'pengaju_nama' => $validated['pengaju_nama'],
            'status_pengajuan' => 'Diajukan',
            'user_id' => auth()->id(),
        ]);

        AdminNotificationService::dispatch(
            'dana_amil',
            "Pengajuan Dana Amil {$pengajuan->nomor_surat}",
            "{$pengajuan->perihal} oleh {$pengajuan->pengaju_nama} (Rp ".number_format((float) $pengajuan->total_nominal, 0, ',', '.').').',
            route('dana-amil.show', $pengajuan)
        );

        if ($request->boolean('_embed')) {
            return redirect()->route('dana-amil.show', ['pengajuanDanaAmil' => $pengajuan, 'embed' => 1])->with('success', "Pengajuan Dana Amil {$pengajuan->nomor_surat} berhasil dibuat.");
        }

        return redirect()->route('dana-amil.show', $pengajuan)->with('success', "Pengajuan Dana Amil {$pengajuan->nomor_surat} berhasil dibuat.");
    }

    public function show(PengajuanDanaAmil $pengajuanDanaAmil): View
    {
        $pengajuanDanaAmil->load('user');

        return view('dana-amil.show', ['pengajuan' => $pengajuanDanaAmil]);
    }

    public function edit(PengajuanDanaAmil $pengajuanDanaAmil): View
    {
        $kategoris = KategoriPengeluaranAmil::where('is_active', true)->orderBy('nama_kategori')->get();

        return view('dana-amil.edit', [
            'pengajuan' => $pengajuanDanaAmil,
            'kategoris' => $kategoris,
        ]);
    }

    public function update(Request $request, PengajuanDanaAmil $pengajuanDanaAmil): RedirectResponse
    {
        if ($pengajuanDanaAmil->status_pengajuan === 'Dicairkan') {
            return back()->with('error', 'Pengajuan yang sudah Dicairkan tidak dapat diubah lagi.');
        }

        $validated = $this->validatePayload($request, $pengajuanDanaAmil->id);
        $items = $this->normalizeItems($request->input('uraian', []), $request->input('nominal', []));

        if (empty($items)) {
            return back()->withInput()->withErrors(['uraian' => 'Minimal satu rincian kebutuhan harus diisi.']);
        }

        $sumNominal = collect($items)->sum('nominal');
        $totalNominal = $sumNominal > 0 ? $sumNominal : (float) ($validated['total_nominal'] ?? 0);

        $pengajuanDanaAmil->update([
            'nomor_surat' => $validated['nomor_surat'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'lampiran' => $validated['lampiran'] ?? '-',
            'kepada_yth' => $validated['kepada_yth'],
            'perihal' => $validated['perihal'],
            'kategori_pengeluaran' => $validated['kategori_pengeluaran'],
            'paragraf_pembuka' => $validated['paragraf_pembuka'],
            'kalimat_rincian' => $validated['kalimat_rincian'],
            'daftar_kebutuhan' => $items,
            'paragraf_penutup' => $validated['paragraf_penutup'],
            'total_nominal' => $totalNominal,
            'mengetahui_jabatan' => $validated['mengetahui_jabatan'],
            'mengetahui_nama' => $validated['mengetahui_nama'],
            'pengaju_jabatan' => $validated['pengaju_jabatan'],
            'pengaju_nama' => $validated['pengaju_nama'],
        ]);

        if ($request->boolean('_embed')) {
            return redirect()->route('dana-amil.show', ['pengajuanDanaAmil' => $pengajuanDanaAmil, 'embed' => 1])->with('success', 'Pengajuan Dana Amil berhasil diperbarui.');
        }

        return redirect()->route('dana-amil.show', $pengajuanDanaAmil)->with('success', 'Pengajuan Dana Amil berhasil diperbarui.');
    }

    public function updateStatus(Request $request, PengajuanDanaAmil $pengajuanDanaAmil): RedirectResponse
    {
        $validated = $request->validate([
            'status_pengajuan' => ['required', 'in:Diajukan,Disetujui,Ditolak,Dicairkan'],
            'catatan_ketua' => ['nullable', 'string'],
        ]);

        $pengajuanDanaAmil->update([
            'status_pengajuan' => $validated['status_pengajuan'],
            'catatan_ketua' => $validated['catatan_ketua'] ?? null,
            'tanggal_persetujuan' => in_array($validated['status_pengajuan'], ['Disetujui', 'Ditolak', 'Dicairkan'], true)
                ? now()->toDateString()
                : null,
        ]);

        return back()->with('success', 'Status pengajuan dan catatan Ketua berhasil disimpan.');
    }

    public function destroy(Request $request, PengajuanDanaAmil $pengajuanDanaAmil): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($pengajuanDanaAmil->status_pengajuan === 'Dicairkan') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Pengajuan Dana Amil yang sudah Dicairkan tidak dapat dihapus.'], 422);
            }

            return back()->with('error', 'Pengajuan Dana Amil yang sudah Dicairkan tidak dapat dihapus.');
        }

        $pengajuanDanaAmil->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Pengajuan Dana Amil berhasil dihapus.']);
        }

        return redirect()->route('dana-amil.index')->with('success', 'Pengajuan Dana Amil berhasil dihapus.');
    }

    public function preview(PengajuanDanaAmil $pengajuanDanaAmil): View
    {
        $pdfUrl = route('dana-amil.pdf', $pengajuanDanaAmil);

        return view('pdf.viewer', [
            'title' => 'Surat Pengajuan Dana Amil — '.$pengajuanDanaAmil->nomor_surat,
            'base64Url' => $pdfUrl.'?base64=1',
            'downloadUrl' => $pdfUrl.'?download=1',
        ]);
    }

    public function pdf(Request $request, PengajuanDanaAmil $pengajuanDanaAmil): Response|JsonResponse
    {
        $pengaturan = PengaturanDokumen::first();
        $pdf = Pdf::loadView('pdf.pengajuan-dana-amil', [
            'pengajuan' => $pengajuanDanaAmil,
            'pengaturan' => $pengaturan,
        ])->setPaper('a4', 'portrait');

        $safe = str_replace(['/', '\\'], '-', $pengajuanDanaAmil->nomor_surat);
        $filename = "Pengajuan-Dana-Amil-{$safe}.pdf";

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

    public function laporan(Request $request): View
    {
        $data = $this->buildLaporanData($request);

        return view('dana-amil.laporan', $data);
    }

    public function previewLaporan(Request $request): View
    {
        $query = http_build_query([
            'tanggal_awal' => $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d')),
            'tanggal_akhir' => $request->query('tanggal_akhir', now()->endOfMonth()->format('Y-m-d')),
            'status' => $request->query('status', ''),
        ]);

        $pdfUrl = route('dana-amil.laporan.pdf').'?'.$query;

        return view('pdf.viewer', [
            'title' => 'Laporan Penggunaan Dana Amil',
            'base64Url' => $pdfUrl.'&base64=1',
            'downloadUrl' => $pdfUrl.'&download=1',
        ]);
    }

    public function pdfLaporan(Request $request): Response|JsonResponse
    {
        $data = $this->buildLaporanData($request);
        $pdf = Pdf::loadView('pdf.laporan-dana-amil', $data)->setPaper('a4', 'portrait');
        $filename = "Laporan-Dana-Amil-{$data['tanggalAwal']->format('Ymd')}-{$data['tanggalAkhir']->format('Ymd')}.pdf";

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

    private function buildLaporanData(Request $request): array
    {
        $awalInput = (string) $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d'));
        $akhirInput = (string) $request->query('tanggal_akhir', now()->endOfMonth()->format('Y-m-d'));
        $statusFilter = trim((string) $request->query('status', ''));

        $tanggalAwal = Carbon::parse($awalInput)->startOfDay();
        $tanggalAkhir = Carbon::parse($akhirInput)->endOfDay();

        if ($tanggalAkhir->lt($tanggalAwal)) {
            [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir->copy()->startOfDay(), $tanggalAwal->copy()->endOfDay()];
        }

        $pengajuans = PengajuanDanaAmil::query()
            ->whereBetween('tanggal_surat', [$tanggalAwal->toDateString(), $tanggalAkhir->toDateString()])
            ->when(in_array($statusFilter, ['Diajukan', 'Disetujui', 'Ditolak', 'Dicairkan'], true), fn ($q) => $q->where('status_pengajuan', $statusFilter))
            ->orderBy('tanggal_surat')
            ->orderBy('id')
            ->get();

        $rekapKategori = $pengajuans
            ->groupBy(fn ($p) => $p->kategori_pengeluaran ?: 'Belum Dikategorikan')
            ->map(function ($group, $kategori) {
                return [
                    'kategori' => $kategori,
                    'jumlah_surat' => $group->count(),
                    'total_nominal' => (float) $group->sum('total_nominal'),
                    'total_dicairkan' => (float) $group->where('status_pengajuan', 'Dicairkan')->sum('total_nominal'),
                    'total_disetujui' => (float) $group->where('status_pengajuan', 'Disetujui')->sum('total_nominal'),
                ];
            })
            ->sortByDesc('total_nominal')
            ->values();

        return [
            'pengajuans' => $pengajuans,
            'rekapKategori' => $rekapKategori,
            'pengaturan' => PengaturanDokumen::first(),
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'statusFilter' => $statusFilter,
            'periodeAwalText' => $tanggalAwal->copy()->locale('id')->translatedFormat('j F Y'),
            'periodeAkhirText' => $tanggalAkhir->copy()->locale('id')->translatedFormat('j F Y'),
            'tanggalSignText' => now()->locale('id')->translatedFormat('l, d F Y'),
            'totalNominal' => (float) $pengajuans->sum('total_nominal'),
            'totalDicairkan' => (float) $pengajuans->where('status_pengajuan', 'Dicairkan')->sum('total_nominal'),
            'totalDisetujui' => (float) $pengajuans->where('status_pengajuan', 'Disetujui')->sum('total_nominal'),
            'totalDiajukanCount' => $pengajuans->where('status_pengajuan', 'Diajukan')->count(),
        ];
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nomor_surat' => ['required', 'string', 'max:80', 'unique:pengajuan_dana_amils,nomor_surat,'.($ignoreId ?? 'NULL')],
            'tanggal_surat' => ['required', 'date'],
            'lampiran' => ['nullable', 'string', 'max:100'],
            'kepada_yth' => ['required', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:200'],
            'kategori_pengeluaran' => ['required', 'string', 'max:120'],
            'paragraf_pembuka' => ['required', 'string'],
            'kalimat_rincian' => ['required', 'string', 'max:255'],
            'paragraf_penutup' => ['required', 'string'],
            'total_nominal' => ['nullable', 'numeric', 'min:0'],
            'mengetahui_jabatan' => ['required', 'string', 'max:100'],
            'mengetahui_nama' => ['required', 'string', 'max:150'],
            'pengaju_jabatan' => ['required', 'string', 'max:100'],
            'pengaju_nama' => ['required', 'string', 'max:150'],
        ]);
    }

    private function normalizeItems(array $uraians, array $nominals): array
    {
        $items = [];
        foreach ($uraians as $idx => $uraian) {
            $text = trim((string) $uraian);
            if ($text === '') {
                continue;
            }
            $items[] = [
                'uraian' => $text,
                'nominal' => (float) ($nominals[$idx] ?? 0),
            ];
        }

        return $items;
    }

    private function generateNomorSurat(): string
    {
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $bulan = $romawi[(int) date('n')];
        $urut = PengajuanDanaAmil::withTrashed()->whereYear('tanggal_surat', date('Y'))->count() + 1;

        return sprintf('%02d/ADM/BAZNAS/%s/%s', $urut, $bulan, date('Y'));
    }
}
