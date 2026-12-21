<?php

namespace App\Http\Controllers\Finance;

use App\Http\Requests\Finance\FinanceInvoicePaymentRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceInvoice;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceInvoiceService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class FinanceInvoiceController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceInvoiceService $invoices,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function show(Request $request, FinanceInvoice $invoice): View
    {
        $user = $this->prepare($request);
        $this->owned($request, $invoice);
        $this->invoices->refresh($invoice);

        return view('finance.invoices.show', [
            'invoice' => $invoice->load(['card', 'transactions.category', 'payments.account']),
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function pay(FinanceInvoicePaymentRequest $request, FinanceInvoice $invoice): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $invoice);

        try {
            $this->invoices->pay(
                $invoice,
                (int) $request->validated('account_id'),
                (int) $request->validated('amount_cents'),
                $request->validated('paid_on'),
                $request->validated('notes'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.invoices.show', $invoice)->with('status', 'Pagamento da fatura registrado.');
    }
}
