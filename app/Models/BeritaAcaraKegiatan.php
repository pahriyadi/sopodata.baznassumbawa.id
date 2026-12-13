<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class BeritaAcaraKegiatan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'nomor_berita_acara',
        'jenis_kegiatan',
        'nama_kegiatan',
        'tanggal_kegiatan',
        'waktu_kegiatan',
        'tempat_kegiatan',
        'peserta_kegiatan',
        'uraian_kegiatan',
        'penandatangan_1_jabatan',
        'penandatangan_1_nama',
        'penandatangan_2_jabatan',
        'penandatangan_2_nama',
        'lampiran_fotos',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'lampiran_fotos' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BeritaAcaraKegiatan $ba) {
            if (empty($ba->route_token)) {
                $ba->route_token = Str::random(40);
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
}
