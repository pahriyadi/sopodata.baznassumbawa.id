<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\LembarDisposisi;
use App\Models\Permohonan;
use App\Models\RumahSinggah;
use App\Models\StatusBerkas;
use App\Models\SuratPermohonan;
use App\Models\SuratRekomendasi;
use App\Models\TrackingBerkas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DokumenController extends Controller
{
    public function saveSuratPermohonan(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'asal_surat' => ['nullable', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:255'],
            'isi_ringkas' => ['nullable', 'string'],
            'diagnosa_sakit' => ['nullable', 'string', 'max:150'],
            'tindakan_perawatan' => ['nullable', 'string', 'max:150'],
            'rumah_sakit' => ['nullable', 'string', 'max:150'],
            'lokasi_usaha' => ['nullable', 'string', 'max:200'],
        ]);

        SuratPermohonan::updateOrCreate(
            ['permohonan_id' => $permohonan->id],
            $validated + ['created_by' => auth()->id()]
        );

        return back()->with('success', 'Data Surat Permohonan berhasil disimpan.');
    }

    public function storeDisposisi(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $validated = $request->validate([
            'judul_disposisi' => ['nullable', 'string', 'max:150'],
            'nomor_agenda' => ['nullable', 'string', 'max:100'],
            'tanggal_disposisi' => ['required', 'date'],
            'kepada_jabatan_id' => ['nullable', 'exists:jabatans,id'],
            'kepada_user_id' => ['nullable', 'exists:users,id'],
            'sifat_disposisi' => ['required', 'in:Biasa,Segera,Sangat Segera,Rahasia'],
            'instruksi_harap' => ['nullable', 'string', 'max:150'],
            'isi_disposisi' => ['required', 'string'],
            'catatan_ketua' => ['nullable', 'string'],
            'catatan_waka' => ['nullable', 'string'],
            'lama_menempati' => ['nullable', 'string', 'max:100'],
            'catatan_tindak_lanjut' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($permohonan, $validated) {
            LembarDisposisi::create([
                'permohonan_id' => $permohonan->id,
                'judul_disposisi' => $validated['judul_disposisi'] ?? null,
                'nomor_agenda' => $validated['nomor_agenda'] ?? null,
                'tanggal_disposisi' => $validated['tanggal_disposisi'],
                'dari_user_id' => auth()->id(),
                'kepada_jabatan_id' => $validated['kepada_jabatan_id'] ?? null,
                'kepada_user_id' => $validated['kepada_user_id'] ?? null,
                'sifat_disposisi' => $validated['sifat_disposisi'],
                'instruksi_harap' => $validated['instruksi_harap'] ?? null,
                'isi_disposisi' => $validated['isi_disposisi'],
                'catatan_ketua' => $validated['catatan_ketua'] ?? null,
                'catatan_waka' => $validated['catatan_waka'] ?? null,
                'lama_menempati' => $validated['lama_menempati'] ?? null,
                'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? null,
                'status_disposisi' => 'Diteruskan',
            ]);

            $statusDisposisi = StatusBerkas::where('kode_status', 'DISPOSISI')->first();
            if ($statusDisposisi && $permohonan->status_berkas_id !== $statusDisposisi->id) {
                $permohonan->update(['status_berkas_id' => $statusDisposisi->id]);
                TrackingBerkas::create([
                    'permohonan_id' => $permohonan->id,
                    'status_berkas_id' => $statusDisposisi->id,
                    'user_id' => auth()->id(),
                    'keterangan' => 'Lembar disposisi pimpinan telah diterbitkan.',
                    'tampil_ke_publik' => true,
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Lembar Disposisi berhasil diterbitkan.');
    }

    public function saveRekomendasi(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $permohonan->loadMissing('closingItem');

        if (! $permohonan->closingItem) {
            return back()->with('error', 'Surat Rekomendasi hanya dapat diterbitkan setelah permohonan masuk Closing Mingguan Bendahara.');
        }

        $existingId = $permohonan->suratRekomendasi?->id;

        $validated = $request->validate([
            'nomor_rekomendasi' => ['required', 'string', 'max:100', 'unique:surat_rekomendasis,nomor_rekomendasi,'.($existingId ?? 'NULL')],
            'tanggal_rekomendasi' => ['required', 'date'],
            'jenis_rekomendasi' => ['required', 'string', 'max:60'],
            'tujuan_instansi' => ['nullable', 'string', 'max:150'],
            'nominal_disetujui' => ['nullable', 'numeric', 'min:0'],
            'bentuk_bantuan' => ['required', 'string', 'max:100'],
            'isi_rekomendasi' => ['required', 'string'],
            'status_persetujuan' => ['required', 'in:Draft,Disetujui,Ditolak'],
        ]);

        if (! isset($validated['nominal_disetujui']) || $validated['nominal_disetujui'] === null) {
            $validated['nominal_disetujui'] = $permohonan->closingItem->nominal_cair;
        }

        DB::transaction(function () use ($permohonan, $validated) {
            SuratRekomendasi::updateOrCreate(
                ['permohonan_id' => $permohonan->id],
                $validated + ['penandatangan_id' => auth()->id()]
            );

            if ($validated['status_persetujuan'] === 'Disetujui') {
                $statusRek = StatusBerkas::where('kode_status', 'REKOMENDASI')->first();
                if ($statusRek) {
                    $permohonan->update(['status_berkas_id' => $statusRek->id]);
                    TrackingBerkas::create([
                        'permohonan_id' => $permohonan->id,
                        'status_berkas_id' => $statusRek->id,
                        'user_id' => auth()->id(),
                        'keterangan' => "Surat Rekomendasi ({$validated['nomor_rekomendasi']}) telah disetujui.",
                        'tampil_ke_publik' => true,
                        'created_at' => now(),
                    ]);
                }
            } elseif ($validated['status_persetujuan'] === 'Ditolak') {
                $statusTolak = StatusBerkas::where('kode_status', 'DITOLAK')->first();
                if ($statusTolak) {
                    $permohonan->update(['status_berkas_id' => $statusTolak->id]);
                    TrackingBerkas::create([
                        'permohonan_id' => $permohonan->id,
                        'status_berkas_id' => $statusTolak->id,
                        'user_id' => auth()->id(),
                        'keterangan' => 'Permohonan tidak disetujui pada tahap rekomendasi.',
                        'tampil_ke_publik' => true,
                        'created_at' => now(),
                    ]);
                }
            }
        });

        return back()->with('success', 'Surat Rekomendasi berhasil disimpan.');
    }

    public function preview(Request $request, string $type, string $id): View
    {
        $map = [
            'surat-permohonan' => ['Surat Permohonan', route('pdf.surat-permohonan', $id)],
            'permohonan-rekomendasi' => ['Surat Permohonan Rekomendasi', route('pdf.surat-permohonan', $id).'?varian=rekomendasi'],
            'disposisi' => ['Lembar Disposisi', route('pdf.disposisi', $id)],
            'rekomendasi' => ['Surat Rekomendasi', route('pdf.rekomendasi', $id)],
            'tracking-card' => ['Tanda Terima & Kode Tracking', route('pdf.tracking-card', $id)],
            'berita-acara' => ['Berita Acara Penyaluran', route('pdf.berita-acara', $id)],
            'berita-acara-pleno' => ['Berita Acara Rapat Pleno', route('pdf.berita-acara-pleno', $id)],
            'closing-mingguan' => ['Daftar Pencairan Mingguan', route('closing.pdf', $id)],
            'rumah-singgah-formulir' => ['Formulir Penghuni Rumah Singgah', route('pdf.rumah-singgah.formulir', $id)],
            'rumah-singgah-pernyataan' => ['Surat Pernyataan Tata Tertib', route('pdf.rumah-singgah.pernyataan', $id)],
            'rumah-singgah-perpanjangan' => ['Formulir Perpanjangan Rumah Singgah', route('pdf.rumah-singgah.perpanjangan', $id)],
            'rumah-singgah-rekomendasi' => ['Surat Rekomendasi Rumah Singgah', route('pdf.rumah-singgah.rekomendasi', $id)],
        ];

        abort_unless(isset($map[$type]), 404);
        [$title, $pdfUrl] = $map[$type];

        return view('pdf.viewer', [
            'title' => $title,
            'base64Url' => $pdfUrl.(str_contains($pdfUrl, '?') ? '&' : '?').'base64=1',
            'downloadUrl' => $pdfUrl.(str_contains($pdfUrl, '?') ? '&' : '?').'download=1',
        ]);
    }

    private function respondPdf($pdf, string $filename, Request $request): Response|\Illuminate\Http\JsonResponse
    {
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

    public function pdfSuratPermohonan(Request $request, Permohonan $permohonan): Response|JsonResponse
    {
        $permohonan->load(['mustahik.desa.kecamatan', 'mustahik.asnaf', 'pemohon', 'jenisPermohonan', 'programBantuan', 'suratPermohonan', 'suratRekomendasi', 'rumahSinggah', 'lampirans']);
        $varian = (string) $request->query('varian', '');
        $pdf = Pdf::loadView('pdf.surat-permohonan', compact('permohonan', 'varian'))->setPaper('a4', 'portrait');

        return $this->respondPdf($pdf, "Surat-Permohonan-{$permohonan->kode_tracking}.pdf", $request);
    }

    public function pdfDisposisi(Request $request, Permohonan $permohonan): Response|JsonResponse
    {
        $permohonan->load(['mustahik.desa.kecamatan', 'mustahik.asnaf', 'pemohon', 'jenisPermohonan', 'programBantuan', 'lembarDisposisis.dariUser', 'lembarDisposisis.kepadaJabatan', 'lembarDisposisis.kepadaUser', 'rumahSinggah']);
        $jabatans = Jabatan::where('is_active', true)->where('kode_jabatan', '!=', 'KETUA')->orderBy('urutan_hierarki')->get();
        $pdf = Pdf::loadView('pdf.lembar-disposisi', compact('permohonan', 'jabatans'))->setPaper('a5', 'landscape');

        return $this->respondPdf($pdf, "Lembar-Disposisi-{$permohonan->kode_tracking}.pdf", $request);
    }

    public function pdfRekomendasi(Request $request, Permohonan $permohonan): Response|JsonResponse
    {
        $permohonan->load(['mustahik.desa.kecamatan', 'mustahik.asnaf', 'pemohon', 'jenisPermohonan', 'programBantuan', 'suratPermohonan', 'rumahSinggah', 'suratRekomendasi.penandatangan']);
        $pdf = Pdf::loadView('pdf.surat-rekomendasi', compact('permohonan'))->setPaper('a4', 'portrait');

        return $this->respondPdf($pdf, "Surat-Rekomendasi-{$permohonan->kode_tracking}.pdf", $request);
    }

    public function pdfTrackingCard(Request $request, Permohonan $permohonan): Response|JsonResponse
    {
        $permohonan->load(['mustahik.desa.kecamatan', 'pemohon', 'jenisPermohonan', 'programBantuan', 'statusBerkas', 'adminRegistrasi']);

        $trackingBaseUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/').'/cek-progres';
        $trackingDirectUrl = $trackingBaseUrl.'?kode='.urlencode($permohonan->kode_tracking);

        $pdf = Pdf::loadView('pdf.tanda-terima-tracking', compact('permohonan', 'trackingBaseUrl', 'trackingDirectUrl'))
            ->setPaper('a5', 'landscape');

        return $this->respondPdf($pdf, "Tanda-Terima-Tracking-{$permohonan->kode_tracking}.pdf", $request);
    }

    public function saveRumahSinggah(Request $request, Permohonan $permohonan): RedirectResponse
    {
        $validated = $request->validate([
            'nama_penghuni' => ['required', 'string', 'max:150'],
            'nik_penghuni' => ['nullable', 'digits:16'],
            'no_hp_penghuni' => ['nullable', 'string', 'max:20'],
            'status_penghuni' => ['required', 'in:Pasien,Pendamping'],
            'hubungan_dengan_pasien' => ['required', 'string', 'max:100'],
            'rumah_sakit_rujukan' => ['nullable', 'string', 'max:150'],
            'nomor_kamar' => ['nullable', 'string', 'max:30'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar_rencana' => ['required', 'date', 'after_or_equal:tanggal_masuk'],
            'tanggal_perpanjangan_sd' => ['nullable', 'date', 'after_or_equal:tanggal_keluar_rencana'],
            'alasan_perpanjangan' => ['nullable', 'string'],
            'perpanjangan_ke' => ['nullable', 'integer', 'min:1'],
            'status_hunian' => ['required', 'in:Aktif,Diperpanjang,Selesai'],
            'catatan' => ['nullable', 'string'],
        ]);

        $existing = $permohonan->rumahSinggah;
        $nomor = $existing?->nomor_formulir ?? sprintf('RS-MTR/%s/%04d', date('Y'), $permohonan->id);

        RumahSinggah::updateOrCreate(
            ['permohonan_id' => $permohonan->id],
            $validated + [
                'nomor_formulir' => $nomor,
                'created_by' => $existing?->created_by ?? auth()->id(),
            ]
        );

        return back()->with('success', 'Data Rumah Singgah Mataram berhasil disimpan.');
    }

    public function pdfRumahSinggah(Request $request, Permohonan $permohonan, string $doc): Response|JsonResponse
    {
        abort_unless(in_array($doc, ['formulir', 'pernyataan', 'perpanjangan', 'rekomendasi'], true), 404);
        $permohonan->load(['mustahik.desa.kecamatan', 'pemohon', 'rumahSinggah']);
        abort_if(! $permohonan->rumahSinggah, 404);

        $pdf = Pdf::loadView("pdf.rumah-singgah-{$doc}", compact('permohonan'))->setPaper('a4', 'portrait');

        return $this->respondPdf($pdf, "Rumah-Singgah-{$doc}-{$permohonan->kode_tracking}.pdf", $request);
    }
}
