<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentRoadmapItem extends Model
{
    protected $fillable = [
        'child_id',
        'title',
        'description',
        'status',
        'sort_order',
    ];
}
