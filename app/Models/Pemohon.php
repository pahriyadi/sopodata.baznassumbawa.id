<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pemohon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nik',
        'nama_lengkap',
        'no_hp',
        'alamat',
        'desa_id',
        'hubungan_mustahik',
        'nama_lembaga',
        'created_by',
    ];

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}
