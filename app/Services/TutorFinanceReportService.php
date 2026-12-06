<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

class TutorFinanceReportService
{
    /**
     * Compute personal financial summary strictly for one tutor (never consolidated across tutors).
     *
     * @return array{
     *   income: int,
     *   expenses: int,
     *   net_profit: int,
     *   receivables: int,
     *   monthly_cashflow: array{labels: list<string>, income: list<int>, expenses: list<int>}
     * }
     */
    public function summaryForPeriod(User $tutor, Carbon $from, Carbon $to): array
    {
        if (! $tutor->isTutor()) {
            throw new AuthorizationException('Laporan keuangan hanya tersedia untuk role tutor.');
        }

        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $income = (int) Payment::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('payment_date', '>=', $fromDate)
            ->whereDate('payment_date', '<=', $toDate)
            ->sum('amount');

        $expenses = (int) Expense::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('expense_date', '>=', $fromDate)
            ->whereDate('expense_date', '<=', $toDate)
            ->sum('amount');

        $receivables = (int) Invoice::query()
            ->where('tutor_id', $tutor->id)
            ->whereIn('status', [
                InvoiceStatus::Unpaid->value,
                InvoiceStatus::AwaitingVerification->value,
                InvoiceStatus::PartiallyPaid->value,
                InvoiceStatus::Overdue->value,
            ])
            ->sum('remaining_amount');

        return [
            'income' => $income,
            'expenses' => $expenses,
            'net_profit' => $income - $expenses,
            'receivables' => $receivables,
            'monthly_cashflow' => $this->monthlyCashflow($tutor, 6),
        ];
    }

    /**
     * @return array{labels: list<string>, income: list<int>, expenses: list<int>}
     */
    private function monthlyCashflow(User $tutor, int $months = 6): array
    {
        $labels = [];
        $incomeSeries = [];
        $expenseSeries = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = now()->startOfMonth()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $labels[] = $monthStart->translatedFormat('M Y');

            $incomeSeries[] = (int) Payment::query()
                ->where('tutor_id', $tutor->id)
                ->whereDate('payment_date', '>=', $monthStart->toDateString())
                ->whereDate('payment_date', '<=', $monthEnd->toDateString())
                ->sum('amount');

            $expenseSeries[] = (int) Expense::query()
                ->where('tutor_id', $tutor->id)
                ->whereDate('expense_date', '>=', $monthStart->toDateString())
                ->whereDate('expense_date', '<=', $monthEnd->toDateString())
                ->sum('amount');
        }

        return [
            'labels' => $labels,
            'income' => $incomeSeries,
            'expenses' => $expenseSeries,
        ];
    }
}
