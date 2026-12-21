<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerGeocodeController;
use App\Http\Controllers\CustomerImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseReportController;
use App\Http\Controllers\Finance\FinanceAccountController;
use App\Http\Controllers\Finance\FinanceCardController;
use App\Http\Controllers\Finance\FinanceCategoryController;
use App\Http\Controllers\Finance\FinanceDashboardController;
use App\Http\Controllers\Finance\FinanceInvoiceController;
use App\Http\Controllers\Finance\FinanceRecurrenceController;
use App\Http\Controllers\Finance\FinanceReimbursementController;
use App\Http\Controllers\Finance\FinanceReportController;
use App\Http\Controllers\Finance\FinanceReserveController;
use App\Http\Controllers\Finance\FinanceSalaryPlanController;
use App\Http\Controllers\Finance\FinanceTransactionController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NearbyController;
use App\Http\Controllers\RoutePlanController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();

    return redirect()->route($user->isAdmin() ? 'dashboard' : 'routes.index');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/routes', [RoutePlanController::class, 'index'])->name('routes.index');
    Route::post('/routes', [RoutePlanController::class, 'store'])->name('routes.store');
    Route::post('/routes/{route}/sequence', [RoutePlanController::class, 'updateSequence'])->name('routes.sequence');
    Route::post('/routes/{route}/recalculate', [RoutePlanController::class, 'recalculate'])->name('routes.recalculate');
    Route::delete('/routes/{route}/stops/{stop}', [RoutePlanController::class, 'destroyStop'])->whereNumber('stop')->name('routes.stops.destroy');
    Route::post('/routes/{route}/stops/{stop}/remove', [RoutePlanController::class, 'destroyStop'])->whereNumber('stop')->name('routes.stops.remove');
    Route::post('/routes/{route}/stops/{stop}/complete', [RoutePlanController::class, 'completeStop'])->name('routes.stops.complete');

    Route::get('/expenses/{expense}/pdf', [ExpenseReportController::class, 'pdf'])->name('expenses.pdf');
    Route::resource('expenses', ExpenseReportController::class)->except(['show']);

    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/export/ids', [VisitController::class, 'exportIds'])->name('visits.export.ids');
    Route::post('/visits/export/excel', [VisitController::class, 'exportExcel'])->name('visits.export.excel');
    Route::post('/visits/export/pdf', [VisitController::class, 'exportPdf'])->name('visits.export.pdf');

    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/customers/import', [CustomerImportController::class, 'create'])->name('imports.excel.create');
        Route::post('/customers/import', [CustomerImportController::class, 'storeFile'])->name('imports.excel.store');
        Route::get('/customers/import/sheet', [CustomerImportController::class, 'sheet'])->name('imports.excel.sheet');
        Route::post('/customers/import/sheet', [CustomerImportController::class, 'storeSheet'])->name('imports.excel.sheet.store');
        Route::get('/customers/import/mapping', [CustomerImportController::class, 'mapping'])->name('imports.excel.mapping');
        Route::post('/customers/import/mapping', [CustomerImportController::class, 'storeMapping'])->name('imports.excel.mapping.store');
        Route::get('/customers/import/preview', [CustomerImportController::class, 'preview'])->name('imports.excel.preview');
        Route::post('/customers/import/confirm', [CustomerImportController::class, 'confirm'])->name('imports.excel.confirm');
        Route::post('/customers/import/cancel', [CustomerImportController::class, 'cancel'])->name('imports.excel.cancel');

        Route::resource('customers', CustomerController::class);

        Route::get('/map', [MapController::class, 'index'])->name('map.index');
        Route::get('/map/customers', [MapController::class, 'customers'])->name('map.customers');
        Route::get('/nearby', [NearbyController::class, 'index'])->name('nearby.index');

        Route::get('/geocode/batch', [CustomerGeocodeController::class, 'batch'])->name('geocode.batch');
        Route::get('/geocode/status', [CustomerGeocodeController::class, 'status'])->name('geocode.status');
        Route::post('/geocode/start', [CustomerGeocodeController::class, 'start'])->name('geocode.start');
        Route::post('/geocode/reprocess-pending', [CustomerGeocodeController::class, 'reprocessPending'])->name('geocode.reprocess');
        Route::post('/geocode/batch', [CustomerGeocodeController::class, 'runBatch'])->name('geocode.batch.run');
        Route::post('/customers/{customer}/geocode', [CustomerGeocodeController::class, 'geocodeOne'])->name('customers.geocode');

        Route::get('/visits/customers/search', [VisitController::class, 'searchCustomers'])->name('visits.customers.search');
        Route::get('/visits/customers/{customer}/json', [VisitController::class, 'customerJson'])->name('visits.customers.json');
        Route::get('/visits/create', [VisitController::class, 'create'])->name('visits.create');
        Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');
        Route::get('/visits/{visit}/edit', [VisitController::class, 'edit'])->whereNumber('visit')->name('visits.edit');
        Route::patch('/visits/{visit}', [VisitController::class, 'update'])->whereNumber('visit')->name('visits.update');
        Route::delete('/visits/{visit}', [VisitController::class, 'destroy'])->whereNumber('visit')->name('visits.destroy');

        Route::post('/settings/users', [UserController::class, 'store'])->name('settings.users.store');
        Route::patch('/settings/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
        Route::delete('/settings/users/{user}', [UserController::class, 'destroy'])->name('settings.users.destroy');

        Route::prefix('financeiro')->name('finance.')->group(function () {
            Route::get('/', FinanceDashboardController::class)->name('dashboard');

            Route::get('/movimentacoes', [FinanceTransactionController::class, 'index'])->name('transactions.index');
            Route::get('/movimentacoes/nova', [FinanceTransactionController::class, 'create'])->name('transactions.create');
            Route::post('/movimentacoes', [FinanceTransactionController::class, 'store'])->name('transactions.store');
            Route::get('/movimentacoes/{transaction}', [FinanceTransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
            Route::get('/movimentacoes/{transaction}/editar', [FinanceTransactionController::class, 'edit'])->whereNumber('transaction')->name('transactions.edit');
            Route::patch('/movimentacoes/{transaction}', [FinanceTransactionController::class, 'update'])->whereNumber('transaction')->name('transactions.update');
            Route::delete('/movimentacoes/{transaction}', [FinanceTransactionController::class, 'destroy'])->whereNumber('transaction')->name('transactions.destroy');

            Route::get('/contas', [FinanceAccountController::class, 'index'])->name('accounts.index');
            Route::get('/contas/nova', [FinanceAccountController::class, 'create'])->name('accounts.create');
            Route::post('/contas', [FinanceAccountController::class, 'store'])->name('accounts.store');
            Route::post('/contas/transferir', [FinanceAccountController::class, 'transfer'])->name('accounts.transfer');
            Route::get('/contas/{account}/editar', [FinanceAccountController::class, 'edit'])->whereNumber('account')->name('accounts.edit');
            Route::patch('/contas/{account}', [FinanceAccountController::class, 'update'])->whereNumber('account')->name('accounts.update');
            Route::delete('/contas/{account}', [FinanceAccountController::class, 'destroy'])->whereNumber('account')->name('accounts.destroy');

            Route::get('/cartoes', [FinanceCardController::class, 'index'])->name('cards.index');
            Route::get('/cartoes/novo', [FinanceCardController::class, 'create'])->name('cards.create');
            Route::post('/cartoes', [FinanceCardController::class, 'store'])->name('cards.store');
            Route::get('/cartoes/{card}', [FinanceCardController::class, 'show'])->whereNumber('card')->name('cards.show');
            Route::get('/cartoes/{card}/editar', [FinanceCardController::class, 'edit'])->whereNumber('card')->name('cards.edit');
            Route::patch('/cartoes/{card}', [FinanceCardController::class, 'update'])->whereNumber('card')->name('cards.update');
            Route::delete('/cartoes/{card}', [FinanceCardController::class, 'destroy'])->whereNumber('card')->name('cards.destroy');

            Route::get('/faturas/{invoice}', [FinanceInvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
            Route::post('/faturas/{invoice}/pagar', [FinanceInvoiceController::class, 'pay'])->whereNumber('invoice')->name('invoices.pay');

            Route::get('/receitas', [FinanceSalaryPlanController::class, 'index'])->name('salary.index');
            Route::get('/receitas/nova', [FinanceSalaryPlanController::class, 'create'])->name('salary.create');
            Route::post('/receitas', [FinanceSalaryPlanController::class, 'store'])->name('salary.store');
            Route::get('/receitas/{salary}/editar', [FinanceSalaryPlanController::class, 'edit'])->whereNumber('salary')->name('salary.edit');
            Route::patch('/receitas/{salary}', [FinanceSalaryPlanController::class, 'update'])->whereNumber('salary')->name('salary.update');
            Route::delete('/receitas/{salary}', [FinanceSalaryPlanController::class, 'destroy'])->whereNumber('salary')->name('salary.destroy');

            Route::get('/recorrencias', [FinanceRecurrenceController::class, 'index'])->name('recurrences.index');
            Route::get('/recorrencias/nova', [FinanceRecurrenceController::class, 'create'])->name('recurrences.create');
            Route::post('/recorrencias', [FinanceRecurrenceController::class, 'store'])->name('recurrences.store');
            Route::get('/recorrencias/{recurrence}/editar', [FinanceRecurrenceController::class, 'edit'])->whereNumber('recurrence')->name('recurrences.edit');
            Route::patch('/recorrencias/{recurrence}', [FinanceRecurrenceController::class, 'update'])->whereNumber('recurrence')->name('recurrences.update');
            Route::delete('/recorrencias/{recurrence}', [FinanceRecurrenceController::class, 'destroy'])->whereNumber('recurrence')->name('recurrences.destroy');

            Route::get('/reembolsos', [FinanceReimbursementController::class, 'index'])->name('reimbursements.index');
            Route::post('/reembolsos/{reimbursement}/receber', [FinanceReimbursementController::class, 'receive'])->whereNumber('reimbursement')->name('reimbursements.receive');
            Route::post('/reembolsos/{reimbursement}/anexo', [FinanceReimbursementController::class, 'attach'])->whereNumber('reimbursement')->name('reimbursements.attach');
            Route::get('/reembolsos/{reimbursement}/anexo', [FinanceReimbursementController::class, 'download'])->whereNumber('reimbursement')->name('reimbursements.download');

            Route::get('/reservas', [FinanceReserveController::class, 'index'])->name('reserves.index');
            Route::post('/reservas', [FinanceReserveController::class, 'store'])->name('reserves.store');
            Route::post('/reservas/meta', [FinanceReserveController::class, 'updateGoal'])->name('reserves.goal');
            Route::post('/reservas/{reserve}/movimentar', [FinanceReserveController::class, 'move'])->whereNumber('reserve')->name('reserves.move');

            Route::get('/relatorios', [FinanceReportController::class, 'index'])->name('reports.index');
            Route::get('/relatorios/pdf', [FinanceReportController::class, 'pdf'])->name('reports.pdf');
            Route::get('/relatorios/excel', [FinanceReportController::class, 'excel'])->name('reports.excel');

            Route::get('/categorias', [FinanceCategoryController::class, 'index'])->name('categories.index');
            Route::post('/categorias', [FinanceCategoryController::class, 'store'])->name('categories.store');
        });
    });

    Route::get('/visits/{visit}', [VisitController::class, 'show'])->whereNumber('visit')->name('visits.show');
    Route::patch('/visits/{visit}/comment', [VisitController::class, 'comment'])->whereNumber('visit')->name('visits.comment');
});
