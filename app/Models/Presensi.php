<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    protected $fillable = [
        'referensi_pegawai_id',
        'user_id',
        'nama_pegawai',
        'jabatan',
        'tanggal',
        'jenis',
        'waktu_presensi',
        'status_kehadiran',
        'metode',
        'foto_path',
        'latitude',
        'longitude',
        'jarak_meter',
        'akurasi_meter',
        'qr_token_used',
        'ip_address',
        'user_agent',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_presensi' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'jarak_meter' => 'integer',
            'akurasi_meter' => 'integer',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(ReferensiPegawai::class, 'referensi_pegawai_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
