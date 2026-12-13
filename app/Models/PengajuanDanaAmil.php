<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PengajuanDanaAmil extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'nomor_surat',
        'tanggal_surat',
        'lampiran',
        'kepada_yth',
        'perihal',
        'kategori_pengeluaran',
        'paragraf_pembuka',
        'kalimat_rincian',
        'daftar_kebutuhan',
        'paragraf_penutup',
        'total_nominal',
        'mengetahui_jabatan',
        'mengetahui_nama',
        'pengaju_jabatan',
        'pengaju_nama',
        'status_pengajuan',
        'catatan_ketua',
        'tanggal_persetujuan',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (PengajuanDanaAmil $pengajuan) {
            if (empty($pengajuan->route_token)) {
                $pengajuan->route_token = Str::random(40);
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
            'tanggal_surat' => 'date',
            'tanggal_persetujuan' => 'date',
            'daftar_kebutuhan' => 'array',
            'total_nominal' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closingItem(): HasOne
    {
        return $this->hasOne(ClosingMingguanItem::class);
    }
}
