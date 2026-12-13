<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LembarDisposisi extends Model
{
    protected $fillable = [
        'permohonan_id',
        'judul_disposisi',
        'nomor_agenda',
        'tanggal_disposisi',
        'dari_user_id',
        'kepada_jabatan_id',
        'kepada_user_id',
        'sifat_disposisi',
        'instruksi_harap',
        'isi_disposisi',
        'catatan_ketua',
        'catatan_waka',
        'lama_menempati',
        'catatan_tindak_lanjut',
        'status_disposisi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_disposisi' => 'date',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function dariUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dari_user_id');
    }

    public function kepadaJabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'kepada_jabatan_id');
    }

    public function kepadaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kepada_user_id');
    }
}
