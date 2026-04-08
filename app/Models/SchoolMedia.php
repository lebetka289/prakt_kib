<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolMedia extends Model
{
    protected $table = 'school_media';

    protected $fillable = [
        'title',
        'provider',
        'kind',
        'source_url',
        'local_path',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}
