<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReferensiPegawai extends Model
{
    protected $fillable = [
        'user_id',
        'nama',
        'jabatan',
        'qr_token',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReferensiPegawai $pegawai) {
            if (empty($pegawai->qr_token)) {
                $pegawai->qr_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Temukan atau tautkan data pegawai untuk user yang sedang login.
     */
    public static function resolveForUser(User $user): self
    {
        $byUser = static::where('user_id', $user->id)->where('is_active', true)->first();
        if ($byUser) {
            return $byUser;
        }

        $byName = static::whereRaw('LOWER(nama) = ?', [Str::lower(trim($user->name))])
            ->where('is_active', true)
            ->first();

        if ($byName) {
            $byName->update(['user_id' => $user->id]);
            return $byName;
        }

        return static::create([
            'user_id' => $user->id,
            'nama' => $user->name,
            'jabatan' => $user->jabatan?->nama_jabatan ?? 'Staf BAZNAS',
            'is_active' => true,
        ]);
    }
}
