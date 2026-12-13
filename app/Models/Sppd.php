<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Sppd extends Model
{
    use SoftDeletes;

    public const KATEGORI_PERJALANAN_OPTIONS = [
        'Dalam Daerah' => 'Perjalanan Dinas Dalam Daerah',
        'Luar Daerah' => 'Perjalanan Dinas Luar Daerah',
    ];

    protected $fillable = [
        'route_token',
        'nomor_surat_tugas',
        'nomor_sppd',
        'sumber_dana',
        'kategori_perjalanan',
        'tanggal_dikeluarkan',
        'tempat_dikeluarkan',
        'pejabat_nama',
        'pejabat_jabatan',
        'pegawai_nama',
        'pegawai_jabatan',
        'nominal_pegawai',
        'maksud_perjalanan',
        'alat_angkut',
        'tempat_berangkat',
        'tempat_tujuan',
        'tanggal_berangkat',
        'tanggal_kembali',
        'lama_hari',
        'pengikut',
        'pembebanan_anggaran',
        'biaya_perjalanan',
        'keterangan_lain',
        'status_sppd',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dikeluarkan' => 'date',
            'tanggal_berangkat' => 'date',
            'tanggal_kembali' => 'date',
            'pengikut' => 'array',
            'lama_hari' => 'integer',
            'nominal_pegawai' => 'decimal:2',
            'biaya_perjalanan' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Sppd $sppd) {
            if (empty($sppd->route_token)) {
                $sppd->route_token = Str::random(40);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'route_token';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closingItem(): HasOne
    {
        return $this->hasOne(ClosingMingguanItem::class);
    }

    public static function terbilangHari(int $n): string
    {
        $map = [
            1 => 'Satu', 2 => 'Dua', 3 => 'Tiga', 4 => 'Empat', 5 => 'Lima',
            6 => 'Enam', 7 => 'Tujuh', 8 => 'Delapan', 9 => 'Sembilan', 10 => 'Sepuluh',
            11 => 'Sebelas', 12 => 'Dua Belas', 13 => 'Tiga Belas', 14 => 'Empat Belas',
        ];

        return $map[$n] ?? (string) $n;
    }
}
