<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Broker extends Model
{
    protected $fillable = ['name', 'license_no', 'license_expiry', 'phone'];

    protected $casts = ['license_expiry' => 'date'];

    public function isLicenseValid(): bool
    {
        return $this->license_expiry->endOfDay()->isFuture();
    }

    public function declarations()
    {
        return $this->hasMany(Declaration::class);
    }
}