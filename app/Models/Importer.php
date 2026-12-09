<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Importer extends Model
{
    protected $fillable = ['name', 'tax_id', 'commercial_register', 'phone', 'address'];

    public function declarations()
    {
        return $this->hasMany(Declaration::class);
    }
}