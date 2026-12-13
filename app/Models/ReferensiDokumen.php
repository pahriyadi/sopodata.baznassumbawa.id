<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ReferensiDokumen extends Model
{
    protected $fillable = [
        'kode_dokumen',
        'nama_dokumen',
        'keterangan',
        'is_wajib_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_wajib_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function jenisPermohonans(): BelongsToMany
    {
        return $this->belongsToMany(JenisPermohonan::class, 'jenis_permohonan_dokumen')
            ->withPivot('is_wajib')
            ->withTimestamps();
    }
}
