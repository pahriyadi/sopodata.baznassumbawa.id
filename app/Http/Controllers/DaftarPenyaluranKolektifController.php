<?php

namespace App\Http\Controllers;

use App\Models\DaftarPenyaluranKolektif;
use App\Models\PengaturanDokumen;
use App\Support\DataTableHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DaftarPenyaluranKolektifController extends Controller
{
    public function index(): View
    {
        $totalDaftar = DaftarPenyaluranKolektif::count();
        $totalPenerima = DaftarPenyaluranKolektif::sum('jumlah_penerima');
        $totalNominal = DaftarPenyaluranKolektif::sum('total_nominal');

        return view('penyaluran-kolektif.index', compact('totalDaftar', 'totalPenerima', 'totalNominal'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = DaftarPenyaluranKolektif::query()->with('user');

        return DataTableHelper::make(
            $request,
            $query,
            ['kode_daftar', 'judul_utama', 'sub_judul'],
            ['created_at', 'judul_utama', 'jumlah_penerima', 'total_nominal', null],
            function (DaftarPenyaluranKolektif $d) {
                return [
                    'kode_daftar' => $d->kode_daftar,
                    'tanggal' => $d->created_at->format('d/m/Y'),
                    'judul_utama' => $d->judul_utama,
                    'sub_judul' => $d->sub_judul ?: '-',
                    'jumlah_penerima' => $d->jumlah_penerima.' orang',
                    'total_nominal' => $d->tampilkan_nominal ? 'Rp '.number_format((float) $d->total_nominal, 0, ',', '.') : 'Mode Absensi',
                    'edit_url' => route('penyaluran-kolektif.edit', $d),
                    'preview_url' => route('penyaluran-kolektif.preview', $d),
                    'destroy_url' => route('penyaluran-kolektif.destroy', $d),
                ];
            }
        );
    }

    public function create(): View
    {
        $pengaturan = PengaturanDokumen::first();
        $defaultTanggal = ($pengaturan?->kota_surat ?: 'Sumbawa Besar').', '.now()->locale('id')->translatedFormat('F Y');

        return view('penyaluran-kolektif.create', compact('defaultTanggal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        [$headers, $rows, $totalNominal] = $this->parseTablePayload($validated['table_payload_json']);

        $urut = DaftarPenyaluranKolektif::withTrashed()->whereYear('created_at', date('Y'))->count() + 1;
        $kode = sprintf('KOL/%s/%s/%03d', date('Y'), date('m'), $urut);

        $tampilkanNominal = (bool) ($validated['tampilkan_nominal'] ?? true);

        $daftar = DaftarPenyaluranKolektif::create([
            'kode_daftar' => $kode,
            'judul_utama' => $validated['judul_utama'],
            'sub_judul' => $validated['sub_judul'] ?? null,
            'keterangan_tempat_tanggal' => $validated['keterangan_tempat_tanggal'],
            'label_total' => $validated['label_total'],
            'tinggi_baris' => (int) ($validated['tinggi_baris'] ?? 22),
            'tampilkan_nominal' => $tampilkanNominal,
            'kolom_headers' => $headers,
            'data_baris' => $rows,
            'total_nominal' => $tampilkanNominal ? $totalNominal : 0,
            'jumlah_penerima' => count($rows),
            'user_id' => auth()->id(),
        ]);

        if ($request->boolean('_embed')) {
            return redirect()->route('penyaluran-kolektif.edit', ['daftarPenyaluranKolektif' => $daftar, 'embed' => 1])->with('success', "Daftar Penyaluran Kolektif {$kode} berhasil disimpan.");
        }

        return redirect()->route('penyaluran-kolektif.edit', $daftar)->with('success', "Daftar Penyaluran Kolektif {$kode} berhasil disimpan.");
    }

    public function edit(DaftarPenyaluranKolektif $daftarPenyaluranKolektif): View
    {
        return view('penyaluran-kolektif.edit', ['daftar' => $daftarPenyaluranKolektif]);
    }

    public function update(Request $request, DaftarPenyaluranKolektif $daftarPenyaluranKolektif): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        [$headers, $rows, $totalNominal] = $this->parseTablePayload($validated['table_payload_json']);

        $tampilkanNominal = (bool) ($validated['tampilkan_nominal'] ?? true);

        $daftarPenyaluranKolektif->update([
            'judul_utama' => $validated['judul_utama'],
            'sub_judul' => $validated['sub_judul'] ?? null,
            'keterangan_tempat_tanggal' => $validated['keterangan_tempat_tanggal'],
            'label_total' => $validated['label_total'],
            'tinggi_baris' => (int) ($validated['tinggi_baris'] ?? 22),
            'tampilkan_nominal' => $tampilkanNominal,
            'kolom_headers' => $headers,
            'data_baris' => $rows,
            'total_nominal' => $tampilkanNominal ? $totalNominal : 0,
            'jumlah_penerima' => count($rows),
        ]);

        return back()->with('success', 'Daftar Penyaluran Kolektif berhasil diperbarui.');
    }

    public function destroy(Request $request, DaftarPenyaluranKolektif $daftarPenyaluranKolektif): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $daftarPenyaluranKolektif->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Daftar Penyaluran Kolektif berhasil dihapus.']);
        }

        return redirect()->route('penyaluran-kolektif.index')->with('success', 'Daftar Penyaluran Kolektif berhasil dihapus.');
    }

    public function preview(DaftarPenyaluranKolektif $daftarPenyaluranKolektif): View
    {
        $pdfUrl = route('penyaluran-kolektif.pdf', $daftarPenyaluranKolektif);

        return view('pdf.viewer', [
            'title' => $daftarPenyaluranKolektif->judul_utama,
            'base64Url' => $pdfUrl.'?base64=1',
            'downloadUrl' => $pdfUrl.'?download=1',
        ]);
    }

    public function pdf(Request $request, DaftarPenyaluranKolektif $daftarPenyaluranKolektif): Response|JsonResponse
    {
        $pengaturan = PengaturanDokumen::first();
        $pdf = Pdf::loadView('pdf.daftar-penyaluran-kolektif', [
            'daftar' => $daftarPenyaluranKolektif,
            'pengaturan' => $pengaturan,
        ])->setPaper('a4', 'portrait');

        $safe = str_replace(['/', '\\'], '-', $daftarPenyaluranKolektif->kode_daftar);
        $filename = "Daftar-Penyaluran-Kolektif-{$safe}.pdf";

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

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'judul_utama' => ['required', 'string', 'max:255'],
            'sub_judul' => ['nullable', 'string', 'max:255'],
            'keterangan_tempat_tanggal' => ['required', 'string', 'max:150'],
            'label_total' => ['required', 'string', 'max:100'],
            'tinggi_baris' => ['nullable', 'integer', 'min:14', 'max:60'],
            'tampilkan_nominal' => ['required', 'boolean'],
            'table_payload_json' => ['required', 'string'],
        ]);
    }

    private function parseTablePayload(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded) || empty($decoded['headers']) || ! is_array($decoded['rows'])) {
            abort(422, 'Format data tabel tidak valid.');
        }

        $headers = collect($decoded['headers'])
            ->map(fn ($h) => trim((string) $h))
            ->filter(fn ($h) => $h !== '')
            ->values()
            ->all();

        if (empty($headers)) {
            $headers = ['NAMA'];
        }

        $colCount = count($headers);
        $rows = [];
        $totalNominal = 0.0;

        foreach ($decoded['rows'] as $row) {
            $cells = array_slice(array_pad((array) ($row['cells'] ?? []), $colCount, ''), 0, $colCount);
            $cells = array_map(fn ($v) => trim((string) $v), $cells);
            $nominal = max(0.0, (float) ($row['nominal'] ?? 0));
            $totalNominal += $nominal;

            $rows[] = [
                'cells' => $cells,
                'nominal' => $nominal,
            ];
        }

        if (empty($rows)) {
            abort(422, 'Minimal satu baris penerima harus tersedia.');
        }

        return [$headers, $rows, $totalNominal];
    }
}
