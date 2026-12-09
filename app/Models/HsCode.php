<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HsCode extends Model
{
    protected $fillable = ['code', 'description', 'unit', 'duty_rate', 'excise_rate', 'vat_rate', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}