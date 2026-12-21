<?php

namespace App\Http\Controllers\Finance;

use App\Http\Requests\Finance\FinanceReimbursementReceiveRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceReimbursement;
use App\Services\Finance\FinanceBalanceService;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReimbursementController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceLedgerService $ledger,
        private FinanceBalanceService $balances,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);

        return view('finance.reimbursements.index', [
            'reimbursements' => FinanceReimbursement::query()
                ->forUser($user)
                ->with('transaction')
                ->latest('id')
                ->paginate(20),
            'pendingTotal' => $this->balances->pendingReimbursementTotal($user),
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function receive(FinanceReimbursementReceiveRequest $request, FinanceReimbursement $reimbursement): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $reimbursement);

        try {
            $this->ledger->receiveReimbursement(
                $reimbursement,
                (int) $request->validated('account_id'),
                (int) $request->validated('amount_cents'),
                $request->validated('received_on'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.reimbursements.index')->with('status', 'Reembolso registrado.');
    }

    public function attach(Request $request, FinanceReimbursement $reimbursement): RedirectResponse
    {
        $user = $this->prepare($request);
        $this->owned($request, $reimbursement);
        $request->validate([
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $path = $request->file('attachment')->store('finance/'.$user->id, 'local');
        $reimbursement->update(['attachment_path' => $path]);

        return back()->with('status', 'Comprovante anexado.');
    }

    public function download(Request $request, FinanceReimbursement $reimbursement): StreamedResponse
    {
        $this->prepare($request);
        $this->owned($request, $reimbursement);
        abort_unless($reimbursement->attachment_path && Storage::disk('local')->exists($reimbursement->attachment_path), 404);

        return Storage::disk('local')->download($reimbursement->attachment_path);
    }
}
