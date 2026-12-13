<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\BeritaAcaraKegiatan;
use App\Models\ClosingMingguan;
use App\Models\ClosingMingguanItem;
use App\Models\DaftarPenyaluranKolektif;
use App\Models\PengajuanDanaAmil;
use App\Models\PengaturanDokumen;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\RapatPleno;
use App\Models\Sppd;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanKeseluruhanController extends Controller
{
    public function index(Request $request): View
    {
        return view('laporan.keseluruhan', $this->buildData($request));
    }

    public function preview(Request $request): View
    {
        $query = http_build_query([
            'tanggal_awal' => $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d')),
            'tanggal_akhir' => $request->query('tanggal_akhir', now()->endOfMonth()->format('Y-m-d')),
        ]);

        $pdfUrl = route('laporan.keseluruhan.pdf').'?'.$query;

        return view('pdf.viewer', [
            'title' => 'Laporan Lengkap Aktivitas & Keuangan BAZNAS',
            'base64Url' => $pdfUrl.'&base64=1',
            'downloadUrl' => $pdfUrl.'&download=1',
        ]);
    }

    public function pdf(Request $request): Response|JsonResponse
    {
        $data = $this->buildData($request);
        $pdf = Pdf::loadView('pdf.laporan-keseluruhan', $data)->setPaper('a4', 'portrait');
        $filename = "Laporan-Keseluruhan-{$data['tanggalAwal']->format('Ymd')}-{$data['tanggalAkhir']->format('Ymd')}.pdf";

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

    private function buildData(Request $request): array
    {
        $awalInput = (string) $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d'));
        $akhirInput = (string) $request->query('tanggal_akhir', now()->endOfMonth()->format('Y-m-d'));

        $tanggalAwal = Carbon::parse($awalInput)->startOfDay();
        $tanggalAkhir = Carbon::parse($akhirInput)->endOfDay();

        if ($tanggalAkhir->lt($tanggalAwal)) {
            [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir->copy()->startOfDay(), $tanggalAwal->copy()->endOfDay()];
        }

        $startDate = $tanggalAwal->toDateString();
        $endDate = $tanggalAkhir->toDateString();

        // 1. Permohonan & Pleno
        $permohonans = Permohonan::with(['mustahik', 'programBantuan', 'statusBerkas'])
            ->whereBetween('tanggal_pengajuan', [$startDate, $endDate])
            ->orderBy('tanggal_pengajuan')
            ->get();

        $plenos = RapatPleno::withCount('keputusans')
            ->whereBetween('tanggal_pleno', [$startDate, $endDate])
            ->orderBy('tanggal_pleno')
            ->get();

        // 2. Penyaluran Reguler & Kolektif
        $penyalurans = Penyaluran::with(['mustahik', 'programBantuan', 'asnaf'])
            ->whereBetween('tanggal_penyaluran', [$startDate, $endDate])
            ->orderBy('tanggal_penyaluran')
            ->get();

        $kolektifs = DaftarPenyaluranKolektif::with('user')
            ->whereBetween('created_at', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('created_at')
            ->get();

        // 3. Closing Transaksi (Mingguan & Harian)
        $closings = ClosingMingguan::with('bendahara')
            ->whereBetween('tanggal_closing', [$startDate, $endDate])
            ->orderBy('tanggal_closing')
            ->get();

        // 4. Dana Amil
        $danaAmils = PengajuanDanaAmil::with('user')
            ->whereBetween('tanggal_surat', [$startDate, $endDate])
            ->orderBy('tanggal_surat')
            ->get();

        // 5. SPPD
        $sppds = Sppd::with('user')
            ->whereBetween('tanggal_berangkat', [$startDate, $endDate])
            ->orderBy('tanggal_berangkat')
            ->get();

        // 6. Berita Acara Kegiatan
        $beritaAcaras = BeritaAcaraKegiatan::with('user')
            ->whereBetween('tanggal_kegiatan', [$startDate, $endDate])
            ->orderBy('tanggal_kegiatan')
            ->get();

        // Summary Rekaps
        $rekapSumberDana = ClosingMingguanItem::query()
            ->whereHas('closingMingguan', fn ($q) => $q->whereBetween('tanggal_closing', [$startDate, $endDate]))
            ->selectRaw('COALESCE(sumber_dana, "zakat") as sumber_dana, COUNT(*) as jumlah, SUM(nominal_cair) as total')
            ->groupBy('sumber_dana')
            ->get()
            ->map(fn ($r) => [
                'label' => ClosingMingguanItem::SUMBER_DANA_OPTIONS[$r->sumber_dana] ?? ucfirst($r->sumber_dana),
                'jumlah' => (int) $r->jumlah,
                'total' => (float) $r->total,
            ]);

        $rekapKategoriAmil = $danaAmils
            ->groupBy(fn ($a) => $a->kategori_pengeluaran ?: 'Belum Dikategorikan')
            ->map(fn ($grp, $kat) => [
                'kategori' => $kat,
                'jumlah' => $grp->count(),
                'dicairkan' => (float) $grp->where('status_pengajuan', 'Dicairkan')->sum('total_nominal'),
                'total' => (float) $grp->sum('total_nominal'),
            ])
            ->sortByDesc('total')
            ->values();

        $rekapProgram = ProgramBantuan::orderBy('id')->get()->map(function ($prog) use ($penyalurans) {
            $filtered = $penyalurans->where('program_bantuan_id', $prog->id);
            return [
                'nama' => $prog->nama_program,
                'jumlah' => $filtered->count(),
                'total' => (float) $filtered->sum('nominal_disalurkan'),
            ];
        })->values();

        $rekapAsnaf = Asnaf::orderBy('id')->get()->map(function ($asnaf) use ($penyalurans) {
            $filtered = $penyalurans->where('asnaf_id', $asnaf->id);
            return [
                'nama' => $asnaf->nama_asnaf,
                'jumlah' => $filtered->count(),
                'total' => (float) $filtered->sum('nominal_disalurkan'),
            ];
        })->values();

        // Rekap Status Permohonan pada periode ini
        $rekapStatusPermohonan = $permohonans
            ->groupBy(fn ($p) => $p->statusBerkas?->nama_status ?? 'Lainnya')
            ->map(fn ($grp, $status) => [
                'status' => $status,
                'jumlah' => $grp->count(),
            ])
            ->values();

        // Rekap SPPD per Kategori Perjalanan & Sumber Dana
        $rekapSppd = [
            'dalam_daerah' => $sppds->where('kategori_perjalanan', 'Dalam Daerah')->count(),
            'luar_daerah' => $sppds->where('kategori_perjalanan', 'Luar Daerah')->count(),
            'amil_nominal' => (float) $sppds->where('sumber_dana', 'AMIL')->sum('biaya_perjalanan'),
            'apbd_nominal' => (float) $sppds->where('sumber_dana', 'APBD')->sum('biaya_perjalanan'),
        ];

        // Tren Harian / Titik Tanggal pada periode filter
        $penyaluranByDate = $penyalurans->groupBy(fn ($p) => $p->tanggal_penyaluran?->format('Y-m-d'));
        $amilByDate = $danaAmils->where('status_pengajuan', 'Dicairkan')->groupBy(fn ($a) => $a->tanggal_surat?->format('Y-m-d'));
        $sppdByDate = $sppds->groupBy(fn ($s) => $s->tanggal_berangkat?->format('Y-m-d'));

        $dailyLabels = [];
        $dailyPenyaluran = [];
        $dailyDanaAmil = [];
        $dailySppd = [];

        $cursor = $tanggalAwal->copy()->startOfDay();
        $endCursor = $tanggalAkhir->copy()->startOfDay();
        $daysDiff = $cursor->diffInDays($endCursor);

        if ($daysDiff <= 45) {
            while ($cursor->lte($endCursor)) {
                $dKey = $cursor->format('Y-m-d');
                $dailyLabels[] = $cursor->format('d/m');
                $dailyPenyaluran[] = (float) ($penyaluranByDate->get($dKey)?->sum('nominal_disalurkan') ?? 0);
                $dailyDanaAmil[] = (float) ($amilByDate->get($dKey)?->sum('total_nominal') ?? 0);
                $dailySppd[] = (float) ($sppdByDate->get($dKey)?->sum('biaya_perjalanan') ?? 0);
                $cursor->addDay();
            }
        } else {
            // Jika rentang > 45 hari, agregasi per bulan agar chart tetap terbaca rapi
            $mCursor = $tanggalAwal->copy()->startOfMonth();
            $mEnd = $tanggalAkhir->copy()->startOfMonth();
            while ($mCursor->lte($mEnd)) {
                $ym = $mCursor->format('Y-m');
                $dailyLabels[] = $mCursor->locale('id')->translatedFormat('M Y');
                $dailyPenyaluran[] = (float) $penyalurans->filter(fn ($p) => $p->tanggal_penyaluran?->format('Y-m') === $ym)->sum('nominal_disalurkan');
                $dailyDanaAmil[] = (float) $danaAmils->where('status_pengajuan', 'Dicairkan')->filter(fn ($a) => $a->tanggal_surat?->format('Y-m') === $ym)->sum('total_nominal');
                $dailySppd[] = (float) $sppds->filter(fn ($s) => $s->tanggal_berangkat?->format('Y-m') === $ym)->sum('biaya_perjalanan');
                $mCursor->addMonth();
            }
        }

        return [
            'pengaturan' => PengaturanDokumen::first(),
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'periodeAwalText' => $tanggalAwal->copy()->locale('id')->translatedFormat('j F Y'),
            'periodeAkhirText' => $tanggalAkhir->copy()->locale('id')->translatedFormat('j F Y'),
            'tanggalSignText' => now()->locale('id')->translatedFormat('l, d F Y'),
            'permohonans' => $permohonans,
            'plenos' => $plenos,
            'penyalurans' => $penyalurans,
            'kolektifs' => $kolektifs,
            'closings' => $closings,
            'danaAmils' => $danaAmils,
            'sppds' => $sppds,
            'beritaAcaras' => $beritaAcaras,
            'rekapSumberDana' => $rekapSumberDana,
            'rekapKategoriAmil' => $rekapKategoriAmil,
            'rekapProgram' => $rekapProgram,
            'rekapAsnaf' => $rekapAsnaf,
            'rekapStatusPermohonan' => $rekapStatusPermohonan,
            'rekapSppd' => $rekapSppd,
            'dailyLabels' => $dailyLabels,
            'dailyPenyaluran' => $dailyPenyaluran,
            'dailyDanaAmil' => $dailyDanaAmil,
            'dailySppd' => $dailySppd,
            'totalPenyaluranReguler' => (float) $penyalurans->sum('nominal_disalurkan'),
            'totalKolektifNominal' => (float) $kolektifs->sum('total_nominal'),
            'totalKolektifPenerima' => (int) $kolektifs->sum('jumlah_penerima'),
            'totalClosingMingguan' => (float) $closings->where('jenis_closing', '!=', 'harian')->sum('total_nominal'),
            'totalClosingHarian' => (float) $closings->where('jenis_closing', 'harian')->sum('total_nominal'),
            'totalDanaAmil' => (float) $danaAmils->sum('total_nominal'),
            'totalDanaAmilDicairkan' => (float) $danaAmils->where('status_pengajuan', 'Dicairkan')->sum('total_nominal'),
            'totalSppdBiaya' => (float) $sppds->sum('biaya_perjalanan'),
        ];
    }
}
