<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifikasiLog extends Model
{
    protected $fillable = [
        'event',
        'title',
        'message',
        'channel',
        'recipient',
        'url',
        'status',
        'response_body',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
