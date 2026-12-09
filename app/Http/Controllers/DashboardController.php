<?php

namespace App\Http\Controllers;

use App\Models\Declaration;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->subDays(30)->startOfDay();
        $to   = ($request->date('to') ?? now())->copy()->endOfDay();

        $payments = Payment::whereBetween('paid_at', [$from, $to]);

        $stats = [
            'revenue'        => (float) (clone $payments)->sum('amount'),
            'payments_count' => (clone $payments)->count(),
            'declarations'   => Declaration::whereBetween('created_at', [$from, $to])->count(),
            'awaiting_pay'   => Invoice::open()->count(),
            'outstanding'    => (float) Invoice::open()->selectRaw('coalesce(sum(total - paid), 0) as s')->value('s'),
            'overdue'        => Invoice::overdue()->count(),
            'pending_review' => Declaration::where('status', 'submitted')->count(),
        ];

        $byStatus = Declaration::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // الإيرادات حسب المنفذ (من البيانات المسددة خلال الفترة)
        $byPort = Payment::join('declarations', 'declarations.id', '=', 'payments.declaration_id')
            ->whereBetween('payments.paid_at', [$from, $to])
            ->selectRaw('declarations.port as port, sum(payments.amount) as total, count(distinct declarations.id) as decls')
            ->groupBy('declarations.port')->orderByDesc('total')->get();

        // تفصيل الإيرادات حسب نوع الرسم (للبيانات المسددة بالكامل خلال الفترة)
        $byTax = Declaration::whereIn('status', ['paid', 'released'])
            ->whereHas('payments', fn ($q) => $q->whereBetween('paid_at', [$from, $to]))
            ->selectRaw('sum(duty_total) as duty, sum(excise_total) as excise, sum(vat_total) as vat, sum(service_fee) as fee')
            ->first();

        $recent = Declaration::with('importer')->latest()->limit(8)->get();

        return view('dashboard', compact('stats', 'byStatus', 'byPort', 'byTax', 'recent', 'from', 'to'));
    }
}
