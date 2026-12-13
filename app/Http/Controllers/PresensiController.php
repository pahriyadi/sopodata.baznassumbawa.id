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
use Illuminate\Support\Str;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function scan(Request $request): View
    {
        $setting = PresensiSetting::firstOrFail();
        $pegawais = ReferensiPegawai::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'qr_token']);
        $tokenParam = trim((string) $request->query('token', ''));
        $tokenValid = $tokenParam !== '' && hash_equals($setting->qr_secret_token, $tokenParam);

        $pegawaiToken = trim((string) $request->query('pegawai_token', ''));
        $matchedPegawai = $pegawaiToken !== ''
            ? $pegawais->first(fn ($p) => $p->qr_token && hash_equals($p->qr_token, $pegawaiToken))
            : null;

        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);
        $today = $nowWita->toDateString();
        $todayRecords = Presensi::whereDate('tanggal', $today)
            ->orderByDesc('waktu_presensi')
            ->limit(15)
            ->get(['nama_pegawai', 'jenis', 'status_kehadiran', 'waktu_presensi', 'jarak_meter']);

        return view('presensi.scan', compact('setting', 'pegawais', 'tokenParam', 'tokenValid', 'pegawaiToken', 'matchedPegawai', 'activeWindow', 'nowWita', 'todayRecords'));
    }

    public function storeScan(Request $request): JsonResponse
    {
        $setting = PresensiSetting::firstOrFail();
        $nowWita = now('Asia/Makassar');
        $activeWindow = $setting->getActiveWindow($nowWita);

        if ($activeWindow === null) {
            return response()->json([
                'ok' => false,
                'message' => "Presensi saat ini NON-AKTIF (ditutup). Jadwal Masuk: {$setting->jam_masuk_mulai}–{$setting->jam_masuk} WITA | Jadwal Pulang: {$setting->jam_pulang}–{$setting->jam_pulang_akhir} WITA.",
            ], 422);
        }

        $validated = $request->validate([
            'referensi_pegawai_id' => ['required', 'exists:referensi_pegawais,id'],
            'jenis' => ['required', 'in:masuk,pulang'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'akurasi_meter' => ['nullable', 'integer', 'min:0'],
            'qr_token' => ['nullable', 'string', 'max:64'],
            'pegawai_qr_token' => ['nullable', 'string', 'max:64'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['jenis'] !== $activeWindow) {
            return response()->json([
                'ok' => false,
                'message' => 'Saat ini hanya dibuka untuk Presensi '.strtoupper($activeWindow).'.',
            ], 422);
        }

        $pegawai = ReferensiPegawai::findOrFail($validated['referensi_pegawai_id']);
        $officeTokenOk = ! empty($validated['qr_token']) && hash_equals($setting->qr_secret_token, trim($validated['qr_token']));
        $pegawaiTokenOk = ! empty($validated['pegawai_qr_token']) && ! empty($pegawai->qr_token) && hash_equals($pegawai->qr_token, trim($validated['pegawai_qr_token']));

        if (! $officeTokenOk && ! $pegawaiTokenOk) {
            return response()->json([
                'ok' => false,
                'message' => 'QR Code tidak valid atau sudah diperbarui. Silakan scan ulang QR Code kantor atau QR ID Card Anda.',
            ], 422);
        }

        $usedToken = $pegawaiTokenOk ? trim($validated['pegawai_qr_token']) : trim($validated['qr_token']);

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
                'message' => "Lokasi Anda berada {$jarak} meter dari {$setting->nama_kantor} (batas maksimal {$setting->radius_meter} meter). Silakan berada di lingkungan kantor BAZNAS Kab. Sumbawa.",
            ], 422);
        }

        $pegawai = $pegawai ?? ReferensiPegawai::findOrFail($validated['referensi_pegawai_id']);
        $nowWita = now('Asia/Makassar');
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

        $statusKehadiran = $validated['jenis'] === 'masuk' ? 'Tepat Waktu' : 'Pulang';

        $presensi = Presensi::create([
            'referensi_pegawai_id' => $pegawai->id,
            'user_id' => auth()->id(),
            'nama_pegawai' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan,
            'tanggal' => $tanggal,
            'jenis' => $validated['jenis'],
            'waktu_presensi' => $nowWita,
            'status_kehadiran' => $statusKehadiran,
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
                'jenis' => strtoupper($presensi->jenis),
                'status' => $presensi->status_kehadiran,
                'waktu' => $nowWita->format('H:i:s') . ' WITA',
                'jarak_meter' => $jarak,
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

        $masukIds = Presensi::whereDate('tanggal', $today)->where('jenis', 'masuk')->pluck('referensi_pegawai_id')->unique();
        $hadirHariIni = $masukIds->count();
        $pulangHariIni = Presensi::whereDate('tanggal', $today)->where('jenis', 'pulang')->count();
        $totalPegawai = $pegawais->count();

        $pastJamMasuk = $nowWita->format('H:i') > ($setting->jam_masuk ?: '08:00');
        $tidakHadirList = $pastJamMasuk
            ? $pegawais->whereNotIn('id', $masukIds)->values()
            : collect();
        $tidakHadirHariIni = $tidakHadirList->count();

        $qrScanUrl = route('presensi.scan', ['token' => $setting->qr_secret_token]);
        $simBaznasUrl = route('presensi.scan');

        return view('presensi.index', compact(
            'setting',
            'pegawais',
            'activeWindow',
            'hadirHariIni',
            'tidakHadirHariIni',
            'tidakHadirList',
            'pastJamMasuk',
            'pulangHariIni',
            'totalPegawai',
            'qrScanUrl',
            'simBaznasUrl'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $awal = $request->query('tanggal_awal');
        $akhir = $request->query('tanggal_akhir');
        $pegawaiId = $request->query('referensi_pegawai_id');
        $jenis = $request->query('jenis');

        $query = Presensi::query()
            ->when($awal && $akhir, fn ($q) => $q->whereBetween('tanggal', [$awal, $akhir]))
            ->when($pegawaiId, fn ($q) => $q->where('referensi_pegawai_id', $pegawaiId))
            ->when(in_array($jenis, ['masuk', 'pulang'], true), fn ($q) => $q->where('jenis', $jenis));

        return DataTableHelper::make(
            $request,
            $query,
            ['nama_pegawai', 'jabatan', 'status_kehadiran', 'jenis'],
            ['waktu_presensi', 'nama_pegawai', 'jenis', 'status_kehadiran', 'jarak_meter', null],
            function (Presensi $p) {
                return [
                    'tanggal' => $p->tanggal->format('d/m/Y'),
                    'waktu' => $p->waktu_presensi->timezone('Asia/Makassar')->format('H:i:s').' WITA',
                    'nama_pegawai' => $p->nama_pegawai,
                    'jabatan' => $p->jabatan ?: '-',
                    'jenis' => strtoupper($p->jenis),
                    'status' => $p->status_kehadiran,
                    'jarak' => $p->jarak_meter.' m',
                    'koordinat' => number_format($p->latitude, 5).', '.number_format($p->longitude, 5),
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
            'jam_pulang' => ['required', 'date_format:H:i'],
            'jam_pulang_akhir' => ['required', 'date_format:H:i', 'after_or_equal:jam_pulang'],
        ]);

        $setting->update($validated);

        return back()->with('success', 'Pengaturan titik lokasi GPS & jam presensi kantor berhasil diperbarui.');
    }

    public function regenerateToken(): RedirectResponse
    {
        $setting = PresensiSetting::firstOrFail();
        $setting->update(['qr_secret_token' => Str::random(32)]);

        return back()->with('success', 'Token QR Code presensi kantor berhasil diperbarui. Silakan cetak/tampilkan QR terbaru.');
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

        $records = Presensi::query()
            ->whereBetween('tanggal', [$awal, $akhir])
            ->when($pegawaiId, fn ($q) => $q->where('referensi_pegawai_id', $pegawaiId))
            ->orderBy('tanggal')
            ->orderBy('waktu_presensi')
            ->get();

        $pengaturan = PengaturanDokumen::first();
        $setting = PresensiSetting::first();

        $pdf = Pdf::loadView('pdf.laporan-presensi', compact('records', 'awal', 'akhir', 'pengaturan', 'setting'))
            ->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }
}
