<?php

namespace App\Services;

use App\Models\Declaration;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /** يُصدر فاتورة الرسوم من مجاميع البيان المُقدَّر (نسخة ثابتة). */
    public function issueFor(Declaration $declaration, ?int $userId = null, ?Carbon $issueDate = null): Invoice
    {
        $issueDate ??= now();

        return Invoice::create([
            'number'        => NumberGenerator::next('invoices', 'number', 'INV'),
            'declaration_id' => $declaration->id,
            'importer_id'   => $declaration->importer_id,
            'issue_date'    => $issueDate->toDateString(),
            'due_date'      => $issueDate->copy()->addDays((int) config('customs.invoice_due_days'))->toDateString(),
            'customs_value' => $declaration->customs_value,
            'duty'          => $declaration->duty_total,
            'excise'        => $declaration->excise_total,
            'vat'           => $declaration->vat_total,
            'service_fee'   => $declaration->service_fee,
            'total'         => $declaration->grand_total,
            'status'        => (float) $declaration->grand_total > 0 ? 'unpaid' : 'paid',
            'issued_by'     => $userId,
        ]);
    }

    /** يسجّل دفعة على الفاتورة ويحدّث حالتها وحالة البيان. */
    public function recordPayment(Invoice $invoice, array $data, ?int $userId = null, ?Carbon $paidAt = null): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $userId, $paidAt) {
            // قفل السجل لمنع دفعتين متزامنتين من تجاوز الرصيد
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if (! in_array($invoice->status, ['unpaid', 'partial'], true)) {
                throw ValidationException::withMessages(['amount' => 'هذه الفاتورة لا تقبل مدفوعات']);
            }
            if ((float) $data['amount'] > $invoice->balance()) {
                throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من الرصيد المتبقي ('.number_format($invoice->balance(), 2).' جنيه)']);
            }

            $payment = $invoice->payments()->create([
                'declaration_id' => $invoice->declaration_id,
                'receipt_no'     => NumberGenerator::next('payments', 'receipt_no', 'RC'),
                'amount'         => $data['amount'],
                'method'         => $data['method'],
                'reference'      => $data['reference'] ?? null,
                'received_by'    => $userId,
                'paid_at'        => $paidAt ?? now(),
            ]);

            $paid = round((float) $invoice->paid + (float) $data['amount'], 2);
            $status = $paid >= (float) $invoice->total ? 'paid' : 'partial';
            $invoice->update(['paid' => $paid, 'status' => $status]);

            if ($status === 'paid') {
                $invoice->declaration->update(['status' => 'paid']);
            }

            return $payment;
        });
    }

    public function cancel(Invoice $invoice, string $reason): void
    {
        $invoice->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
    }
}
