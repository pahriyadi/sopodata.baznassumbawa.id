<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Api\NotifikasiApiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BeritaAcaraKegiatanController;
use App\Http\Controllers\ClosingMingguanController;
use App\Http\Controllers\DaftarPenyaluranKolektifController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\LaporanKeseluruhanController;
use App\Http\Controllers\Master\PengaturanDokumenController;
use App\Http\Controllers\Master\PengaturanSistemController;
use App\Http\Controllers\Master\ProgramController;
use App\Http\Controllers\Master\StatusBerkasController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\MasterSppdReferensiController;
use App\Http\Controllers\MustahikController;
use App\Http\Controllers\PengajuanDanaAmilController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\PermohonanController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SppdController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\RapatPlenoController;
use Illuminate\Support\Facades\Route;

// Halaman Publik: Cek Progres Berkas Pemohon & Presensi QR Staf
Route::get('/', [PublicTrackingController::class, 'index'])->name('public.tracking');
Route::get('/cek-progres', [PublicTrackingController::class, 'index'])->name('public.tracking.cek');
Route::get('/presensi/scan', [PresensiController::class, 'scan'])->name('presensi.scan');
Route::post('/presensi/scan', [PresensiController::class, 'storeScan'])->name('presensi.scan.store');
Route::get('/presensi/kiosk', [PresensiController::class, 'kiosk'])->name('presensi.kiosk');
Route::post('/presensi/kiosk', [PresensiController::class, 'storeKiosk'])->name('presensi.kiosk.store');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::post('/login/google', [LoginController::class, 'loginWithGoogle'])->name('login.google');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Panel Internal (Wajib Login & Cek Hak Akses Role)
Route::middleware(['auth', \App\Http\Middleware\CheckMenuAccess::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/d/l9r', [LaporanKeseluruhanController::class, 'index'])->name('laporan.keseluruhan');
    Route::get('/d/l9r/preview', [LaporanKeseluruhanController::class, 'preview'])->name('laporan.keseluruhan.preview');
    Route::get('/d/l9r/pdf', [LaporanKeseluruhanController::class, 'pdf'])->name('laporan.keseluruhan.pdf');

    // Calon Mustahik & Satu Data Mustahik Resmi (Full CRUD + Server-Side DataTables)
    Route::get('/d/m7q/k9x2m7', [MustahikController::class, 'calonIndex'])->name('mustahik.calon');
    Route::get('/d/m7q', [MustahikController::class, 'index'])->name('mustahik.index');
    Route::get('/d/m7q/data', [MustahikController::class, 'data'])->name('mustahik.data');
    Route::get('/d/m7q/lookup-nik', [MustahikController::class, 'lookupByNik'])->name('mustahik.lookup-nik');
    Route::get('/d/m7q/lookup-lembaga', [MustahikController::class, 'lookupLembaga'])->name('mustahik.lookup-lembaga');
    Route::get('/d/m7q/{mustahik}', [MustahikController::class, 'show'])->name('mustahik.show');
    Route::get('/d/m7q/{mustahik}/edit', [MustahikController::class, 'edit'])->name('mustahik.edit');
    Route::put('/d/m7q/{mustahik}', [MustahikController::class, 'update'])->name('mustahik.update');
    Route::delete('/d/m7q/{mustahik}', [MustahikController::class, 'destroy'])->name('mustahik.destroy');
    Route::post('/d/m7q/{mustahik}/request-unlock', [MustahikController::class, 'requestUnlock'])->name('mustahik.request-unlock');
    Route::post('/d/m7q/{mustahik}/unlock-edit', [MustahikController::class, 'unlockEdit'])->name('mustahik.unlock-edit');
    Route::post('/d/m7q/{mustahik}/lock-edit', [MustahikController::class, 'lockEdit'])->name('mustahik.lock-edit');
    Route::post('/d/m7q/{mustahik}/request-delete', [MustahikController::class, 'requestDelete'])->name('mustahik.request-delete');
    Route::post('/d/m7q/{mustahik}/approve-delete', [MustahikController::class, 'approveDelete'])->name('mustahik.approve-delete');
    Route::post('/d/m7q/{mustahik}/revoke-delete', [MustahikController::class, 'revokeDelete'])->name('mustahik.revoke-delete');

    // Administrasi Permohonan (Full CRUD + Server-Side DataTables)
    Route::get('/d/p9k', [PermohonanController::class, 'index'])->name('permohonan.index');
    Route::get('/d/p9k/data', [PermohonanController::class, 'data'])->name('permohonan.data');
    Route::get('/d/p9k/x7Km9pQ2vR4wL8nT', [PermohonanController::class, 'create'])->name('permohonan.create');
    Route::post('/d/p9k', [PermohonanController::class, 'store'])->name('permohonan.store');
    Route::get('/d/p9k/{permohonan}', [PermohonanController::class, 'show'])->name('permohonan.show');
    Route::get('/d/p9k/{permohonan}/edit', [PermohonanController::class, 'edit'])->name('permohonan.edit');
    Route::put('/d/p9k/{permohonan}', [PermohonanController::class, 'update'])->name('permohonan.update');
    Route::delete('/d/p9k/{permohonan}', [PermohonanController::class, 'destroy'])->name('permohonan.destroy');
    Route::post('/d/p9k/{permohonan}/status', [PermohonanController::class, 'updateStatus'])->name('permohonan.status');
    Route::post('/d/p9k/{permohonan}/request-unlock', [PermohonanController::class, 'requestUnlock'])->name('permohonan.request-unlock');
    Route::post('/d/p9k/{permohonan}/unlock-edit', [PermohonanController::class, 'unlockEdit'])->name('permohonan.unlock-edit');
    Route::post('/d/p9k/{permohonan}/lock-edit', [PermohonanController::class, 'lockEdit'])->name('permohonan.lock-edit');
    Route::post('/d/p9k/{permohonan}/request-delete', [PermohonanController::class, 'requestDelete'])->name('permohonan.request-delete');
    Route::post('/d/p9k/{permohonan}/approve-delete', [PermohonanController::class, 'approveDelete'])->name('permohonan.approve-delete');
    Route::post('/d/p9k/{permohonan}/revoke-delete', [PermohonanController::class, 'revokeDelete'])->name('permohonan.revoke-delete');
    Route::post('/d/p9k/{permohonan}/jalur-harian', [PermohonanController::class, 'jalurHarian'])->name('permohonan.jalur-harian');
    Route::patch('/lampiran/{lampiran}/verify', [PermohonanController::class, 'toggleLampiran'])->name('lampiran.verify');

    // Rapat Pleno (CRUD + Server-Side DataTables)
    Route::get('/d/r4p', [RapatPlenoController::class, 'index'])->name('pleno.index');
    Route::get('/d/r4p/data', [RapatPlenoController::class, 'data'])->name('pleno.data');
    Route::post('/d/r4p', [RapatPlenoController::class, 'store'])->name('pleno.store');
    Route::get('/d/r4p/{rapatPleno}', [RapatPlenoController::class, 'show'])->name('pleno.show');
    Route::post('/d/r4p/{rapatPleno}/decide', [RapatPlenoController::class, 'decide'])->name('pleno.decide');
    Route::delete('/d/r4p/{rapatPleno}/keputusan/{keputusanPleno}', [RapatPlenoController::class, 'destroyKeputusan'])->name('pleno.keputusan.destroy');
    Route::patch('/d/r4p/{rapatPleno}/finish', [RapatPlenoController::class, 'finish'])->name('pleno.finish');
    Route::patch('/d/r4p/{rapatPleno}/reopen', [RapatPlenoController::class, 'reopen'])->name('pleno.reopen');
    Route::get('/d/r4p/{rapatPleno}/pdf/berita-acara', [RapatPlenoController::class, 'pdfBeritaAcara'])->name('pdf.berita-acara-pleno');
    Route::delete('/d/r4p/{rapatPleno}', [RapatPlenoController::class, 'destroy'])->name('pleno.destroy');

    // Closing Mingguan Bendahara (CRUD + Server-Side DataTables)
    Route::get('/d/c8w', [ClosingMingguanController::class, 'index'])->name('closing.index');
    Route::get('/d/c8w/data', [ClosingMingguanController::class, 'data'])->name('closing.data');
    Route::post('/d/c8w', [ClosingMingguanController::class, 'store'])->name('closing.store');
    Route::post('/d/c8w/harian', [ClosingMingguanController::class, 'storeHarian'])->name('closing.store-harian');
    Route::get('/d/c8w/{closingMingguan}', [ClosingMingguanController::class, 'show'])->name('closing.show');
    Route::put('/d/c8w/{closingMingguan}', [ClosingMingguanController::class, 'update'])->name('closing.update');
    Route::patch('/d/c8w/{closingMingguan}/items/{item}', [ClosingMingguanController::class, 'updateItem'])->name('closing.item.update');
    Route::post('/d/c8w/{closingMingguan}/broadcast-wa', [ClosingMingguanController::class, 'broadcastWa'])->name('closing.broadcast-wa');
    Route::delete('/d/c8w/{closingMingguan}', [ClosingMingguanController::class, 'destroy'])->name('closing.destroy');
    Route::get('/d/c8w/{closingMingguan}/pdf', [ClosingMingguanController::class, 'pdf'])->name('closing.pdf');

    // Preview Dokumen PDF Sebelum Download
    Route::get('/dokumen/preview/{type}/{id}', [DokumenController::class, 'preview'])->name('dokumen.preview');
    Route::get('/preview/surat-permohonan/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'surat-permohonan', 'id' => $id]))->name('preview.surat-permohonan');
    Route::get('/preview/permohonan-rekomendasi/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'permohonan-rekomendasi', 'id' => $id]))->name('preview.permohonan-rekomendasi');
    Route::get('/preview/disposisi/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'disposisi', 'id' => $id]))->name('preview.disposisi');
    Route::get('/preview/rekomendasi/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'rekomendasi', 'id' => $id]))->name('preview.rekomendasi');
    Route::get('/preview/tracking-card/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'tracking-card', 'id' => $id]))->name('preview.tracking-card');
    Route::get('/preview/berita-acara/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'berita-acara', 'id' => $id]))->name('preview.berita-acara');
    Route::get('/preview/berita-acara-pleno/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'berita-acara-pleno', 'id' => $id]))->name('preview.berita-acara-pleno');
    Route::get('/preview/closing-mingguan/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'closing-mingguan', 'id' => $id]))->name('preview.closing-mingguan');
    Route::get('/preview/rumah-singgah-formulir/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'rumah-singgah-formulir', 'id' => $id]))->name('preview.rumah-singgah.formulir');
    Route::get('/preview/rumah-singgah-pernyataan/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'rumah-singgah-pernyataan', 'id' => $id]))->name('preview.rumah-singgah.pernyataan');
    Route::get('/preview/rumah-singgah-perpanjangan/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'rumah-singgah-perpanjangan', 'id' => $id]))->name('preview.rumah-singgah.perpanjangan');
    Route::get('/preview/rumah-singgah-rekomendasi/{id}', fn (string $id) => redirect()->route('dokumen.preview', ['type' => 'rumah-singgah-rekomendasi', 'id' => $id]))->name('preview.rumah-singgah.rekomendasi');

    // Dokumen Penting (Save & PDF Stream/Download)
    Route::post('/d/p9k/{permohonan}/surat-permohonan', [DokumenController::class, 'saveSuratPermohonan'])->name('dokumen.surat-permohonan.save');
    Route::post('/d/p9k/{permohonan}/disposisi', [DokumenController::class, 'storeDisposisi'])->name('dokumen.disposisi.store');
    Route::post('/d/p9k/{permohonan}/rekomendasi', [DokumenController::class, 'saveRekomendasi'])->name('dokumen.rekomendasi.save');
    Route::post('/d/p9k/{permohonan}/rumah-singgah', [DokumenController::class, 'saveRumahSinggah'])->name('dokumen.rumah-singgah.save');

    Route::get('/d/p9k/{permohonan}/pdf/surat-permohonan', [DokumenController::class, 'pdfSuratPermohonan'])->name('pdf.surat-permohonan');
    Route::get('/d/p9k/{permohonan}/pdf/disposisi', [DokumenController::class, 'pdfDisposisi'])->name('pdf.disposisi');
    Route::get('/d/p9k/{permohonan}/pdf/rekomendasi', [DokumenController::class, 'pdfRekomendasi'])->name('pdf.rekomendasi');
    Route::get('/d/p9k/{permohonan}/pdf/tracking-card', [DokumenController::class, 'pdfTrackingCard'])->name('pdf.tracking-card');
    Route::get('/d/p9k/{permohonan}/pdf/rumah-singgah/formulir', fn (\App\Models\Permohonan $permohonan, \Illuminate\Http\Request $r) => app(DokumenController::class)->pdfRumahSinggah($r, $permohonan, 'formulir'))->name('pdf.rumah-singgah.formulir');
    Route::get('/d/p9k/{permohonan}/pdf/rumah-singgah/pernyataan', fn (\App\Models\Permohonan $permohonan, \Illuminate\Http\Request $r) => app(DokumenController::class)->pdfRumahSinggah($r, $permohonan, 'pernyataan'))->name('pdf.rumah-singgah.pernyataan');
    Route::get('/d/p9k/{permohonan}/pdf/rumah-singgah/perpanjangan', fn (\App\Models\Permohonan $permohonan, \Illuminate\Http\Request $r) => app(DokumenController::class)->pdfRumahSinggah($r, $permohonan, 'perpanjangan'))->name('pdf.rumah-singgah.perpanjangan');
    Route::get('/d/p9k/{permohonan}/pdf/rumah-singgah/rekomendasi', fn (\App\Models\Permohonan $permohonan, \Illuminate\Http\Request $r) => app(DokumenController::class)->pdfRumahSinggah($r, $permohonan, 'rekomendasi'))->name('pdf.rumah-singgah.rekomendasi');

    // Penyaluran (CRUD + Server-Side DataTables)
    Route::get('/d/s5n', [PenyaluranController::class, 'index'])->name('penyaluran.index');
    Route::get('/d/s5n/data', [PenyaluranController::class, 'data'])->name('penyaluran.data');
    Route::get('/d/s5n/laporan', [PenyaluranController::class, 'laporan'])->name('penyaluran.laporan');
    Route::get('/d/s5n/laporan/preview', [PenyaluranController::class, 'previewLaporan'])->name('penyaluran.laporan.preview');
    Route::get('/d/s5n/laporan/pdf', [PenyaluranController::class, 'pdfLaporan'])->name('penyaluran.laporan.pdf');
    Route::get('/d/s5n/{penyaluran}', [PenyaluranController::class, 'show'])->name('penyaluran.show');
    Route::post('/d/p9k/{permohonan}/penyaluran', [PenyaluranController::class, 'store'])->name('penyaluran.store');
    Route::delete('/d/s5n/{penyaluran}', [PenyaluranController::class, 'destroy'])->name('penyaluran.destroy');
    Route::get('/d/s5n/{penyaluran}/pdf/berita-acara', [PenyaluranController::class, 'pdfBeritaAcara'])->name('pdf.berita-acara');

    // Daftar Penyaluran Kolektif Fleksibel (Siswa/Siswi, GTT, Mustahik Kolektif)
    Route::get('/d/k3p', [DaftarPenyaluranKolektifController::class, 'index'])->name('penyaluran-kolektif.index');
    Route::get('/d/k3p/data', [DaftarPenyaluranKolektifController::class, 'data'])->name('penyaluran-kolektif.data');
    Route::get('/d/k3p/w7m2n9x4', [DaftarPenyaluranKolektifController::class, 'create'])->name('penyaluran-kolektif.create');
    Route::post('/d/k3p', [DaftarPenyaluranKolektifController::class, 'store'])->name('penyaluran-kolektif.store');
    Route::get('/d/k3p/{daftarPenyaluranKolektif}/edit', [DaftarPenyaluranKolektifController::class, 'edit'])->name('penyaluran-kolektif.edit');
    Route::put('/d/k3p/{daftarPenyaluranKolektif}', [DaftarPenyaluranKolektifController::class, 'update'])->name('penyaluran-kolektif.update');
    Route::delete('/d/k3p/{daftarPenyaluranKolektif}', [DaftarPenyaluranKolektifController::class, 'destroy'])->name('penyaluran-kolektif.destroy');
    Route::get('/d/k3p/{daftarPenyaluranKolektif}/preview', [DaftarPenyaluranKolektifController::class, 'preview'])->name('penyaluran-kolektif.preview');
    Route::get('/d/k3p/{daftarPenyaluranKolektif}/pdf', [DaftarPenyaluranKolektifController::class, 'pdf'])->name('penyaluran-kolektif.pdf');

    // Berita Acara Kegiatan Umum + Lampiran Foto Dokumentasi
    Route::get('/d/b8k', [BeritaAcaraKegiatanController::class, 'index'])->name('berita-acara-kegiatan.index');
    Route::get('/d/b8k/data', [BeritaAcaraKegiatanController::class, 'data'])->name('berita-acara-kegiatan.data');
    Route::get('/d/b8k/v4n7m2q9', [BeritaAcaraKegiatanController::class, 'create'])->name('berita-acara-kegiatan.create');
    Route::post('/d/b8k', [BeritaAcaraKegiatanController::class, 'store'])->name('berita-acara-kegiatan.store');
    Route::get('/d/b8k/{beritaAcaraKegiatan}', [BeritaAcaraKegiatanController::class, 'show'])->name('berita-acara-kegiatan.show');
    Route::get('/d/b8k/{beritaAcaraKegiatan}/edit', [BeritaAcaraKegiatanController::class, 'edit'])->name('berita-acara-kegiatan.edit');
    Route::put('/d/b8k/{beritaAcaraKegiatan}', [BeritaAcaraKegiatanController::class, 'update'])->name('berita-acara-kegiatan.update');
    Route::delete('/d/b8k/{beritaAcaraKegiatan}', [BeritaAcaraKegiatanController::class, 'destroy'])->name('berita-acara-kegiatan.destroy');
    Route::get('/d/b8k/{beritaAcaraKegiatan}/preview', [BeritaAcaraKegiatanController::class, 'preview'])->name('berita-acara-kegiatan.preview');
    Route::get('/d/b8k/{beritaAcaraKegiatan}/pdf', [BeritaAcaraKegiatanController::class, 'pdf'])->name('berita-acara-kegiatan.pdf');

    // Pengajuan Pengeluaran Dana Amil (Bendahara)
    Route::get('/d/a6m', [PengajuanDanaAmilController::class, 'index'])->name('dana-amil.index');
    Route::get('/d/a6m/data', [PengajuanDanaAmilController::class, 'data'])->name('dana-amil.data');
    Route::get('/d/a6m/laporan', [PengajuanDanaAmilController::class, 'laporan'])->name('dana-amil.laporan');
    Route::get('/d/a6m/laporan/preview', [PengajuanDanaAmilController::class, 'previewLaporan'])->name('dana-amil.laporan.preview');
    Route::get('/d/a6m/laporan/pdf', [PengajuanDanaAmilController::class, 'pdfLaporan'])->name('dana-amil.laporan.pdf');
    Route::get('/d/a6m/q4n8x2v5', [PengajuanDanaAmilController::class, 'create'])->name('dana-amil.create');
    Route::post('/d/a6m/kategori', [PengajuanDanaAmilController::class, 'storeKategori'])->name('dana-amil.kategori.store');
    Route::post('/d/a6m', [PengajuanDanaAmilController::class, 'store'])->name('dana-amil.store');
    Route::get('/d/a6m/{pengajuanDanaAmil}', [PengajuanDanaAmilController::class, 'show'])->name('dana-amil.show');
    Route::get('/d/a6m/{pengajuanDanaAmil}/edit', [PengajuanDanaAmilController::class, 'edit'])->name('dana-amil.edit');
    Route::put('/d/a6m/{pengajuanDanaAmil}', [PengajuanDanaAmilController::class, 'update'])->name('dana-amil.update');
    Route::patch('/d/a6m/{pengajuanDanaAmil}/status', [PengajuanDanaAmilController::class, 'updateStatus'])->name('dana-amil.status');
    Route::delete('/d/a6m/{pengajuanDanaAmil}', [PengajuanDanaAmilController::class, 'destroy'])->name('dana-amil.destroy');
    Route::get('/d/a6m/{pengajuanDanaAmil}/preview', [PengajuanDanaAmilController::class, 'preview'])->name('dana-amil.preview');
    Route::get('/d/a6m/{pengajuanDanaAmil}/pdf', [PengajuanDanaAmilController::class, 'pdf'])->name('dana-amil.pdf');

    // SPPD (Surat Tugas & SPPD — Dana Amil & Dana APBD)
    Route::get('/d/t2s', [SppdController::class, 'index'])->name('sppd.index');
    Route::get('/d/t2s/data', [SppdController::class, 'data'])->name('sppd.data');
    Route::get('/d/t2s/v9p3m4x8', [SppdController::class, 'create'])->name('sppd.create');
    Route::post('/d/t2s', [SppdController::class, 'store'])->name('sppd.store');
    Route::get('/d/t2s/{sppd}', [SppdController::class, 'show'])->name('sppd.show');
    Route::get('/d/t2s/{sppd}/edit', [SppdController::class, 'edit'])->name('sppd.edit');
    Route::put('/d/t2s/{sppd}', [SppdController::class, 'update'])->name('sppd.update');
    Route::patch('/d/t2s/{sppd}/status', [SppdController::class, 'updateStatus'])->name('sppd.status');
    Route::delete('/d/t2s/{sppd}', [SppdController::class, 'destroy'])->name('sppd.destroy');
    Route::get('/d/t2s/{sppd}/preview', [SppdController::class, 'preview'])->name('sppd.preview');
    Route::get('/d/t2s/{sppd}/pdf', [SppdController::class, 'pdf'])->name('sppd.pdf');

    // Presensi Staf (Rekap, QR Kantor, Pengaturan GPS & PDF)
    Route::get('/d/p7r', [PresensiController::class, 'index'])->name('presensi.index');
    Route::get('/d/p7r/data', [PresensiController::class, 'data'])->name('presensi.data');
    Route::get('/d/p7r/qr-poster', [PresensiController::class, 'qrPoster'])->name('presensi.qr-poster');
    Route::get('/d/p7r/id-card/{pegawai?}', [PresensiController::class, 'idCard'])->name('presensi.id-card');
    Route::post('/d/p7r/pegawai/{pegawai}/regenerate-token', [PresensiController::class, 'regeneratePegawaiToken'])->name('presensi.pegawai.regenerate-token');
    Route::put('/d/p7r/settings', [PresensiController::class, 'updateSettings'])->name('presensi.settings.update');
    Route::post('/d/p7r/regenerate-token', [PresensiController::class, 'regenerateToken'])->name('presensi.regenerate-token');
    Route::post('/d/p7r/manual', [PresensiController::class, 'storeManual'])->name('presensi.manual.store');
    Route::get('/d/p7r/pdf', [PresensiController::class, 'pdfRekap'])->name('presensi.pdf');
    Route::delete('/d/p7r/{presensi}', [PresensiController::class, 'destroy'])->name('presensi.destroy');

    // Log Aktivitas / Audit Log
    Route::get('/d/a7l', [ActivityLogController::class, 'index'])->name('audit-log.index');
    Route::get('/d/a7l/data', [ActivityLogController::class, 'data'])->name('audit-log.data');
    Route::delete('/d/a7l/prune', [ActivityLogController::class, 'prune'])->name('audit-log.prune');

    // Master Data Dinamis (CRUD)
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
        Route::post('/program', [ProgramController::class, 'storeProgram'])->name('program.store');
        Route::delete('/program/{program}', [ProgramController::class, 'destroyProgram'])->name('program.destroy');
        Route::post('/jenis-permohonan', [ProgramController::class, 'storeJenis'])->name('jenis.store');
        Route::put('/jenis-permohonan/{jenis}', [ProgramController::class, 'updateJenis'])->name('jenis.update');
        Route::patch('/jenis-permohonan/{jenis}/toggle', [ProgramController::class, 'toggleJenis'])->name('jenis.toggle');
        Route::delete('/jenis-permohonan/{jenis}', [ProgramController::class, 'destroyJenis'])->name('jenis.destroy');
        Route::post('/referensi-dokumen', [ProgramController::class, 'storeDokumen'])->name('dokumen.store');
        Route::put('/referensi-dokumen/{dokumen}', [ProgramController::class, 'updateDokumen'])->name('dokumen.update');
        Route::delete('/referensi-dokumen/{dokumen}', [ProgramController::class, 'destroyDokumen'])->name('dokumen.destroy');

        Route::get('/status-berkas', [StatusBerkasController::class, 'index'])->name('status.index');
        Route::post('/status-berkas', [StatusBerkasController::class, 'store'])->name('status.store');
        Route::delete('/status-berkas/{statusBerkas}', [StatusBerkasController::class, 'destroy'])->name('status.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/roles', [UserController::class, 'storeRole'])->name('users.roles.store');
        Route::delete('/roles/{role}', [UserController::class, 'destroyRole'])->name('users.roles.destroy');
        Route::put('/roles-permissions', [UserController::class, 'updatePermissions'])->name('users.permissions.update');

        Route::get('/pengaturan-dokumen', [PengaturanDokumenController::class, 'index'])->name('pengaturan-dokumen.index');
        Route::put('/pengaturan-dokumen', [PengaturanDokumenController::class, 'update'])->name('pengaturan-dokumen.update');

        Route::get('/sppd-referensi', [MasterSppdReferensiController::class, 'index'])->name('sppd.index');
        Route::post('/sppd-referensi/pegawai', [MasterSppdReferensiController::class, 'storePegawai'])->name('sppd.pegawai.store');
        Route::patch('/sppd-referensi/pegawai/{pegawai}/toggle', [MasterSppdReferensiController::class, 'togglePegawai'])->name('sppd.pegawai.toggle');
        Route::delete('/sppd-referensi/pegawai/{pegawai}', [MasterSppdReferensiController::class, 'destroyPegawai'])->name('sppd.pegawai.destroy');
        Route::post('/sppd-referensi/tujuan', [MasterSppdReferensiController::class, 'storeTujuan'])->name('sppd.tujuan.store');
        Route::patch('/sppd-referensi/tujuan/{tujuan}/toggle', [MasterSppdReferensiController::class, 'toggleTujuan'])->name('sppd.tujuan.toggle');
        Route::delete('/sppd-referensi/tujuan/{tujuan}', [MasterSppdReferensiController::class, 'destroyTujuan'])->name('sppd.tujuan.destroy');

        Route::get('/pengaturan-sistem', [PengaturanSistemController::class, 'index'])->name('sistem.index');
        Route::put('/pengaturan-sistem', [PengaturanSistemController::class, 'update'])->name('sistem.update');
        Route::post('/pengaturan-sistem/regenerate-key', [PengaturanSistemController::class, 'regenerateKey'])->name('sistem.regenerate-key');
        Route::post('/pengaturan-sistem/test-notif', [PengaturanSistemController::class, 'testNotif'])->name('sistem.test-notif');
    });

    // Profil Pengguna (Semua User Login)
    Route::get('/d/u2p', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/d/u2p', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/d/u2p/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    // Notifikasi Web (Lonceng Header)
    Route::get('/notifikasi/unread', [NotifikasiApiController::class, 'unreadWeb'])->name('notifikasi.unread');
    Route::post('/notifikasi/mark-read', [NotifikasiApiController::class, 'markAllReadWeb'])->name('notifikasi.mark-read');
});
