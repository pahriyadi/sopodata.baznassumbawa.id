<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PresensiSetting extends Model
{
    protected $fillable = [
        'nama_kantor',
        'latitude',
        'longitude',
        'radius_meter',
        'jam_masuk_mulai',
        'jam_masuk',
        'jam_masuk_terlambat',
        'jam_pulang',
        'jam_pulang_akhir',
        'qr_secret_token',
        'allow_qr_scan',
        'allow_gps_self',
        'allow_kiosk_mode',
        'require_auth',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
            'allow_qr_scan' => 'boolean',
            'allow_gps_self' => 'boolean',
            'allow_kiosk_mode' => 'boolean',
            'require_auth' => 'boolean',
        ];
    }

    /**
     * Hitung jarak (meter) antara dua titik koordinat GPS dengan rumus Haversine.
     */
    public static function haversineDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    /**
     * Tentukan sesi presensi aktif ('masuk', 'pulang', atau null jika ditutup).
     */
    public function getActiveWindow(?Carbon $now = null): ?string
    {
        $time = ($now ?? now('Asia/Makassar'))->format('H:i');
        $masukMulai = $this->jam_masuk_mulai ?: '07:30';
        $masukAkhir = $this->jam_masuk_terlambat ?: ($this->jam_masuk ?: '08:00');
        $pulangMulai = $this->jam_pulang ?: '16:00';
        $pulangAkhir = $this->jam_pulang_akhir ?: '18:00';

        if ($time >= $masukMulai && $time <= $masukAkhir) {
            return 'masuk';
        }

        if ($time >= $pulangMulai && $time <= $pulangAkhir) {
            return 'pulang';
        }

        return null;
    }

    /**
     * Tentukan status kehadiran masuk ('Tepat Waktu' atau 'Terlambat').
     */
    public function resolveMasukStatus(?Carbon $now = null): string
    {
        $time = ($now ?? now('Asia/Makassar'))->format('H:i');
        $batasTepat = $this->jam_masuk ?: '08:00';

        return $time <= $batasTepat ? 'Tepat Waktu' : 'Terlambat';
    }
}
