<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranPermohonan extends Model
{
    protected $fillable = [
        'permohonan_id',
        'referensi_dokumen_id',
        'nama_dokumen',
        'file_path',
        'is_verified',
        'verified_by',
        'verified_at',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function referensiDokumen(): BelongsTo
    {
        return $this->belongsTo(ReferensiDokumen::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
