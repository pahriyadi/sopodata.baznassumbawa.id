<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RumahSinggah extends Model
{
    protected $fillable = [
        'permohonan_id',
        'nomor_formulir',
        'nama_penghuni',
        'nik_penghuni',
        'no_hp_penghuni',
        'status_penghuni',
        'hubungan_dengan_pasien',
        'rumah_sakit_rujukan',
        'nomor_kamar',
        'tanggal_masuk',
        'tanggal_keluar_rencana',
        'tanggal_perpanjangan_sd',
        'alasan_perpanjangan',
        'perpanjangan_ke',
        'status_hunian',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_keluar_rencana' => 'date',
            'tanggal_perpanjangan_sd' => 'date',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
