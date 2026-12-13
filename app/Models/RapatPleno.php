<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RapatPleno extends Model
{
    protected $fillable = [
        'route_token',
        'nomor_pleno',
        'tanggal_pleno',
        'judul_rapat',
        'pimpinan_rapat_id',
        'catatan',
        'status_rapat',
    ];

    protected static function booted(): void
    {
        static::creating(function (RapatPleno $pleno) {
            if (empty($pleno->route_token)) {
                $pleno->route_token = Str::random(40);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'route_token';
    }

    protected function casts(): array
    {
        return [
            'tanggal_pleno' => 'date',
        ];
    }

    public function pimpinanRapat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pimpinan_rapat_id');
    }

    public function keputusans(): HasMany
    {
        return $this->hasMany(KeputusanPleno::class);
    }
}
