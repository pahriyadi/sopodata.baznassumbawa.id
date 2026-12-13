<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Penyaluran extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'kode_penyaluran',
        'permohonan_id',
        'surat_rekomendasi_id',
        'mustahik_id',
        'program_bantuan_id',
        'asnaf_id',
        'tanggal_penyaluran',
        'nominal_disalurkan',
        'metode_penyaluran',
        'nama_penerima_aktual',
        'petugas_penyalur_id',
        'nomor_berita_acara',
        'bukti_foto_path',
        'status_penyaluran',
        'catatan',
    ];

    protected static function booted(): void
    {
        static::creating(function (Penyaluran $penyaluran) {
            if (empty($penyaluran->route_token)) {
                $penyaluran->route_token = Str::random(40);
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
            'tanggal_penyaluran' => 'date',
            'nominal_disalurkan' => 'decimal:2',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function suratRekomendasi(): BelongsTo
    {
        return $this->belongsTo(SuratRekomendasi::class);
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function programBantuan(): BelongsTo
    {
        return $this->belongsTo(ProgramBantuan::class);
    }

    public function asnaf(): BelongsTo
    {
        return $this->belongsTo(Asnaf::class);
    }

    public function petugasPenyalur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_penyalur_id');
    }
}
