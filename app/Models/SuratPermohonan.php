<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPermohonan extends Model
{
    protected $fillable = [
        'permohonan_id',
        'nomor_surat',
        'tanggal_surat',
        'asal_surat',
        'perihal',
        'isi_ringkas',
        'diagnosa_sakit',
        'tindakan_perawatan',
        'rumah_sakit',
        'lokasi_usaha',
        'file_scan_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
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
