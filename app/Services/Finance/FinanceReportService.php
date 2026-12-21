<?php

namespace App\Services\Finance;

use App\Enums\FinanceTransactionType;
use App\Models\FinanceInvoice;
use App\Models\FinanceRecurrence;
use App\Models\FinanceReimbursement;
use App\Models\FinanceReserveMovement;
use App\Models\FinanceTransaction;
use App\Models\User;
use App\Support\FinanceMoney;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportService
{
    public function __construct(
        private FinanceCalendar $calendar,
        private FinanceBalanceService $balances,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $user, Carbon $from, Carbon $to): array
    {
        $transactions = FinanceTransaction::query()
            ->forUser($user)
            ->with(['category', 'card', 'account'])
            ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get();

        $income = $transactions->where('type', FinanceTransactionType::Income)->sum('amount_cents');
        $expense = $transactions->where('type', FinanceTransactionType::Expense)->sum('amount_cents');

        return [
            'from' => $from,
            'to' => $to,
            'income' => (int) $income,
            'expense' => (int) $expense,
            'byCategory' => $this->groupSum($transactions->where('type', FinanceTransactionType::Expense), fn ($tx) => $tx->category?->name ?? 'Sem categoria'),
            'byCard' => $this->groupSum($transactions->where('type', FinanceTransactionType::Expense)->whereNotNull('card_id'), fn ($tx) => $tx->card?->name ?? 'Cartão'),
            'balance' => $this->balances->availableBalance($user, $to),
            'reserved' => $this->balances->reservedTotal($user),
            'reserveMovements' => FinanceReserveMovement::query()
                ->where('user_id', $user->id)
                ->with('reserve')
                ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
                ->orderBy('occurred_on')
                ->get(),
            'reimbursements' => FinanceReimbursement::query()
                ->forUser($user)
                ->with('transaction')
                ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->get(),
            'recurrences' => FinanceRecurrence::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'invoices' => FinanceInvoice::query()
                ->forUser($user)
                ->with('card')
                ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])
                ->orderBy('due_date')
                ->get(),
            'transactions' => $transactions,
        ];
    }

    public function pdf(User $user, Carbon $from, Carbon $to)
    {
        $report = $this->build($user, $from, $to);

        return Pdf::loadView('finance.reports.pdf', [
            'user' => $user,
            'report' => $report,
            'money' => FinanceMoney::class,
        ])->setPaper('a4', 'landscape')->download(sprintf(
            'financeiro-%s-a-%s.pdf',
            $from->toDateString(),
            $to->toDateString(),
        ));
    }

    public function excel(User $user, Carbon $from, Carbon $to): StreamedResponse
    {
        $report = $this->build($user, $from, $to);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Financeiro');
        $sheet->fromArray(['Data', 'Descrição', 'Tipo', 'Categoria', 'Valor'], null, 'A1');

        $row = 2;
        foreach ($report['transactions'] as $transaction) {
            $sheet->fromArray([
                $transaction->occurred_on->format('d/m/Y'),
                $transaction->description,
                $transaction->type->label(),
                $transaction->category?->name,
                FinanceMoney::br($transaction->amount_cents),
            ], null, 'A'.$row);
            $row++;
        }

        $filename = sprintf('financeiro-%s-a-%s.xlsx', $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  Collection<int, FinanceTransaction>  $transactions
     * @return array<string, int>
     */
    private function groupSum(Collection $transactions, callable $label): array
    {
        return $transactions
            ->groupBy($label)
            ->map(fn (Collection $items) => (int) $items->sum('amount_cents'))
            ->all();
    }
}
