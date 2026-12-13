<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\BeritaAcaraKegiatan;
use App\Models\ClosingMingguan;
use App\Models\ClosingMingguanItem;
use App\Models\DaftarPenyaluranKolektif;
use App\Models\Mustahik;
use App\Models\PengajuanDanaAmil;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\RapatPleno;
use App\Models\Sppd;
use App\Models\StatusBerkas;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Layanan Mustahik & Permohonan
        $totalPermohonan = Permohonan::count();
        $permohonanProses = Permohonan::whereHas('statusBerkas', fn ($q) => $q->where('is_final', false))->count();
        $permohonanSelesai = max(0, $totalPermohonan - $permohonanProses);
        $totalCalonMustahik = Mustahik::calon()->count();
        $totalMustahik = Mustahik::resmi()->count();

        // 2. Penyaluran Reguler & Kolektif
        $totalPenyaluran = (float) Penyaluran::where('status_penyaluran', '!=', 'Terjadwal')->sum('nominal_disalurkan');
        $jumlahPenyaluran = Penyaluran::count();
        $totalKolektif = (float) DaftarPenyaluranKolektif::sum('total_nominal');
        $jumlahKolektifDaftar = DaftarPenyaluranKolektif::count();
        $jumlahKolektifPenerima = (int) DaftarPenyaluranKolektif::sum('jumlah_penerima');

        // 3. Closing Transaksi (Mingguan & Harian)
        $countClosingMingguan = ClosingMingguan::where('jenis_closing', '!=', 'harian')->count();
        $totalClosingMingguan = (float) ClosingMingguan::where('jenis_closing', '!=', 'harian')->sum('total_nominal');
        $countClosingHarian = ClosingMingguan::where('jenis_closing', 'harian')->count();
        $totalClosingHarian = (float) ClosingMingguan::where('jenis_closing', 'harian')->sum('total_nominal');

        // 4. Dana Amil, SPPD, Pleno & Dokumentasi
        $totalDanaAmilCair = (float) PengajuanDanaAmil::where('status_pengajuan', 'Dicairkan')->sum('total_nominal');
        $countDanaAmilMenunggu = PengajuanDanaAmil::whereIn('status_pengajuan', ['Diajukan', 'Disetujui'])->count();
        $countDanaAmilTotal = PengajuanDanaAmil::count();

        $countSppd = Sppd::count();
        $countSppdDalam = Sppd::where('kategori_perjalanan', 'Dalam Daerah')->count();
        $countSppdLuar = Sppd::where('kategori_perjalanan', 'Luar Daerah')->count();
        $totalSppdBiaya = (float) Sppd::sum('biaya_perjalanan');

        $countRapatPleno = RapatPleno::count();
        $countBeritaAcara = BeritaAcaraKegiatan::count();

        // 5. Pipeline Status Berkas
        $statusCounts = StatusBerkas::withCount('permohonans')
            ->orderBy('urutan')
            ->get();

        // 6. Rekapitulasi per Program Bantuan
        $programPenyaluran = ProgramBantuan::withCount(['permohonans'])
            ->get()
            ->map(function ($prog) {
                $prog->total_nominal = (float) Penyaluran::where('program_bantuan_id', $prog->id)->sum('nominal_disalurkan');
                return $prog;
            })
            ->sortByDesc('total_nominal')
            ->values();

        // 7. Distribusi Sumber Dana (ClosingMingguanItem)
        $sumberRaw = ClosingMingguanItem::selectRaw('COALESCE(sumber_dana, "zakat") as sumber_dana, SUM(nominal_cair) as total, COUNT(*) as jumlah')
            ->groupBy('sumber_dana')
            ->get()
            ->keyBy('sumber_dana');

        $sumberDanaStats = collect(ClosingMingguanItem::SUMBER_DANA_OPTIONS)->map(function ($label, $key) use ($sumberRaw) {
            $row = $sumberRaw->get($key);
            return [
                'key' => $key,
                'label' => $label,
                'total' => (float) ($row->total ?? 0),
                'jumlah' => (int) ($row->jumlah ?? 0),
            ];
        })->values();

        // 8. Distribusi per Asnaf (Penyaluran)
        $asnafStats = Asnaf::withCount('mustahiks')
            ->orderBy('id')
            ->get()
            ->map(function ($asnaf) {
                $asnaf->total_nominal = (float) Penyaluran::where('asnaf_id', $asnaf->id)->sum('nominal_disalurkan');
                return $asnaf;
            });

        // 9. Tren 6 Bulan Terakhir (Penyaluran, Dana Amil Dicairkan, SPPD)
        $monthlyLabels = [];
        $monthlyPenyaluran = [];
        $monthlyDanaAmil = [];
        $monthlySppd = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $monthlyLabels[] = $month->locale('id')->translatedFormat('M Y');
            $monthlyPenyaluran[] = (float) Penyaluran::whereBetween('tanggal_penyaluran', [$start, $end])->sum('nominal_disalurkan');
            $monthlyDanaAmil[] = (float) PengajuanDanaAmil::where('status_pengajuan', 'Dicairkan')
                ->whereBetween('tanggal_surat', [$start, $end])
                ->sum('total_nominal');
            $monthlySppd[] = (float) Sppd::whereBetween('tanggal_berangkat', [$start, $end])->sum('biaya_perjalanan');
        }

        // 10. Permohonan Terbaru & Aktivitas Lintas Modul
        $permohonanTerbaru = Permohonan::with(['mustahik', 'pemohon', 'jenisPermohonan', 'programBantuan', 'statusBerkas'])
            ->latest()
            ->limit(6)
            ->get();

        $aktivitasTerkini = collect()
            ->merge(ClosingMingguan::latest()->limit(3)->get()->map(fn ($c) => [
                'jenis' => $c->jenis_closing === 'harian' ? 'Closing Harian' : 'Closing Mingguan',
                'badge_cls' => $c->jenis_closing === 'harian' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800',
                'judul' => $c->kode_closing,
                'sub' => $c->jumlah_berkas.' transaksi • Rp '.number_format((float) $c->total_nominal, 0, ',', '.'),
                'waktu' => $c->created_at,
                'url' => route('closing.show', $c),
            ]))
            ->merge(PengajuanDanaAmil::latest()->limit(3)->get()->map(fn ($a) => [
                'jenis' => 'Dana Amil',
                'badge_cls' => 'bg-blue-100 text-blue-800',
                'judul' => $a->nomor_surat.' — '.$a->perihal,
                'sub' => ($a->kategori_pengeluaran ?: 'Operasional').' • Rp '.number_format((float) $a->total_nominal, 0, ',', '.'),
                'waktu' => $a->created_at,
                'url' => route('dana-amil.show', $a),
            ]))
            ->merge(Sppd::latest()->limit(3)->get()->map(fn ($s) => [
                'jenis' => 'SPPD ('.$s->sumber_dana.')',
                'badge_cls' => 'bg-indigo-100 text-indigo-800',
                'judul' => $s->nomor_sppd.' — '.$s->pegawai_nama,
                'sub' => ($s->kategori_perjalanan ?? 'Dalam Daerah').' ke '.$s->tempat_tujuan.' • Rp '.number_format((float) $s->biaya_perjalanan, 0, ',', '.'),
                'waktu' => $s->created_at,
                'url' => route('sppd.show', $s),
            ]))
            ->merge(BeritaAcaraKegiatan::latest()->limit(2)->get()->map(fn ($b) => [
                'jenis' => 'Berita Acara',
                'badge_cls' => 'bg-slate-100 text-slate-800',
                'judul' => $b->nama_kegiatan,
                'sub' => $b->nomor_berita_acara.' • '.$b->tempat_kegiatan,
                'waktu' => $b->created_at,
                'url' => route('berita-acara-kegiatan.show', $b),
            ]))
            ->sortByDesc('waktu')
            ->take(8)
            ->values();

        return view('dashboard', compact(
            'totalPermohonan',
            'permohonanProses',
            'permohonanSelesai',
            'totalCalonMustahik',
            'totalMustahik',
            'totalPenyaluran',
            'jumlahPenyaluran',
            'totalKolektif',
            'jumlahKolektifDaftar',
            'jumlahKolektifPenerima',
            'countClosingMingguan',
            'totalClosingMingguan',
            'countClosingHarian',
            'totalClosingHarian',
            'totalDanaAmilCair',
            'countDanaAmilMenunggu',
            'countDanaAmilTotal',
            'countSppd',
            'countSppdDalam',
            'countSppdLuar',
            'totalSppdBiaya',
            'countRapatPleno',
            'countBeritaAcara',
            'statusCounts',
            'programPenyaluran',
            'sumberDanaStats',
            'asnafStats',
            'monthlyLabels',
            'monthlyPenyaluran',
            'monthlyDanaAmil',
            'monthlySppd',
            'permohonanTerbaru',
            'aktivitasTerkini'
        ));
    }
}
