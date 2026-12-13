<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const TYPES = ['courier' => 'Courier', 'ads' => 'Ad', 'damage' => 'Damage', 'other' => 'Onnano'];

    protected $guarded = [];

    protected $casts = ['spent_on' => 'date', 'amount' => 'float'];
}
