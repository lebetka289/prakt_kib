<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolModule extends Model
{
    protected $fillable = [
        'title',
        'summary',
        'duration',
        'age',
        'category',
        'sort_order',
    ];
}
