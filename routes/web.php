<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerGeocodeController;
use App\Http\Controllers\CustomerImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KmlImportController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MapPointController;
use App\Http\Controllers\NearbyController;
use App\Http\Controllers\RoutePlanController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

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
    Route::post('/geocode/batch', [CustomerGeocodeController::class, 'runBatch'])->name('geocode.batch.run');
    Route::post('/customers/{customer}/geocode', [CustomerGeocodeController::class, 'geocodeOne'])->name('customers.geocode');

    if (config('systemcloud.kml_enabled')) {
        Route::get('/map-points', [MapPointController::class, 'index'])->name('map-points.index');
        Route::patch('/map-points/{mapPoint}', [MapPointController::class, 'update'])->name('map-points.update');
        Route::delete('/map-points/{mapPoint}', [MapPointController::class, 'destroy'])->name('map-points.destroy');
        Route::delete('/map-points', [MapPointController::class, 'destroyBySource'])->name('map-points.destroy-by-source');

        Route::get('/imports/kml', [KmlImportController::class, 'create'])->name('imports.kml.create');
        Route::post('/imports/kml', [KmlImportController::class, 'storeFile'])->name('imports.kml.store');
        Route::get('/imports/kml/preview', [KmlImportController::class, 'preview'])->name('imports.kml.preview');
        Route::post('/imports/kml/confirm', [KmlImportController::class, 'confirm'])->name('imports.kml.confirm');
        Route::post('/imports/kml/confirm-batch', [KmlImportController::class, 'confirmBatch'])->name('imports.kml.confirm-batch');
        Route::post('/imports/kml/cancel', [KmlImportController::class, 'cancel'])->name('imports.kml.cancel');
    }

    Route::get('/routes', [RoutePlanController::class, 'index'])->name('routes.index');
    Route::post('/routes', [RoutePlanController::class, 'store'])->name('routes.store');
    Route::post('/routes/{route}/sequence', [RoutePlanController::class, 'updateSequence'])->name('routes.sequence');
    Route::post('/routes/{route}/recalculate', [RoutePlanController::class, 'recalculate'])->name('routes.recalculate');
    Route::delete('/routes/{route}/stops/{stop}', [RoutePlanController::class, 'destroyStop'])->whereNumber('stop')->name('routes.stops.destroy');
    Route::post('/routes/{route}/stops/{stop}/remove', [RoutePlanController::class, 'destroyStop'])->whereNumber('stop')->name('routes.stops.remove');
    Route::post('/routes/{route}/stops/{stop}/complete', [RoutePlanController::class, 'completeStop'])->name('routes.stops.complete');

    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/create', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');
    Route::get('/visits/{visit}/edit', [VisitController::class, 'edit'])->name('visits.edit');
    Route::patch('/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
});
