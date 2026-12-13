<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DaftarPenyaluranKolektif extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'kode_daftar',
        'judul_utama',
        'sub_judul',
        'keterangan_tempat_tanggal',
        'label_total',
        'tinggi_baris',
        'tampilkan_nominal',
        'kolom_headers',
        'data_baris',
        'total_nominal',
        'jumlah_penerima',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (DaftarPenyaluranKolektif $daftar) {
            if (empty($daftar->route_token)) {
                $daftar->route_token = Str::random(40);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'route_token';
    }

    protected function casts(): array
    {
        return [
            'kolom_headers' => 'array',
            'data_baris' => 'array',
            'total_nominal' => 'decimal:2',
            'jumlah_penerima' => 'integer',
            'tinggi_baris' => 'integer',
            'tampilkan_nominal' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
