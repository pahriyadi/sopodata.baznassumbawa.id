<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusBerkas extends Model
{
    protected $table = 'status_berkas';

    protected $fillable = [
        'kode_status',
        'nama_status',
        'urutan',
        'warna_badge',
        'keterangan_publik',
        'is_final',
    ];

    protected function casts(): array
    {
        return [
            'is_final' => 'boolean',
        ];
    }

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}
