<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPermohonan extends Model
{
    protected $fillable = [
        'program_bantuan_id',
        'kode_jenis',
        'nama_jenis',
        'judul_disposisi',
        'butuh_rekomendasi_eksternal',
        'butuh_rumah_singgah',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'butuh_rekomendasi_eksternal' => 'boolean',
            'butuh_rumah_singgah' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function programBantuan(): BelongsTo
    {
        return $this->belongsTo(ProgramBantuan::class);
    }

    public function referensiDokumens(): BelongsToMany
    {
        return $this->belongsToMany(ReferensiDokumen::class, 'jenis_permohonan_dokumen')
            ->withPivot('is_wajib')
            ->withTimestamps();
    }

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}
