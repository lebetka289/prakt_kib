<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CyberCoinTransaction extends Model
{
    protected $fillable = ['child_id', 'amount', 'reason', 'teacher_profile_id'];
}
