<?php

namespace App\Http\Controllers;

use App\Models\PengaturanDokumen;
use App\Models\Presensi;
use App\Models\PresensiSetting;
use App\Models\ReferensiPegawai;
use App\Support\DataTableHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function scan(Request $request): View
    {
        $setting = PresensiSetting::firstOrFail();
        $requireAuth = (bool) ($setting->require_auth ?? true);
        $needsLogin = $requireAuth && ! auth()->check();

        if ($needsLogin) {
            session(['url.intended' => $request->fullUrl()]);
        }

        $pegawais = $requireAuth
            ? collect()
            : ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'qr_token']);

        $tokenParam = trim((string) $request->query('token', ''));
        $tokenValid = $tokenParam !== '' && hash_equals($setting->qr_secret_token, $tokenParam);

        $pegawaiToken = trim((string) $request->query('pegawai_token', ''));
        $matchedPegawai = null;

        if (auth()->check()) {
            $matchedPegawai = ReferensiPegawai::resolveForUser(auth()->user());
            $pegawais = collect([$matchedPegawai]);
        } elseif ($pegawaiToken !== '') {
            $matchedPegawai = $pegawais->first(fn ($p) => $p->qr_token && hash_equals($p->qr_token, $pegawaiToken));
        }

        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);
        $today = $nowWita->toDateString();
        $todayRecords = Presensi::whereDate('tanggal', $today)
            ->orderByDesc('waktu_presensi')
            ->limit(20)
            ->get(['nama_pegawai', 'jabatan', 'jenis', 'status_kehadiran', 'metode', 'waktu_presensi', 'jarak_meter']);

        return view('presensi.scan', compact(
            'setting',
            'requireAuth',
            'needsLogin',
            'pegawais',
            'tokenParam',
            'tokenValid',
            'pegawaiToken',
            'matchedPegawai',
            'activeWindow',
            'nowWita',
            'todayRecords'
        ));
    }

    public function storeScan(Request $request): JsonResponse
    {
        $setting = PresensiSetting::firstOrFail();
        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);

        if ($activeWindow === null) {
            $batasMasuk = $setting->jam_masuk_terlambat ?: $setting->jam_masuk;
            return response()->json([
                'ok' => false,
                'message' => "Presensi saat ini NON-AKTIF (ditutup). Jadwal Masuk: {$setting->jam_masuk_mulai}–{$batasMasuk} WITA | Jadwal Pulang: {$setting->jam_pulang}–{$setting->jam_pulang_akhir} WITA.",
            ], 422);
        }

        $requireAuth = (bool) ($setting->require_auth ?? true);
        if ($requireAuth && ! auth()->check()) {
            return response()->json([
                'ok' => false,
                'message' => 'Silakan masuk menggunakan akun SopoData / Google pribadi Anda terlebih dahulu.',
            ], 401);
        }

        $validated = $request->validate([
            'referensi_pegawai_id' => [$requireAuth ? 'nullable' : 'required', 'exists:referensi_pegawais,id'],
            'jenis' => ['required', 'in:masuk,pulang'],
            'metode' => ['nullable', 'in:qr,gps_langsung'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'akurasi_meter' => ['nullable', 'integer', 'min:0'],
            'qr_token' => ['nullable', 'string', 'max:64'],
            'pegawai_qr_token' => ['nullable', 'string', 'max:64'],
            'foto_selfie' => ['required', 'string'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'foto_selfie.required' => 'Foto selfie kamera depan wajib diambil sebelum mengirim presensi.',
        ]);

        if ($validated['jenis'] !== $activeWindow) {
            return response()->json([
                'ok' => false,
                'message' => 'Saat ini hanya dibuka untuk Presensi '.strtoupper($activeWindow).'.',
            ], 422);
        }

        $requestedMethod = $validated['metode'] ?? 'qr';
        $pegawai = $requireAuth
            ? ReferensiPegawai::resolveForUser(auth()->user())
            : ReferensiPegawai::findOrFail($validated['referensi_pegawai_id']);

        $usedToken = null;
        $officeTokenOk = ! empty($validated['qr_token']) && hash_equals($setting->qr_secret_token, trim($validated['qr_token']));
        $pegawaiTokenOk = ! empty($validated['pegawai_qr_token']) && ! empty($pegawai->qr_token) && hash_equals($pegawai->qr_token, trim($validated['pegawai_qr_token']));

        if ($officeTokenOk || $pegawaiTokenOk) {
            if (! $setting->allow_qr_scan && ! $setting->allow_gps_self) {
                return response()->json(['ok' => false, 'message' => 'Presensi mandiri sedang dinonaktifkan.'], 422);
            }
            $usedToken = $pegawaiTokenOk ? trim($validated['pegawai_qr_token']) : trim($validated['qr_token']);
            $recordedMethod = $pegawaiTokenOk ? 'qr_idcard' : 'qr_kantor_selfie';
        } elseif ($setting->allow_gps_self) {
            $recordedMethod = 'gps_selfie';
        } else {
            return response()->json([
                'ok' => false,
                'message' => 'Silakan scan QR Code Resmi Presensi Kantor dengan kamera HP Anda terlebih dahulu.',
            ], 422);
        }

        $jarak = PresensiSetting::haversineDistanceMeters(
            (float) $setting->latitude,
            (float) $setting->longitude,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        if ($jarak > $setting->radius_meter) {
            return response()->json([
                'ok' => false,
                'jarak_meter' => $jarak,
                'message' => "Lokasi Anda berada {$jarak} meter dari {$setting->nama_kantor} (batas maksimal {$setting->radius_meter} meter). Silakan berada di lingkungan kantor.",
            ], 422);
        }

        $tanggal = $nowWita->toDateString();
        $already = Presensi::where('referensi_pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggal)
            ->where('jenis', $validated['jenis'])
            ->first();

        if ($already) {
            $labelJenis = $validated['jenis'] === 'masuk' ? 'Presensi Masuk' : 'Presensi Pulang';

            return response()->json([
                'ok' => false,
                'message' => "{$pegawai->nama} sudah melakukan {$labelJenis} hari ini pada pukul {$already->waktu_presensi->timezone('Asia/Makassar')->format('H:i')} WITA.",
            ], 422);
        }

        $fotoPath = $this->storeSelfieBase64($validated['foto_selfie'], $pegawai->id, $nowWita);
        if (! $fotoPath) {
            return response()->json([
                'ok' => false,
                'message' => 'Format foto selfie tidak valid. Silakan ambil ulang foto dengan kamera depan.',
            ], 422);
        }

        $statusKehadiran = $validated['jenis'] === 'masuk'
            ? $setting->resolveMasukStatus($nowWita)
            : 'Pulang';

        $presensi = Presensi::create([
            'referensi_pegawai_id' => $pegawai->id,
            'user_id' => auth()->id(),
            'nama_pegawai' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan,
            'tanggal' => $tanggal,
            'jenis' => $validated['jenis'],
            'waktu_presensi' => $nowWita,
            'status_kehadiran' => $statusKehadiran,
            'metode' => $recordedMethod,
            'foto_path' => $fotoPath,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'jarak_meter' => $jarak,
            'akurasi_meter' => $validated['akurasi_meter'] ?? null,
            'qr_token_used' => $usedToken,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250),
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Presensi {$validated['jenis']} berhasil dicatat untuk {$pegawai->nama} ({$statusKehadiran}, jarak {$jarak} m).",
            'data' => [
                'nama' => $presensi->nama_pegawai,
                'jabatan' => $presensi->jabatan ?: '-',
                'jenis' => strtoupper($presensi->jenis),
                'status' => $presensi->status_kehadiran,
                'metode' => self::metodeLabel($presensi->metode),
                'waktu' => $nowWita->format('H:i:s').' WITA',
                'jarak_meter' => $jarak,
            ],
        ]);
    }

    public function kiosk(Request $request): View
    {
        $setting = PresensiSetting::firstOrFail();
        $tokenParam = trim((string) $request->query('token', ''));
        $isAuthorized = auth()->check() || ($tokenParam !== '' && hash_equals($setting->qr_secret_token, $tokenParam));

        abort_unless($isAuthorized, 403, 'Akses Mode Kiosk memerlukan token kantor atau login petugas.');
        abort_unless($setting->allow_kiosk_mode, 403, 'Mode Kiosk sedang dinonaktifkan di Pengaturan Presensi.');

        $pegawais = ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'qr_token']);
        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);
        $todayRecords = Presensi::whereDate('tanggal', $nowWita->toDateString())
            ->orderByDesc('waktu_presensi')
            ->limit(15)
            ->get(['nama_pegawai', 'jabatan', 'jenis', 'status_kehadiran', 'metode', 'waktu_presensi']);

        return view('presensi.kiosk', compact('setting', 'pegawais', 'tokenParam', 'activeWindow', 'nowWita', 'todayRecords'));
    }

    public function storeKiosk(Request $request): JsonResponse
    {
        $setting = PresensiSetting::firstOrFail();
        if (! $setting->allow_kiosk_mode) {
            return response()->json(['ok' => false, 'message' => 'Mode Kiosk sedang dinonaktifkan.'], 422);
        }

        $tokenParam = trim((string) $request->input('kiosk_token', ''));
        $isAuthorized = auth()->check() || ($tokenParam !== '' && hash_equals($setting->qr_secret_token, $tokenParam));
        if (! $isAuthorized) {
            return response()->json(['ok' => false, 'message' => 'Sesi Kiosk tidak sah.'], 403);
        }

        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);
        if ($activeWindow === null) {
            $batasMasuk = $setting->jam_masuk_terlambat ?: $setting->jam_masuk;
            return response()->json([
                'ok' => false,
                'message' => "Presensi saat ini DITUTUP. Masuk: {$setting->jam_masuk_mulai}–{$batasMasuk} WITA | Pulang: {$setting->jam_pulang}–{$setting->jam_pulang_akhir} WITA.",
            ], 422);
        }

        $rawCode = trim((string) $request->input('qr_code', ''));
        if ($rawCode === '') {
            return response()->json(['ok' => false, 'message' => 'QR Code ID Card tidak terbaca.'], 422);
        }

        $pegawaiToken = $rawCode;
        if (str_contains($rawCode, 'pegawai_token=')) {
            $parsed = parse_url($rawCode, PHP_URL_QUERY);
            if ($parsed) {
                parse_str($parsed, $qs);
                $pegawaiToken = trim((string) ($qs['pegawai_token'] ?? $rawCode));
            }
        }

        $pegawai = ReferensiPegawai::where('is_active', true)->where('qr_token', $pegawaiToken)->first();
        if (! $pegawai) {
            return response()->json(['ok' => false, 'message' => 'QR ID Card tidak dikenali atau staf tidak aktif.'], 422);
        }

        $tanggal = $nowWita->toDateString();
        $already = Presensi::where('referensi_pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggal)
            ->where('jenis', $activeWindow)
            ->first();

        if ($already) {
            $labelJenis = $activeWindow === 'masuk' ? 'Masuk' : 'Pulang';
            return response()->json([
                'ok' => false,
                'message' => "{$pegawai->nama} sudah presensi {$labelJenis} pukul {$already->waktu_presensi->timezone('Asia/Makassar')->format('H:i')} WITA.",
            ], 422);
        }

        $statusKehadiran = $activeWindow === 'masuk'
            ? $setting->resolveMasukStatus($nowWita)
            : 'Pulang';

        $presensi = Presensi::create([
            'referensi_pegawai_id' => $pegawai->id,
            'user_id' => auth()->id(),
            'nama_pegawai' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan,
            'tanggal' => $tanggal,
            'jenis' => $activeWindow,
            'waktu_presensi' => $nowWita,
            'status_kehadiran' => $statusKehadiran,
            'metode' => 'kiosk',
            'latitude' => (float) $setting->latitude,
            'longitude' => (float) $setting->longitude,
            'jarak_meter' => 0,
            'akurasi_meter' => 0,
            'qr_token_used' => $pegawaiToken,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250),
            'catatan' => 'Scan Kiosk Meja Depan',
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Presensi {$activeWindow} berhasil: {$pegawai->nama} ({$statusKehadiran}).",
            'data' => [
                'nama' => $presensi->nama_pegawai,
                'jabatan' => $presensi->jabatan ?: '-',
                'jenis' => strtoupper($presensi->jenis),
                'status' => $presensi->status_kehadiran,
                'metode' => 'Kiosk Meja Depan',
                'waktu' => $nowWita->format('H:i:s').' WITA',
            ],
        ]);
    }

    public function index(Request $request): View
    {
        $setting = PresensiSetting::firstOrFail();
        $pegawais = ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'qr_token']);
        $nowWita = now('Asia/Makassar');
        $today = $nowWita->toDateString();
        $activeWindow = $setting->getActiveWindow($nowWita);

        $todayMasuk = Presensi::whereDate('tanggal', $today)->where('jenis', 'masuk')->get(['referensi_pegawai_id', 'status_kehadiran']);
        $hadirIds = $todayMasuk->whereIn('status_kehadiran', ['Tepat Waktu', 'Terlambat'])->pluck('referensi_pegawai_id')->unique();
        $izinSakitDlIds = $todayMasuk->whereIn('status_kehadiran', ['Izin', 'Sakit', 'Dinas Luar'])->pluck('referensi_pegawai_id')->unique();
        $recordedIds = $todayMasuk->pluck('referensi_pegawai_id')->unique();

        $hadirHariIni = $hadirIds->count();
        $izinHariIni = $izinSakitDlIds->count();
        $pulangHariIni = Presensi::whereDate('tanggal', $today)->where('jenis', 'pulang')->count();
        $totalPegawai = $pegawais->count();

        $batasAkhirMasuk = $setting->jam_masuk_terlambat ?: ($setting->jam_masuk ?: '08:00');
        $pastJamMasuk = $nowWita->format('H:i') > $batasAkhirMasuk;
        $tidakHadirList = $pastJamMasuk
            ? $pegawais->whereNotIn('id', $recordedIds)->values()
            : collect();
        $tidakHadirHariIni = $tidakHadirList->count();

        $qrScanUrl = route('presensi.scan', ['token' => $setting->qr_secret_token]);
        $kioskUrl = route('presensi.kiosk', ['token' => $setting->qr_secret_token]);
        $simBaznasUrl = route('presensi.scan');

        return view('presensi.index', compact(
            'setting',
            'pegawais',
            'activeWindow',
            'hadirHariIni',
            'izinHariIni',
            'tidakHadirHariIni',
            'tidakHadirList',
            'pastJamMasuk',
            'pulangHariIni',
            'totalPegawai',
            'qrScanUrl',
            'kioskUrl',
            'simBaznasUrl'
        ));
    }

    public function storeManual(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'referensi_pegawai_id' => ['required', 'exists:referensi_pegawais,id'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:masuk,pulang'],
            'status_kehadiran' => ['required', 'in:Tepat Waktu,Terlambat,Izin,Sakit,Dinas Luar,Pulang'],
            'waktu_jam' => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $pegawai = ReferensiPegawai::findOrFail($validated['referensi_pegawai_id']);
        $setting = PresensiSetting::firstOrFail();

        $exists = Presensi::where('referensi_pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->where('jenis', $validated['jenis'])
            ->first();

        if ($exists) {
            $msg = "{$pegawai->nama} sudah memiliki catatan presensi {$validated['jenis']} pada tanggal tersebut ({$exists->status_kehadiran}).";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['manual' => $msg]);
        }

        $waktu = Carbon::parse($validated['tanggal'].' '.$validated['waktu_jam'].':00', 'Asia/Makassar');

        Presensi::create([
            'referensi_pegawai_id' => $pegawai->id,
            'user_id' => auth()->id(),
            'nama_pegawai' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan,
            'tanggal' => $validated['tanggal'],
            'jenis' => $validated['jenis'],
            'waktu_presensi' => $waktu,
            'status_kehadiran' => $validated['status_kehadiran'],
            'metode' => 'manual_admin',
            'latitude' => (float) $setting->latitude,
            'longitude' => (float) $setting->longitude,
            'jarak_meter' => 0,
            'akurasi_meter' => 0,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250),
            'catatan' => $validated['catatan'] ?: 'Dicatat oleh Admin/Pimpinan',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Presensi {$pegawai->nama} ({$validated['status_kehadiran']}) berhasil dicatat."]);
        }

        return back()->with('success', "Presensi {$pegawai->nama} ({$validated['status_kehadiran']}) berhasil dicatat.");
    }

    public function data(Request $request): JsonResponse
    {
        $awal = $request->query('tanggal_awal');
        $akhir = $request->query('tanggal_akhir');
        $pegawaiId = $request->query('referensi_pegawai_id');
        $jenis = $request->query('jenis');
        $metode = $request->query('metode');
        $kategori = $request->query('kategori_jabatan');

        $query = Presensi::query()
            ->when($awal && $akhir, fn ($q) => $q->whereBetween('tanggal', [$awal, $akhir]))
            ->when($pegawaiId, fn ($q) => $q->where('referensi_pegawai_id', $pegawaiId))
            ->when(in_array($jenis, ['masuk', 'pulang'], true), fn ($q) => $q->where('jenis', $jenis))
            ->when($metode, fn ($q) => $q->where('metode', $metode));

        if ($kategori && in_array($kategori, ['pimpinan', 'sekjend', 'kabid', 'staf'], true)) {
            $matchingIds = Presensi::query()
                ->when($awal && $akhir, fn ($q) => $q->whereBetween('tanggal', [$awal, $akhir]))
                ->get(['id', 'jabatan'])
                ->filter(fn ($p) => self::resolveJabatanCategory((string) $p->jabatan) === $kategori)
                ->pluck('id');
            $query->whereIn('id', $matchingIds);
        }

        return DataTableHelper::make(
            $request,
            $query,
            ['nama_pegawai', 'jabatan', 'status_kehadiran', 'jenis', 'metode'],
            ['waktu_presensi', 'nama_pegawai', 'jenis', 'status_kehadiran', 'metode', null],
            function (Presensi $p) {
                return [
                    'tanggal' => $p->tanggal->format('d/m/Y'),
                    'waktu' => $p->waktu_presensi->timezone('Asia/Makassar')->format('H:i:s').' WITA',
                    'nama_pegawai' => $p->nama_pegawai,
                    'jabatan' => $p->jabatan ?: '-',
                    'jenis' => strtoupper($p->jenis),
                    'status' => $p->status_kehadiran,
                    'metode' => self::metodeLabel($p->metode ?? 'qr_idcard'),
                    'foto_url' => $p->foto_path ? asset('storage/'.$p->foto_path) : null,
                    'jarak' => $p->jarak_meter.' m',
                    'catatan' => $p->catatan ?: '',
                    'destroy_url' => route('presensi.destroy', $p),
                ];
            }
        );
    }

    public function qrPoster(): View
    {
        $setting = PresensiSetting::firstOrFail();
        $qrScanUrl = route('presensi.scan', ['token' => $setting->qr_secret_token]);

        return view('presensi.qr-poster', compact('setting', 'qrScanUrl'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $setting = PresensiSetting::firstOrFail();
        $validated = $request->validate([
            'nama_kantor' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'min:15', 'max:5000'],
            'jam_masuk_mulai' => ['required', 'date_format:H:i'],
            'jam_masuk' => ['required', 'date_format:H:i', 'after_or_equal:jam_masuk_mulai'],
            'jam_masuk_terlambat' => ['nullable', 'date_format:H:i', 'after_or_equal:jam_masuk'],
            'jam_pulang' => ['required', 'date_format:H:i'],
            'jam_pulang_akhir' => ['required', 'date_format:H:i', 'after_or_equal:jam_pulang'],
        ]);

        $setting->update($validated + [
            'jam_masuk_terlambat' => $validated['jam_masuk_terlambat'] ?: null,
            'allow_qr_scan' => $request->boolean('allow_qr_scan'),
            'allow_gps_self' => $request->boolean('allow_gps_self'),
            'allow_kiosk_mode' => $request->boolean('allow_kiosk_mode'),
            'require_auth' => $request->boolean('require_auth'),
        ]);

        return back()->with('success', 'Pengaturan metode, lokasi GPS, dan jam presensi kantor berhasil diperbarui.');
    }

    public function regenerateToken(): RedirectResponse
    {
        $setting = PresensiSetting::firstOrFail();
        $setting->update(['qr_secret_token' => Str::random(32)]);

        return back()->with('success', 'Token QR Code presensi kantor berhasil diperbarui.');
    }

    public function idCard(?ReferensiPegawai $pegawai = null): View
    {
        $setting = PresensiSetting::firstOrFail();
        $pegawaiList = $pegawai
            ? collect([$pegawai])
            : ReferensiPegawai::where('is_active', true)->orderBy('nama')->get();

        foreach ($pegawaiList as $p) {
            if (empty($p->qr_token)) {
                $p->update(['qr_token' => Str::random(32)]);
            }
        }

        return view('presensi.id-card', compact('setting', 'pegawaiList'));
    }

    public function regeneratePegawaiToken(ReferensiPegawai $pegawai): RedirectResponse
    {
        $pegawai->update(['qr_token' => Str::random(32)]);

        return back()->with('success', "QR Code ID Card untuk {$pegawai->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, Presensi $presensi): RedirectResponse|JsonResponse
    {
        if ($presensi->foto_path) {
            Storage::disk('public')->delete($presensi->foto_path);
        }
        $presensi->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Data presensi berhasil dihapus.']);
        }

        return back()->with('success', 'Data presensi berhasil dihapus.');
    }

    public function pdfRekap(Request $request): Response
    {
        $awal = Carbon::parse((string) $request->query('tanggal_awal', now()->startOfMonth()->format('Y-m-d')))->toDateString();
        $akhir = Carbon::parse((string) $request->query('tanggal_akhir', now()->format('Y-m-d')))->toDateString();
        $pegawaiId = $request->query('referensi_pegawai_id');
        $kategori = $request->query('kategori_jabatan');
        $jenis = $request->query('jenis');
        $metode = $request->query('metode');

        $records = Presensi::query()
            ->whereBetween('tanggal', [$awal, $akhir])
            ->when($pegawaiId, fn ($q) => $q->where('referensi_pegawai_id', $pegawaiId))
            ->when(in_array($jenis, ['masuk', 'pulang'], true), fn ($q) => $q->where('jenis', $jenis))
            ->when($metode, fn ($q) => $q->where('metode', $metode))
            ->orderBy('tanggal')
            ->orderBy('waktu_presensi')
            ->get();

        if ($kategori && in_array($kategori, ['pimpinan', 'sekjend', 'kabid', 'staf'], true)) {
            $records = $records->filter(fn ($r) => self::resolveJabatanCategory((string) $r->jabatan) === $kategori)->values();
        }

        $selectedPegawai = $pegawaiId ? ReferensiPegawai::find($pegawaiId) : null;

        $categoryMeta = [
            'pimpinan' => 'Pimpinan BAZNAS',
            'sekjend' => 'Sekretaris Jenderal / Kepala Pelaksana',
            'kabid' => 'Kepala Bidang (Kabid)',
            'staf' => 'Staf & Pelaksana',
        ];

        $groupedRecords = collect($categoryMeta)->mapWithKeys(function ($label, $key) use ($records) {
            $items = $records->filter(fn ($r) => self::resolveJabatanCategory((string) $r->jabatan) === $key)->values();
            return [$key => ['label' => $label, 'items' => $items]];
        })->filter(fn ($group) => $group['items']->isNotEmpty());

        $pengaturan = PengaturanDokumen::first();
        $setting = PresensiSetting::first();

        $pdf = Pdf::loadView('pdf.laporan-presensi', compact(
            'records',
            'groupedRecords',
            'selectedPegawai',
            'kategori',
            'categoryMeta',
            'awal',
            'akhir',
            'pengaturan',
            'setting'
        ))->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    private function storeSelfieBase64(string $dataUrl, int $pegawaiId, Carbon $now): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', trim($dataUrl), $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) < 500 || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $path = sprintf('presensi/%s/selfie-%d-%s.%s', $now->format('Y/m'), $pegawaiId, Str::random(10), $ext);
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private static function resolveJabatanCategory(string $jabatan): string
    {
        $j = Str::lower(trim($jabatan));
        if ($j === '') {
            return 'staf';
        }
        if (str_contains($j, 'ketua') || str_contains($j, 'waka') || str_contains($j, 'pimpinan')) {
            return 'pimpinan';
        }
        if (str_contains($j, 'sekjend') || str_contains($j, 'sekretaris') || str_contains($j, 'kepala pelaksana') || str_contains($j, 'kapel')) {
            return 'sekjend';
        }
        if (str_contains($j, 'kabid') || str_contains($j, 'kepala bidang')) {
            return 'kabid';
        }

        return 'staf';
    }

    private static function metodeLabel(string $metode): string
    {
        return match ($metode) {
            'qr_idcard' => 'QR ID Card',
            'qr_kantor' => 'QR Kantor',
            'qr_kantor_selfie' => 'QR Kantor + Selfie',
            'gps_langsung' => 'GPS Langsung',
            'gps_selfie' => 'GPS + Selfie',
            'kiosk' => 'Kiosk Meja Depan',
            'manual_admin' => 'Input Admin',
            default => ucfirst(str_replace('_', ' ', $metode)),
        };
    }
}
