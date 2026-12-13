<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcaraKegiatan;
use App\Models\PengaturanDokumen;
use App\Support\DataTableHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BeritaAcaraKegiatanController extends Controller
{
    public function index(): View
    {
        $totalBa = BeritaAcaraKegiatan::count();
        $totalRapat = BeritaAcaraKegiatan::where('jenis_kegiatan', 'Rapat')->count();
        $totalPenyaluran = BeritaAcaraKegiatan::where('jenis_kegiatan', 'Penyaluran')->count();

        return view('berita-acara-kegiatan.index', compact('totalBa', 'totalRapat', 'totalPenyaluran'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = BeritaAcaraKegiatan::query()->with('user');

        return DataTableHelper::make(
            $request,
            $query,
            ['nomor_berita_acara', 'jenis_kegiatan', 'nama_kegiatan', 'tempat_kegiatan'],
            ['tanggal_kegiatan', 'jenis_kegiatan', 'nama_kegiatan', 'tempat_kegiatan', null],
            function (BeritaAcaraKegiatan $ba) {
                $fotoCount = count($ba->lampiran_fotos ?? []);

                return [
                    'nomor' => $ba->nomor_berita_acara,
                    'tanggal' => $ba->tanggal_kegiatan->format('d/m/Y'),
                    'jenis' => $ba->jenis_kegiatan,
                    'nama_kegiatan' => $ba->nama_kegiatan,
                    'tempat' => $ba->tempat_kegiatan,
                    'foto_count' => $fotoCount.' foto',
                    'show_url' => route('berita-acara-kegiatan.show', $ba),
                    'preview_url' => route('berita-acara-kegiatan.preview', $ba),
                    'destroy_url' => route('berita-acara-kegiatan.destroy', $ba),
                ];
            }
        );
    }

    public function create(): View
    {
        $pengaturan = PengaturanDokumen::first();
        $defaultNomor = $this->generateNomor();

        return view('berita-acara-kegiatan.create', compact('pengaturan', 'defaultNomor'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $fotos = $this->storeUploadedPhotos($request);

        $ba = BeritaAcaraKegiatan::create([
            'nomor_berita_acara' => $validated['nomor_berita_acara'],
            'jenis_kegiatan' => $validated['jenis_kegiatan'],
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
            'waktu_kegiatan' => $validated['waktu_kegiatan'] ?? null,
            'tempat_kegiatan' => $validated['tempat_kegiatan'],
            'peserta_kegiatan' => $validated['peserta_kegiatan'] ?? null,
            'uraian_kegiatan' => $validated['uraian_kegiatan'],
            'penandatangan_1_jabatan' => $validated['penandatangan_1_jabatan'],
            'penandatangan_1_nama' => $validated['penandatangan_1_nama'],
            'penandatangan_2_jabatan' => $validated['penandatangan_2_jabatan'],
            'penandatangan_2_nama' => $validated['penandatangan_2_nama'],
            'lampiran_fotos' => $fotos,
            'user_id' => auth()->id(),
        ]);

        if ($request->boolean('_embed')) {
            return redirect()->route('berita-acara-kegiatan.show', ['beritaAcaraKegiatan' => $ba, 'embed' => 1])->with('success', "Berita Acara {$ba->nomor_berita_acara} berhasil dibuat.");
        }

        return redirect()->route('berita-acara-kegiatan.show', $ba)->with('success', "Berita Acara {$ba->nomor_berita_acara} berhasil dibuat.");
    }

    public function show(BeritaAcaraKegiatan $beritaAcaraKegiatan): View
    {
        $beritaAcaraKegiatan->load('user');

        return view('berita-acara-kegiatan.show', ['ba' => $beritaAcaraKegiatan]);
    }

    public function edit(BeritaAcaraKegiatan $beritaAcaraKegiatan): View
    {
        $pengaturan = PengaturanDokumen::first();

        return view('berita-acara-kegiatan.edit', ['ba' => $beritaAcaraKegiatan, 'pengaturan' => $pengaturan]);
    }

    public function update(Request $request, BeritaAcaraKegiatan $beritaAcaraKegiatan): RedirectResponse
    {
        $validated = $this->validatePayload($request, $beritaAcaraKegiatan->id);

        $existingFotos = $beritaAcaraKegiatan->lampiran_fotos ?? [];
        $removeIndexes = array_map('intval', (array) $request->input('hapus_foto', []));
        $keptFotos = [];
        foreach ($existingFotos as $idx => $foto) {
            if (in_array($idx, $removeIndexes, true)) {
                if (! empty($foto['path'])) {
                    Storage::disk('public')->delete($foto['path']);
                }
                continue;
            }
            $keptFotos[] = $foto;
        }

        $newFotos = $this->storeUploadedPhotos($request);
        $mergedFotos = array_values(array_merge($keptFotos, $newFotos));

        $beritaAcaraKegiatan->update([
            'nomor_berita_acara' => $validated['nomor_berita_acara'],
            'jenis_kegiatan' => $validated['jenis_kegiatan'],
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
            'waktu_kegiatan' => $validated['waktu_kegiatan'] ?? null,
            'tempat_kegiatan' => $validated['tempat_kegiatan'],
            'peserta_kegiatan' => $validated['peserta_kegiatan'] ?? null,
            'uraian_kegiatan' => $validated['uraian_kegiatan'],
            'penandatangan_1_jabatan' => $validated['penandatangan_1_jabatan'],
            'penandatangan_1_nama' => $validated['penandatangan_1_nama'],
            'penandatangan_2_jabatan' => $validated['penandatangan_2_jabatan'],
            'penandatangan_2_nama' => $validated['penandatangan_2_nama'],
            'lampiran_fotos' => $mergedFotos,
        ]);

        if ($request->boolean('_embed')) {
            return redirect()->route('berita-acara-kegiatan.show', ['beritaAcaraKegiatan' => $beritaAcaraKegiatan, 'embed' => 1])->with('success', 'Berita Acara Kegiatan berhasil diperbarui.');
        }

        return redirect()->route('berita-acara-kegiatan.show', $beritaAcaraKegiatan)->with('success', 'Berita Acara Kegiatan berhasil diperbarui.');
    }

    public function destroy(Request $request, BeritaAcaraKegiatan $beritaAcaraKegiatan): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $beritaAcaraKegiatan->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Berita Acara Kegiatan berhasil dihapus.']);
        }

        return redirect()->route('berita-acara-kegiatan.index')->with('success', 'Berita Acara Kegiatan berhasil dihapus.');
    }

    public function preview(BeritaAcaraKegiatan $beritaAcaraKegiatan): View
    {
        $pdfUrl = route('berita-acara-kegiatan.pdf', $beritaAcaraKegiatan);

        return view('pdf.viewer', [
            'title' => 'Berita Acara — '.$beritaAcaraKegiatan->nomor_berita_acara,
            'base64Url' => $pdfUrl.'?base64=1',
            'downloadUrl' => $pdfUrl.'?download=1',
        ]);
    }

    public function pdf(Request $request, BeritaAcaraKegiatan $beritaAcaraKegiatan): Response|JsonResponse
    {
        $pengaturan = PengaturanDokumen::first();
        $pdf = Pdf::loadView('pdf.berita-acara-kegiatan', [
            'ba' => $beritaAcaraKegiatan,
            'pengaturan' => $pengaturan,
        ])->setPaper('a4', 'portrait');

        $safe = str_replace(['/', '\\'], '-', $beritaAcaraKegiatan->nomor_berita_acara);
        $filename = "Berita-Acara-{$safe}.pdf";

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
            'nomor_berita_acara' => ['required', 'string', 'max:80', 'unique:berita_acara_kegiatans,nomor_berita_acara,'.($ignoreId ?? 'NULL')],
            'jenis_kegiatan' => ['required', 'string', 'max:100'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tanggal_kegiatan' => ['required', 'date'],
            'waktu_kegiatan' => ['nullable', 'string', 'max:80'],
            'tempat_kegiatan' => ['required', 'string', 'max:200'],
            'peserta_kegiatan' => ['nullable', 'string', 'max:255'],
            'uraian_kegiatan' => ['required', 'string'],
            'penandatangan_1_jabatan' => ['required', 'string', 'max:120'],
            'penandatangan_1_nama' => ['required', 'string', 'max:150'],
            'penandatangan_2_jabatan' => ['required', 'string', 'max:120'],
            'penandatangan_2_nama' => ['required', 'string', 'max:150'],
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['nullable', 'image', 'max:5120'],
            'foto_keterangan' => ['nullable', 'array'],
            'foto_keterangan.*' => ['nullable', 'string', 'max:200'],
        ]);
    }

    private function storeUploadedPhotos(Request $request): array
    {
        $uploaded = $request->file('fotos', []);
        $keterangans = $request->input('foto_keterangan', []);
        $result = [];

        foreach ($uploaded as $idx => $file) {
            if ($file && $file->isValid()) {
                $path = $file->store('berita-acara-kegiatan', 'public');
                $result[] = [
                    'path' => $path,
                    'keterangan' => trim((string) ($keterangans[$idx] ?? '')) ?: 'Dokumentasi Kegiatan',
                ];
            }
        }

        return $result;
    }

    private function generateNomor(): string
    {
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $bulan = $romawi[(int) date('n')];
        $urut = BeritaAcaraKegiatan::withTrashed()->whereYear('tanggal_kegiatan', date('Y'))->count() + 1;

        return sprintf('%02d/BA/BAZNAS/%s/%s', $urut, $bulan, date('Y'));
    }
}
