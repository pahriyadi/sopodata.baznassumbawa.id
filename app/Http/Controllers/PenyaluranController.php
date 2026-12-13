<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\ClosingMingguanItem;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\StatusBerkas;
use App\Models\TrackingBerkas;
use App\Support\DataTableHelper;
use App\Support\RekapPenyaluranHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenyaluranController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $programId = $request->query('program_bantuan_id');

        $penyalurans = Penyaluran::with(['permohonan', 'mustahik.desa.kecamatan', 'programBantuan', 'asnaf', 'petugasPenyalur'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_penyaluran', 'like', "%{$search}%")
                        ->orWhere('nomor_berita_acara', 'like', "%{$search}%")
                        ->orWhereHas('mustahik', fn ($m) => $m->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
                });
            })
            ->when($programId, fn ($q) => $q->where('program_bantuan_id', $programId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalNominal = Penyaluran::sum('nominal_disalurkan');
        $programs = ProgramBantuan::orderBy('nama_program')->get();

        // Permohonan yang sudah masuk Closing Mingguan Bendahara (dicairkan) dan belum dicatat penyalurannya
        $siapDisalurkan = Permohonan::with(['mustahik', 'closingItem.closingMingguan', 'programBantuan'])
            ->whereDoesntHave('penyaluran')
            ->whereHas('closingItem')
            ->latest()
            ->get();

        return view('penyaluran.index', compact('penyalurans', 'totalNominal', 'programs', 'search', 'programId', 'siapDisalurkan'));
    }

    public function show(Penyaluran $penyaluran): View
    {
        $penyaluran->load([
            'mustahik.desa.kecamatan',
            'mustahik.asnaf',
            'programBantuan',
            'asnaf',
            'petugasPenyalur',
            'suratRekomendasi.penandatangan',
            'permohonan.pemohon.desa.kecamatan',
            'permohonan.jenisPermohonan',
            'permohonan.adminRegistrasi',
            'permohonan.statusBerkas',
            'permohonan.lampirans',
            'permohonan.suratPermohonan',
            'permohonan.lembarDisposisis.dariUser',
            'permohonan.lembarDisposisis.kepadaJabatan',
            'permohonan.latestKeputusanPleno.rapatPleno',
            'permohonan.latestKeputusanPleno.pemutus',
            'permohonan.closingItem.closingMingguan.bendahara',
            'permohonan.trackingBerkas.statusBerkas',
            'permohonan.trackingBerkas.user',
        ]);

        return view('penyaluran.show', compact('penyaluran'));
    }

    public function data(Request $request): JsonResponse
    {
        $programId = $request->query('program_bantuan_id');

        $query = Penyaluran::query()
            ->with(['permohonan', 'mustahik.desa.kecamatan', 'programBantuan', 'asnaf'])
            ->when($programId, fn ($q) => $q->where('program_bantuan_id', $programId));

        $canDelete = (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);

        return DataTableHelper::make(
            $request,
            $query,
            ['kode_penyaluran', 'nomor_berita_acara', 'nama_penerima_aktual'],
            ['tanggal_penyaluran', null, null, 'nominal_disalurkan', 'status_penyaluran', null],
            function (Penyaluran $pen) use ($canDelete) {
                return [
                    'id' => $pen->id,
                    'kode_penyaluran' => $pen->kode_penyaluran,
                    'tanggal' => $pen->tanggal_penyaluran->format('d/m/Y'),
                    'mustahik_nama' => $pen->mustahik->nama_lengkap,
                    'penerima_aktual' => $pen->nama_penerima_aktual,
                    'program' => $pen->programBantuan->nama_program,
                    'asnaf' => $pen->asnaf->nama_asnaf,
                    'nominal_formatted' => 'Rp '.number_format((float) $pen->nominal_disalurkan, 0, ',', '.'),
                    'metode' => $pen->metode_penyaluran,
                    'status' => $pen->status_penyaluran,
                    'can_delete' => $canDelete,
                    'show_url' => route('penyaluran.show', $pen),
                    'preview_tracking_url' => route('preview.tracking-card', $pen->permohonan),
                    'preview_ba_url' => route('preview.berita-acara', $pen),
                    'destroy_url' => route('penyaluran.destroy', $pen),
                ];
            },
            function ($q, $searchValue) {
                $q->orWhereHas('mustahik', fn ($m) => $m->where('nama_lengkap', 'like', "%{$searchValue}%")->orWhere('nik', 'like', "%{$searchValue}%"));
            }
        );
    }

    public function destroy(Penyaluran $penyaluran): RedirectResponse
    {
        return back()->with('error', 'Data penyaluran bantuan dikunci permanen dan tidak dapat dihapus.');
    }

    public function store(Request $request, Permohonan $permohonan): RedirectResponse
    {
        if ($permohonan->penyaluran()->exists()) {
            return back()->with('error', 'Permohonan ini sudah memiliki data penyaluran.');
        }

        $permohonan->loadMissing(['mustahik.asnaf', 'closingItem.closingMingguan', 'latestKeputusanPleno']);

        // Guard Ketat: Wajib Disetujui Pleno, masuk Closing Bendahara, dan Mustahik Resmi — KECUALI Jalur Harian / Direktif Pimpinan
        $isJalurHarian = (bool) $permohonan->is_jalur_harian;
        $hasApprovedPleno = $permohonan->latestKeputusanPleno && $permohonan->latestKeputusanPleno->keputusan === 'Disetujui';
        $hasClosing = $permohonan->closingItem && $permohonan->closingItem->closingMingguan?->status_closing === 'Dicairkan';
        $isResmi = $permohonan->mustahik->status_kepesertaan === 'resmi';

        if (! $isJalurHarian && (! $hasApprovedPleno || ! $hasClosing || ! $isResmi)) {
            return back()->with('error', 'Akses ditolak! Pencatatan penyaluran hanya dapat dilakukan setelah permohonan Disetujui Rapat Pleno dan masuk Closing Mingguan Bendahara.');
        }

        $validated = $request->validate([
            'tanggal_penyaluran' => ['required', 'date'],
            'metode_penyaluran' => ['required', 'in:Tunai,Transfer,Barang'],
            'status_penyaluran' => ['required', 'in:Terjadwal,Disalurkan,Selesai'],
            'catatan' => ['nullable', 'string'],
            'bukti_foto' => ['nullable', 'image', 'max:5120'],
        ]);

        $asnafId = $permohonan->mustahik->asnaf_id ?? Asnaf::firstOrFail()->id;
        $nominalCair = $permohonan->closingItem?->nominal_cair
            ?? $permohonan->latestKeputusanPleno?->nominal_disetujui
            ?? $permohonan->suratRekomendasi?->nominal_disetujui
            ?? ($isJalurHarian ? $permohonan->jalur_harian_nominal : 0)
            ?? 0;
        $namaPenerima = $permohonan->mustahik->nama_lengkap;

        DB::transaction(function () use ($permohonan, $validated, $request, $asnafId, $nominalCair, $namaPenerima) {
            $urut = Penyaluran::withTrashed()->whereYear('created_at', date('Y'))->count() + 1;
            $kodePenyaluran = sprintf('PNY/%s/%s/%04d', date('Y'), date('m'), $urut);

            $fotoPath = null;
            if ($request->hasFile('bukti_foto') && $request->file('bukti_foto')->isValid()) {
                $fotoPath = $request->file('bukti_foto')->store("penyaluran/{$permohonan->id}", 'public');
            }

            Penyaluran::create([
                'kode_penyaluran' => $kodePenyaluran,
                'permohonan_id' => $permohonan->id,
                'surat_rekomendasi_id' => $permohonan->suratRekomendasi?->id,
                'mustahik_id' => $permohonan->mustahik_id,
                'program_bantuan_id' => $permohonan->program_bantuan_id,
                'asnaf_id' => $asnafId,
                'tanggal_penyaluran' => $validated['tanggal_penyaluran'],
                'nominal_disalurkan' => $nominalCair,
                'metode_penyaluran' => $validated['metode_penyaluran'],
                'nama_penerima_aktual' => $namaPenerima,
                'petugas_penyalur_id' => auth()->id(),
                'nomor_berita_acara' => 'BA-'.$kodePenyaluran,
                'bukti_foto_path' => $fotoPath,
                'status_penyaluran' => $validated['status_penyaluran'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $targetKode = $validated['status_penyaluran'] === 'Selesai' ? 'SELESAI' : 'PENYALURAN';
            $status = StatusBerkas::where('kode_status', $targetKode)->first();
            if ($status) {
                $permohonan->update(['status_berkas_id' => $status->id]);
                TrackingBerkas::create([
                    'permohonan_id' => $permohonan->id,
                    'status_berkas_id' => $status->id,
                    'user_id' => auth()->id(),
                    'keterangan' => "Penyaluran bantuan ({$kodePenyaluran}) berstatus {$validated['status_penyaluran']}.",
                    'tampil_ke_publik' => true,
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Data penyaluran bantuan berhasil dicatat.');
    }

    public function pdfBeritaAcara(Request $request, Penyaluran $penyaluran): Response|\Illuminate\Http\JsonResponse
    {
        $penyaluran->load(['permohonan.pemohon', 'mustahik.desa.kecamatan', 'programBantuan', 'asnaf', 'petugasPenyalur', 'suratRekomendasi']);
        $pdf = Pdf::loadView('pdf.berita-acara', compact('penyaluran'))->setPaper('a4', 'portrait');

        $safeFilename = str_replace(['/', '\\'], '-', $penyaluran->kode_penyaluran);
        $filename = "Berita-Acara-{$safeFilename}.pdf";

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

    public function laporan(Request $request): View
    {
        $data = $this->buildLaporanData($request);

        return view('penyaluran.laporan', $data);
    }

    public function previewLaporan(Request $request): View
    {
        $query = http_build_query([
            'tanggal_awal' => $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d')),
            'tanggal_akhir' => $request->query('tanggal_akhir', now()->endOfMonth()->format('Y-m-d')),
        ]);

        $pdfUrl = route('penyaluran.laporan.pdf').'?'.$query;

        return view('pdf.viewer', [
            'title' => 'Laporan Lengkap Penyaluran (Asnaf & Program)',
            'base64Url' => $pdfUrl.'&base64=1',
            'downloadUrl' => $pdfUrl.'&download=1',
        ]);
    }

    public function pdfLaporan(Request $request): Response|JsonResponse
    {
        $data = $this->buildLaporanData($request);
        $pdf = Pdf::loadView('pdf.laporan-penyaluran', $data)->setPaper('a4', 'portrait');
        $filename = "Laporan-Penyaluran-{$data['tanggalAwal']->format('Ymd')}-{$data['tanggalAkhir']->format('Ymd')}.pdf";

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

        $tanggalAwal = Carbon::parse($awalInput)->startOfDay();
        $tanggalAkhir = Carbon::parse($akhirInput)->endOfDay();

        if ($tanggalAkhir->lt($tanggalAwal)) {
            [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir->copy()->startOfDay(), $tanggalAwal->copy()->endOfDay()];
        }

        $prevAwal = $tanggalAwal->copy()->subYear();
        $prevAkhir = $tanggalAkhir->copy()->subYear();

        $relations = [
            'mustahik.asnaf',
            'asnaf',
            'programBantuan',
            'permohonan.closingItem',
        ];

        $penyalurans = Penyaluran::with($relations)
            ->where('status_penyaluran', 'Selesai')
            ->whereBetween('tanggal_penyaluran', [$tanggalAwal->toDateString(), $tanggalAkhir->toDateString()])
            ->orderBy('tanggal_penyaluran')
            ->orderBy('id')
            ->get();

        $prevPenyalurans = Penyaluran::with($relations)
            ->where('status_penyaluran', 'Selesai')
            ->whereBetween('tanggal_penyaluran', [$prevAwal->toDateString(), $prevAkhir->toDateString()])
            ->get();

        $rekap = RekapPenyaluranHelper::build(
            RekapPenyaluranHelper::mapPenyalurans($penyalurans),
            RekapPenyaluranHelper::mapPenyalurans($prevPenyalurans),
            (int) $tanggalAkhir->year,
            (int) $tanggalAkhir->year - 1,
            RekapPenyaluranHelper::formatPeriodeColLabel($tanggalAwal, $tanggalAkhir)
        );

        return [
            'penyalurans' => $penyalurans,
            'rekap' => $rekap,
            'pengaturan' => \App\Models\PengaturanDokumen::first(),
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'periodeAwalText' => $tanggalAwal->copy()->locale('id')->translatedFormat('j F Y'),
            'periodeAkhirText' => $tanggalAkhir->copy()->locale('id')->translatedFormat('j F Y'),
            'tanggalSignText' => now()->locale('id')->translatedFormat('l, d F Y'),
        ];
    }
}
