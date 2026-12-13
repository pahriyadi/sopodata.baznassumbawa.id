<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Mustahik extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'route_token',
        'kode_mustahik',
        'kode_calon',
        'tipe_mustahik',
        'kategori_lembaga',
        'nik',
        'no_kk',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_hp',
        'alamat',
        'desa_id',
        'asnaf_id',
        'status_kepesertaan',
        'tanggal_resmi',
        'pekerjaan',
        'created_by',
        'edit_unlocked_at',
        'edit_unlocked_by',
        'edit_unlock_reason',
        'delete_unlocked_at',
        'delete_unlocked_by',
        'delete_unlock_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Mustahik $mustahik) {
            if (empty($mustahik->route_token)) {
                $mustahik->route_token = Str::random(40);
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
            'tanggal_lahir' => 'date',
            'tanggal_resmi' => 'date',
            'edit_unlocked_at' => 'datetime',
            'delete_unlocked_at' => 'datetime',
        ];
    }

    public function isLembaga(): bool
    {
        return $this->tipe_mustahik === 'lembaga';
    }

    public function scopeCalon($query)
    {
        return $query->where('status_kepesertaan', 'calon');
    }

    public function scopeResmi($query)
    {
        return $query->where('status_kepesertaan', 'resmi');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function asnaf(): BelongsTo
    {
        return $this->belongsTo(Asnaf::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }

    public function editUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edit_unlocked_by');
    }

    public function deleteUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delete_unlocked_by');
    }

    public function canBeEditedBy(?User $user = null): bool
    {
        if ($user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return true;
        }

        return $this->edit_unlocked_at !== null;
    }

    public function canBeDeletedBy(?User $user = null): bool
    {
        if ($this->permohonans()->exists() || $this->penyalurans()->exists()) {
            return false;
        }

        if ($user && $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return true;
        }

        return $this->delete_unlocked_at !== null;
    }
}
