<?php

namespace Tests\Feature;

use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceAccount;
use App\Models\FinanceCard;
use App\Models\FinanceInvoice;
use App\Models\FinanceRecurrence;
use App\Models\FinanceReimbursement;
use App\Models\FinanceReserve;
use App\Models\FinanceTransaction;
use App\Models\User;
use App\Services\Finance\FinanceBalanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00', 'America/Sao_Paulo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_open_finance_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            'finance.dashboard',
            'finance.transactions.index',
            'finance.transactions.create',
            'finance.accounts.index',
            'finance.cards.index',
            'finance.salary.index',
            'finance.recurrences.index',
            'finance.reimbursements.index',
            'finance.reserves.index',
            'finance.reports.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_member_receives_403_on_finance_pages_and_endpoints(): void
    {
        $member = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id]);
        $transaction = FinanceTransaction::factory()->create([
            'user_id' => $admin->id,
            'account_id' => $account->id,
        ]);

        $this->actingAs($member)->get(route('finance.dashboard'))->assertForbidden();
        $this->actingAs($member)->get(route('finance.transactions.index'))->assertForbidden();
        $this->actingAs($member)->post(route('finance.transactions.store'), [])->assertForbidden();
        $this->actingAs($member)->patch(route('finance.transactions.update', $transaction), [])->assertForbidden();
        $this->actingAs($member)->delete(route('finance.transactions.destroy', $transaction))->assertForbidden();
        $this->actingAs($member)->get(route('finance.reports.pdf'))->assertForbidden();
        $this->actingAs($member)->get('/financeiro')->assertForbidden();
    }

    public function test_admin_cannot_open_another_admins_transaction(): void
    {
        $owner = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $owner->id]);
        $transaction = FinanceTransaction::factory()->create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
        ]);

        $this->actingAs($other)->get(route('finance.transactions.show', $transaction))->assertNotFound();
    }

    public function test_admin_can_create_update_and_delete_a_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 0]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Mercado',
            'amount' => '150,00',
            'occurred_on' => '2026-12-10',
            'payment_method' => 'pix',
            'account_id' => $account->id,
        ])->assertRedirect(route('finance.transactions.index'));

        $transaction = FinanceTransaction::query()->where('description', 'Mercado')->first();
        $this->assertNotNull($transaction);
        $this->assertSame(15000, $transaction->amount_cents);

        $this->actingAs($admin)->patch(route('finance.transactions.update', $transaction), [
            'type' => 'expense',
            'description' => 'Mercado atualizado',
            'amount' => '175,50',
            'occurred_on' => '2026-12-11',
            'payment_method' => 'pix',
            'account_id' => $account->id,
        ])->assertRedirect(route('finance.transactions.index'));

        $this->assertSame(17550, $transaction->fresh()->amount_cents);

        $this->actingAs($admin)->delete(route('finance.transactions.destroy', $transaction))
            ->assertRedirect(route('finance.transactions.index'));

        $this->assertSoftDeleted($transaction);
    }

    public function test_mobile_expense_without_account_explains_the_missing_account(): void
    {
        $this->app->setLocale('pt_BR');
        $admin = User::factory()->admin()->create();
        FinanceAccount::factory()->create(['user_id' => $admin->id]);

        $response = $this->actingAs($admin)
            ->from(route('finance.transactions.create'))
            ->post(route('finance.transactions.store'), [
                'type' => 'expense',
                'description' => 'Motor de arranque Sandero Mastra',
                'amount' => '650',
                'occurred_on' => '2026-12-23',
                'payment_method' => 'pix',
                'account_id' => '',
                'card_id' => '',
                'category_id' => '',
                'income_source' => '',
                'installments' => '1',
                'reimbursement_kind' => 'none',
            ]);

        $response->assertRedirect(route('finance.transactions.create'));
        $response->assertSessionHasErrors('account_id');
        $this->assertSame('Selecione a conta.', session('errors')->first('account_id'));
        $this->assertDatabaseMissing('finance_transactions', [
            'description' => 'Motor de arranque Sandero Mastra',
        ]);

        $this->actingAs($admin)
            ->from(route('finance.transactions.create'))
            ->followingRedirects()
            ->post(route('finance.transactions.store'), [
                'type' => 'expense',
                'description' => 'Motor de arranque Sandero Mastra',
                'amount' => '650',
                'occurred_on' => '2026-12-23',
                'payment_method' => 'pix',
                'account_id' => '',
            ])
            ->assertOk()
            ->assertSee('Selecione a conta.', false)
            ->assertDontSee('validation.required', false);
    }

    public function test_mobile_expense_from_screenshot_saves_when_account_is_selected(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 0]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Motor de arranque Sandero Mastra',
            'amount' => '650',
            'occurred_on' => '2026-12-23',
            'payment_method' => 'pix',
            'account_id' => $account->id,
            'card_id' => '',
            'category_id' => '',
            'income_source' => '',
            'installments' => '1',
            'reimbursement_kind' => 'none',
        ])->assertRedirect(route('finance.transactions.index'));

        $transaction = FinanceTransaction::query()->where('description', 'Motor de arranque Sandero Mastra')->first();
        $this->assertNotNull($transaction);
        $this->assertSame(65000, $transaction->amount_cents);
        $this->assertSame($account->id, $transaction->account_id);
        $this->assertSame('2026-12-23', $transaction->occurred_on->toDateString());
    }

    public function test_create_form_preselects_the_only_account_and_asks_to_create_one_when_missing(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('finance.transactions.create'))
            ->assertOk()
            ->assertSee('Cadastre uma conta', false)
            ->assertSee('Nova conta', false);

        $account = FinanceAccount::factory()->create([
            'user_id' => $admin->id,
            'name' => 'Nubank',
        ]);

        $this->actingAs($admin)->get(route('finance.transactions.create'))
            ->assertOk()
            ->assertSee('Nubank', false)
            ->assertSee('value="'.$account->id.'" selected', false)
            ->assertDontSee('Cadastre uma conta', false);
    }

    public function test_invoice_uses_closing_and_due_days(): void
    {
        $admin = User::factory()->admin()->create();
        $card = FinanceCard::factory()->create([
            'user_id' => $admin->id,
            'closing_day' => 6,
            'due_day' => 13,
        ]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Farmácia',
            'amount' => '80,00',
            'occurred_on' => '2026-12-04',
            'payment_method' => 'credit_card',
            'card_id' => $card->id,
        ])->assertRedirect();

        $invoice = FinanceInvoice::query()->where('card_id', $card->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame('2026-12-06', $invoice->closing_date->toDateString());
        $this->assertSame('2026-12-13', $invoice->due_date->toDateString());
        $this->assertSame(8000, $invoice->total_cents);
    }

    public function test_purchase_after_closing_goes_to_next_invoice(): void
    {
        $admin = User::factory()->admin()->create();
        $card = FinanceCard::factory()->create([
            'user_id' => $admin->id,
            'closing_day' => 6,
            'due_day' => 13,
        ]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Compra após fechamento',
            'amount' => '40,00',
            'occurred_on' => '2026-12-10',
            'payment_method' => 'credit_card',
            'card_id' => $card->id,
        ])->assertRedirect();

        $invoice = FinanceInvoice::query()->where('card_id', $card->id)->first();
        $this->assertSame('2027-01-06', $invoice->closing_date->toDateString());
        $this->assertSame('2027-01-13', $invoice->due_date->toDateString());
    }

    public function test_installments_split_cents_and_land_on_matching_invoices(): void
    {
        $admin = User::factory()->admin()->create();
        $card = FinanceCard::factory()->create([
            'user_id' => $admin->id,
            'closing_day' => 6,
            'due_day' => 13,
        ]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Notebook',
            'amount' => '100,00',
            'occurred_on' => '2026-12-04',
            'payment_method' => 'credit_card',
            'card_id' => $card->id,
            'installments' => 3,
        ])->assertRedirect();

        $parts = FinanceTransaction::query()->where('user_id', $admin->id)->orderBy('installment_number')->get();
        $this->assertCount(3, $parts);
        $this->assertSame([3333, 3333, 3334], $parts->pluck('amount_cents')->all());
        $this->assertSame(10000, $parts->sum('amount_cents'));
        $this->assertCount(3, FinanceInvoice::query()->where('card_id', $card->id)->get());
    }

    public function test_invoice_payment_does_not_duplicate_monthly_expense(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 200000]);
        $card = FinanceCard::factory()->create([
            'user_id' => $admin->id,
            'closing_day' => 6,
            'due_day' => 13,
            'payment_account_id' => $account->id,
        ]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Assinatura',
            'amount' => '90,00',
            'occurred_on' => '2026-12-04',
            'payment_method' => 'credit_card',
            'card_id' => $card->id,
        ])->assertRedirect();

        $invoice = FinanceInvoice::query()->where('card_id', $card->id)->first();

        $this->actingAs($admin)->post(route('finance.invoices.pay', $invoice), [
            'account_id' => $account->id,
            'amount' => '90,00',
            'paid_on' => '2026-12-13',
        ])->assertRedirect(route('finance.invoices.show', $invoice));

        $balances = app(FinanceBalanceService::class);
        $from = Carbon::parse('2026-12-01', 'America/Sao_Paulo');
        $to = Carbon::parse('2026-12-31', 'America/Sao_Paulo');

        $this->assertSame(9000, $balances->monthExpense($admin, $from, $to));
        $this->assertSame(1, FinanceTransaction::query()->where('type', FinanceTransactionType::InvoicePayment)->count());
        $this->assertSame(191000, $balances->accountBalance($account->fresh()));
        $this->assertSame('paid', $invoice->fresh()->status->value);
    }

    public function test_partial_and_full_reimbursement_do_not_count_as_income(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 0]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Hotel',
            'amount' => '200,00',
            'occurred_on' => '2026-12-08',
            'payment_method' => 'pix',
            'account_id' => $account->id,
            'reimbursement_kind' => FinanceReimbursementKind::Partial->value,
            'reimbursement_expected' => '120,00',
        ])->assertRedirect();

        $reimbursement = FinanceReimbursement::query()->first();
        $this->assertSame(12000, $reimbursement->expected_cents);

        $this->actingAs($admin)->post(route('finance.reimbursements.receive', $reimbursement), [
            'account_id' => $account->id,
            'amount' => '50,00',
            'received_on' => '2026-12-15',
        ])->assertRedirect(route('finance.reimbursements.index'));

        $this->assertSame('partial', $reimbursement->fresh()->status->value);

        $this->actingAs($admin)->post(route('finance.reimbursements.receive', $reimbursement), [
            'account_id' => $account->id,
            'amount' => '70,00',
            'received_on' => '2026-12-18',
        ])->assertRedirect();

        $this->assertSame('received', $reimbursement->fresh()->status->value);

        $balances = app(FinanceBalanceService::class);
        $from = Carbon::parse('2026-12-01', 'America/Sao_Paulo');
        $to = Carbon::parse('2026-12-31', 'America/Sao_Paulo');
        $this->assertSame(0, $balances->monthIncome($admin, $from, $to));
        $this->assertSame(20000, $balances->monthExpense($admin, $from, $to));
        $this->assertSame(-8000, $balances->accountBalance($account->fresh()));
    }

    public function test_opening_the_module_twice_does_not_duplicate_recurrence(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id]);
        FinanceRecurrence::factory()->create([
            'user_id' => $admin->id,
            'account_id' => $account->id,
            'name' => 'Internet',
            'amount_cents' => 12000,
            'due_day' => 10,
            'payment_method' => FinancePaymentMethod::Pix,
            'starts_on' => '2026-01-01',
        ]);

        $this->actingAs($admin)->get(route('finance.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('finance.dashboard'))->assertOk();

        $this->assertSame(1, FinanceTransaction::query()->where('description', 'Internet')->count());
    }

    public function test_transfer_is_excluded_from_income_and_expense(): void
    {
        $admin = User::factory()->admin()->create();
        $from = FinanceAccount::factory()->create(['user_id' => $admin->id, 'name' => 'Origem', 'opening_balance_cents' => 50000]);
        $to = FinanceAccount::factory()->create(['user_id' => $admin->id, 'name' => 'Destino', 'opening_balance_cents' => 0]);

        $this->actingAs($admin)->post(route('finance.accounts.transfer'), [
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => '100,00',
            'occurred_on' => '2026-12-12',
        ])->assertRedirect(route('finance.accounts.index'));

        $balances = app(FinanceBalanceService::class);
        $start = Carbon::parse('2026-12-01', 'America/Sao_Paulo');
        $end = Carbon::parse('2026-12-31', 'America/Sao_Paulo');

        $this->assertSame(0, $balances->monthIncome($admin, $start, $end));
        $this->assertSame(0, $balances->monthExpense($admin, $start, $end));
        $this->assertSame(40000, $balances->accountBalance($from->fresh()));
        $this->assertSame(10000, $balances->accountBalance($to->fresh()));
    }

    public function test_reserve_deposit_and_monthly_goal_progress(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 200000]);

        $this->actingAs($admin)->get(route('finance.reserves.index'))->assertOk();

        $this->actingAs($admin)->post(route('finance.reserves.store'), [
            'name' => 'Emergência',
            'purpose' => 'Reserva',
            'target' => '5.000,00',
            'is_active' => '1',
        ])->assertRedirect(route('finance.reserves.index'));

        $reserve = FinanceReserve::query()->where('name', 'Emergência')->first();

        $this->actingAs($admin)->post(route('finance.reserves.move', $reserve), [
            'type' => 'deposit',
            'account_id' => $account->id,
            'amount' => '1.000,00',
            'occurred_on' => '2026-12-20',
        ])->assertRedirect(route('finance.reserves.index'));

        $this->actingAs($admin)->post(route('finance.reserves.goal'), [
            'name' => 'Meta mensal',
            'monthly_target' => '1.000,00',
        ])->assertRedirect();

        $balances = app(FinanceBalanceService::class);
        $this->assertSame(100000, $balances->reserveBalance($reserve->fresh()));
        $this->assertSame(100000, $balances->accountBalance($account->fresh()));
        $this->assertSame(0, $balances->monthExpense($admin, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')));

        $this->actingAs($admin)->get(route('finance.dashboard'))
            ->assertOk()
            ->assertSee('100%', false);
    }

    public function test_available_balance_ignores_unpaid_card_purchases(): void
    {
        $admin = User::factory()->admin()->create();
        $account = FinanceAccount::factory()->create(['user_id' => $admin->id, 'opening_balance_cents' => 100000]);
        $card = FinanceCard::factory()->create(['user_id' => $admin->id, 'closing_day' => 6, 'due_day' => 13]);

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'income',
            'description' => 'Freelance',
            'amount' => '50,00',
            'occurred_on' => '2026-12-05',
            'payment_method' => 'pix',
            'account_id' => $account->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Mercado',
            'amount' => '20,00',
            'occurred_on' => '2026-12-06',
            'payment_method' => 'debit_card',
            'account_id' => $account->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'description' => 'Compra no crédito',
            'amount' => '30,00',
            'occurred_on' => '2026-12-04',
            'payment_method' => 'credit_card',
            'card_id' => $card->id,
        ])->assertRedirect();

        $this->assertSame(103000, app(FinanceBalanceService::class)->availableBalance($admin));
    }

    public function test_reports_can_be_exported(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('finance.reports.pdf', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk();
        $this->actingAs($admin)->get(route('finance.reports.excel', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk();
    }

    public function test_member_sidebar_does_not_show_financeiro(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('routes.index'))
            ->assertOk()
            ->assertDontSee('Financeiro', false);
    }

    public function test_admin_sidebar_shows_financeiro_separately_from_despesas(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Financeiro', false)
            ->assertSee('Despesas', false);
    }
}
