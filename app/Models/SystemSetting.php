<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'app_name',
        'app_subtitle',
        'app_version',
        'header_color',
        'footer_text',
        'site_logo_path',
        'site_favicon_path',
        'notifikasi_aktif',
        'webhook_url',
        'whatsapp_gateway_url',
        'whatsapp_api_token',
        'api_secret_key',
        'notif_registrasi',
        'notif_pleno',
        'notif_closing',
        'notif_dana_amil',
        'notif_sppd',
        'pleno_hari',
        'pleno_buka_darurat',
        'closing_hari',
        'closing_jam_mulai',
        'closing_buka_darurat',
        'google_login_enabled',
        'google_login_mode',
        'google_client_id',
        'seo_meta_title',
        'seo_meta_description',
        'seo_meta_keywords',
        'seo_og_image_path',
        'seo_robots_index',
    ];

    protected function casts(): array
    {
        return [
            'notifikasi_aktif' => 'boolean',
            'notif_registrasi' => 'boolean',
            'notif_pleno' => 'boolean',
            'notif_closing' => 'boolean',
            'notif_dana_amil' => 'boolean',
            'notif_sppd' => 'boolean',
            'pleno_hari' => 'integer',
            'pleno_buka_darurat' => 'boolean',
            'closing_hari' => 'integer',
            'closing_buka_darurat' => 'boolean',
            'google_login_enabled' => 'boolean',
            'seo_robots_index' => 'boolean',
        ];
    }

    public static function namaHari(int $isoDay): string
    {
        return match ($isoDay) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => 'Rabu',
        };
    }

    public function isPlenoScheduleOpen(): bool
    {
        if ($this->pleno_buka_darurat) {
            return true;
        }

        $targetDay = (int) ($this->pleno_hari ?: 3);

        return now('Asia/Makassar')->dayOfWeekIso === $targetDay;
    }

    public function isPlenoOpenFor(?User $user = null): bool
    {
        if ($user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return true;
        }

        return $this->isPlenoScheduleOpen();
    }

    public function isClosingScheduleOpen(): bool
    {
        if ($this->closing_buka_darurat) {
            return true;
        }

        $nowWita = now('Asia/Makassar');
        $targetDay = (int) ($this->closing_hari ?: 4);
        $targetTime = $this->closing_jam_mulai ?: '08:00';

        return $nowWita->dayOfWeekIso === $targetDay && $nowWita->format('H:i') >= $targetTime;
    }

    public function isClosingOpenFor(?User $user = null): bool
    {
        if ($user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return true;
        }

        return $this->isClosingScheduleOpen();
    }
}
