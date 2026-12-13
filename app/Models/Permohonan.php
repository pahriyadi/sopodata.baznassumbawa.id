<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Permohonan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'nomor_registrasi',
        'kode_tracking',
        'tanggal_pengajuan',
        'pemohon_id',
        'mustahik_id',
        'jenis_permohonan_id',
        'program_bantuan_id',
        'perihal',
        'status_berkas_id',
        'admin_registrasi_id',
        'catatan_admin',
        'edit_unlocked_at',
        'edit_unlocked_by',
        'edit_unlock_reason',
        'delete_unlocked_at',
        'delete_unlocked_by',
        'delete_unlock_reason',
        'is_jalur_harian',
        'jalur_harian_nominal',
        'jalur_harian_alasan',
        'jalur_harian_by',
        'jalur_harian_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'date',
            'edit_unlocked_at' => 'datetime',
            'delete_unlocked_at' => 'datetime',
            'is_jalur_harian' => 'boolean',
            'jalur_harian_nominal' => 'decimal:2',
            'jalur_harian_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Permohonan $permohonan) {
            if (empty($permohonan->route_token)) {
                $permohonan->route_token = Str::random(40);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'route_token';
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Pemohon::class);
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function jenisPermohonan(): BelongsTo
    {
        return $this->belongsTo(JenisPermohonan::class);
    }

    public function programBantuan(): BelongsTo
    {
        return $this->belongsTo(ProgramBantuan::class);
    }

    public function statusBerkas(): BelongsTo
    {
        return $this->belongsTo(StatusBerkas::class);
    }

    public function adminRegistrasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_registrasi_id');
    }

    public function lampirans(): HasMany
    {
        return $this->hasMany(LampiranPermohonan::class);
    }

    public function trackingBerkas(): HasMany
    {
        return $this->hasMany(TrackingBerkas::class)->orderBy('created_at');
    }

    public function suratPermohonan(): HasOne
    {
        return $this->hasOne(SuratPermohonan::class);
    }

    public function lembarDisposisis(): HasMany
    {
        return $this->hasMany(LembarDisposisi::class)->latest();
    }

    public function suratRekomendasi(): HasOne
    {
        return $this->hasOne(SuratRekomendasi::class);
    }

    public function rumahSinggah(): HasOne
    {
        return $this->hasOne(RumahSinggah::class);
    }

    public function penyaluran(): HasOne
    {
        return $this->hasOne(Penyaluran::class);
    }

    public function keputusanPlenos(): HasMany
    {
        return $this->hasMany(KeputusanPleno::class)->latest();
    }

    public function latestKeputusanPleno(): HasOne
    {
        return $this->hasOne(KeputusanPleno::class)->latestOfMany();
    }

    public function closingItem(): HasOne
    {
        return $this->hasOne(ClosingMingguanItem::class);
    }

    public function editUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edit_unlocked_by');
    }

    public function deleteUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delete_unlocked_by');
    }

    public function jalurHarianBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jalur_harian_by');
    }

    public function canBeDeletedBy(?User $user = null): bool
    {
        $hasClosing = $this->relationLoaded('closingItem')
            ? $this->closingItem !== null
            : $this->closingItem()->exists();

        $hasPenyaluran = $this->relationLoaded('penyaluran')
            ? $this->penyaluran !== null
            : $this->penyaluran()->exists();

        if ($hasClosing || $hasPenyaluran) {
            return false;
        }

        if ($user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return true;
        }

        return $this->delete_unlocked_at !== null;
    }

    public function isBaseLockedAfterPleno(): bool
    {
        $plenoSelesai = $this->relationLoaded('keputusanPlenos')
            ? $this->keputusanPlenos->contains(fn ($k) => ($k->rapatPleno?->status_rapat ?? null) === 'Selesai')
            : $this->keputusanPlenos()->whereHas('rapatPleno', fn ($q) => $q->where('status_rapat', 'Selesai'))->exists();

        $hasClosing = $this->relationLoaded('closingItem')
            ? $this->closingItem !== null
            : $this->closingItem()->exists();

        $hasPenyaluran = $this->relationLoaded('penyaluran')
            ? $this->penyaluran !== null
            : $this->penyaluran()->exists();

        return $plenoSelesai || $hasClosing || $hasPenyaluran;
    }

    public function isLockedForEdit(?User $user = null): bool
    {
        if (! $this->isBaseLockedAfterPleno()) {
            return false;
        }

        if ($this->edit_unlocked_at !== null && $user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return false;
        }

        return true;
    }
}
