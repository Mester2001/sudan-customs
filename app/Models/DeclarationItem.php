<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeclarationItem extends Model
{
    protected $fillable = [
        'hs_code_id', 'description', 'quantity', 'value_foreign', 'customs_value',
        'duty_rate', 'excise_rate', 'vat_rate', 'duty', 'excise', 'vat',
    ];

    public function hsCode()
    {
        return $this->belongsTo(HsCode::class);
    }
}