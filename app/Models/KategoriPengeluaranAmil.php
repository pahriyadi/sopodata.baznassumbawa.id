<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriPengeluaranAmil extends Model
{
    protected $fillable = [
        'nama_kategori',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
