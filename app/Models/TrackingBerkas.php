<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingBerkas extends Model
{
    public $timestamps = false;

    protected $table = 'tracking_berkas';

    protected $fillable = [
        'permohonan_id',
        'status_berkas_id',
        'user_id',
        'keterangan',
        'tampil_ke_publik',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tampil_ke_publik' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function statusBerkas(): BelongsTo
    {
        return $this->belongsTo(StatusBerkas::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
