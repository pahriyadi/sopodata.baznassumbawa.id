<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClosingMingguan extends Model
{
    protected $fillable = [
        'route_token',
        'kode_closing',
        'jenis_closing',
        'tanggal_closing',
        'periode_awal',
        'periode_akhir',
        'bendahara_id',
        'total_nominal',
        'jumlah_berkas',
        'status_closing',
        'catatan',
    ];

    protected static function booted(): void
    {
        static::creating(function (ClosingMingguan $closing) {
            if (empty($closing->route_token)) {
                $closing->route_token = Str::random(40);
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
            'tanggal_closing' => 'date',
            'periode_awal' => 'date',
            'periode_akhir' => 'date',
            'total_nominal' => 'decimal:2',
        ];
    }

    public function bendahara(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bendahara_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClosingMingguanItem::class);
    }
}
