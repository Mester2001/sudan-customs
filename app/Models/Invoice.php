<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUSES = [
        'unpaid'    => 'غير مسددة',
        'partial'   => 'مسددة جزئياً',
        'paid'      => 'مسددة',
        'cancelled' => 'ملغاة',
    ];

    protected $fillable = [
        'number', 'declaration_id', 'importer_id', 'issue_date', 'due_date', 'customs_value', 'duty',
        'excise', 'vat', 'service_fee', 'total', 'paid', 'status', 'cancel_reason', 'issued_by',
    ];

    protected $casts = ['issue_date' => 'date', 'due_date' => 'date'];

    public function declaration()
    {
        return $this->belongsTo(Declaration::class);
    }

    public function importer()
    {
        return $this->belongsTo(Importer::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function balance(): float
    {
        return round((float) $this->total - (float) $this->paid, 2);
    }

    /** متأخرة = مستحق عليها مبلغ وتجاوزت تاريخ الاستحقاق. تُحسب ولا تُخزَّن. */
    public function isOverdue(): bool
    {
        return in_array($this->status, ['unpaid', 'partial'], true) && $this->due_date->endOfDay()->isPast();
    }

    public function daysOverdue(): int
    {
        return $this->isOverdue() ? (int) $this->due_date->endOfDay()->diffInDays(now()) : 0;
    }

    public function statusLabel(): string
    {
        return $this->isOverdue() ? 'متأخرة' : (self::STATUSES[$this->status] ?? $this->status);
    }

    /** اسم الصنف اللوني المستخدم في الواجهة */
    public function statusClass(): string
    {
        return match (true) {
            $this->isOverdue()            => 'st-rejected',
            $this->status === 'paid'      => 'st-released',
            $this->status === 'partial'   => 'st-submitted',
            $this->status === 'cancelled' => 'st-draft',
            default                       => 'st-assessed',
        };
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial']);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->open()->whereDate('due_date', '<', now()->toDateString());
    }
}
