<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHODS = ['cash' => 'نقداً', 'bank' => 'تحويل بنكي', 'electronic' => 'دفع إلكتروني'];

    protected $fillable = ['declaration_id', 'invoice_id', 'receipt_no', 'amount', 'method', 'reference', 'received_by', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];

    public function declaration()
    {
        return $this->belongsTo(Declaration::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }
}