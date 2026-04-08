<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChildMonthPayment extends Model
{
    protected $fillable = ['child_id', 'year_month', 'amount_rub', 'lessons_purchased', 'status', 'paid_at'];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}
