<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asnaf extends Model
{
    protected $fillable = [
        'kode_asnaf',
        'nama_asnaf',
        'keterangan',
    ];

    public function mustahiks(): HasMany
    {
        return $this->hasMany(Mustahik::class);
    }
}
