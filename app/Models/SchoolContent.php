<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolContent extends Model
{
    protected $fillable = [
        'content_key',
        'title',
        'subtitle',
        'body',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
