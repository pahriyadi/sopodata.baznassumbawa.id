<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReferensiPegawai extends Model
{
    protected $fillable = [
        'nama',
        'jabatan',
        'qr_token',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReferensiPegawai $pegawai) {
            if (empty($pegawai->qr_token)) {
                $pegawai->qr_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
