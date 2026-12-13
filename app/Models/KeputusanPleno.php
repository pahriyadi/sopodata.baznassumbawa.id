<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KeputusanPleno extends Model
{
    protected $fillable = [
        'rapat_pleno_id',
        'permohonan_id',
        'keputusan',
        'nominal_disetujui',
        'bentuk_bantuan',
        'catatan_pleno',
        'diputuskan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'nominal_disetujui' => 'decimal:2',
        ];
    }

    public function rapatPleno(): BelongsTo
    {
        return $this->belongsTo(RapatPleno::class);
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function closingItem(): HasOne
    {
        return $this->hasOne(ClosingMingguanItem::class);
    }
}
