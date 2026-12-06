<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Services\TutorFinanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class TutorFinancePdfController extends Controller
{
    public function download(Request $request, TutorFinanceReportService $financeService): Response
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        if (! $tutor->isTutor()) {
            abort(403, 'Laporan keuangan hanya dapat diunduh oleh tutor.');
        }

        $from = $request->filled('from')
            ? Carbon::parse((string) $request->query('from'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->filled('to')
            ? Carbon::parse((string) $request->query('to'))->endOfDay()
            : now()->endOfMonth();

        $summary = $financeService->summaryForPeriod($tutor, $from, $to);

        $payments = Payment::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('payment_date', '>=', $from->toDateString())
            ->whereDate('payment_date', '<=', $to->toDateString())
            ->with(['student:id,name', 'parent:id,name'])
            ->orderByDesc('payment_date')
            ->get();

        $expenses = Expense::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString())
            ->orderByDesc('expense_date')
            ->get();

        $fileName = 'laporan-keuangan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf';

        return Pdf::loadView('reports.finance-pdf', [
            'tutor' => $tutor,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'payments' => $payments,
            'expenses' => $expenses,
        ])
            ->setPaper('a4', 'portrait')
            ->download($fileName);
    }
}
