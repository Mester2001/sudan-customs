<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $q = $request->string('q')->trim();

        $invoices = Invoice::with('importer', 'declaration')
            ->when($status === 'overdue', fn ($query) => $query->overdue())
            ->when($status && $status !== 'overdue', fn ($query) => $query->where('status', $status))
            ->when($q->isNotEmpty(), fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhereHas('declaration', fn ($d) => $d->where('number', 'like', "%{$q}%"))
                ->orWhereHas('importer', fn ($i) => $i->where('name', 'like', "%{$q}%"))))
            ->latest('issue_date')->latest('id')->paginate(20)->withQueryString();

        $summary = [
            'open_total'    => (float) Invoice::open()->selectRaw('coalesce(sum(total - paid), 0) as s')->value('s'),
            'open_count'    => Invoice::open()->count(),
            'overdue_total' => (float) Invoice::overdue()->selectRaw('coalesce(sum(total - paid), 0) as s')->value('s'),
            'overdue_count' => Invoice::overdue()->count(),
        ];

        return view('invoices.index', compact('invoices', 'summary', 'q', 'status'));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load('importer', 'declaration.broker', 'declaration.items.hsCode', 'payments.receiver', 'issuer');

        return view('invoices.show', compact('invoice'));
    }
}
