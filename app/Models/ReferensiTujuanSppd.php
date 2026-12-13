<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferensiTujuanSppd extends Model
{
    protected $fillable = [
        'jenis',
        'uraian',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
