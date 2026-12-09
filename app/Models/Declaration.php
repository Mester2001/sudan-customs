<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Declaration extends Model
{
    // دورة حياة البيان: مسودة ← مقدَّم ← مُقدَّر (رسومه محسوبة ومثبّتة) ← مدفوع ← مُفرَج عنه
    public const STATUSES = [
        'draft'     => 'مسودة',
        'submitted' => 'مقدَّم للمراجعة',
        'assessed'  => 'مُقدَّر - بانتظار السداد',
        'paid'      => 'مدفوع',
        'released'  => 'مُفرَج عنه',
        'rejected'  => 'مرفوض',
    ];

    public const TYPES = ['import' => 'وارد', 'export' => 'صادر'];

    public const TRANSPORT = ['sea' => 'بحري', 'air' => 'جوي', 'land' => 'بري'];

    public const PORTS = [
        'ميناء بورتسودان الجنوبي',
        'ميناء بورتسودان الشمالي',
        'ميناء سواكن',
        'مطار بورتسودان الدولي',
        'مطار الخرطوم الدولي',
        'منفذ أرقين',
        'منفذ أشكيت',
        'منفذ القلابات',
    ];

    public const CURRENCIES = ['USD', 'EUR', 'SAR', 'AED', 'CNY', 'EGP'];

    protected $fillable = [
        'number', 'type', 'importer_id', 'broker_id', 'port', 'origin_country', 'transport_mode',
        'bill_of_lading', 'currency', 'exchange_rate', 'status', 'customs_value', 'duty_total',
        'excise_total', 'vat_total', 'service_fee', 'grand_total', 'notes', 'created_by',
        'submitted_at', 'assessed_at', 'released_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'assessed_at'  => 'datetime',
        'released_at'  => 'datetime',
    ];

    public function importer()
    {
        return $this->belongsTo(Importer::class);
    }

    public function broker()
    {
        return $this->belongsTo(Broker::class);
    }

    public function items()
    {
        return $this->hasMany(DeclarationItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function transportLabel(): string
    {
        return self::TRANSPORT[$this->transport_mode] ?? $this->transport_mode;
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function balance(): float
    {
        return round((float) $this->grand_total - $this->paidAmount(), 2);
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
