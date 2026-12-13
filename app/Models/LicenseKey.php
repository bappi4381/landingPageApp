<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseKey extends Model
{
    protected $guarded = [];

    protected $casts = ['sold_at' => 'datetime'];
}
