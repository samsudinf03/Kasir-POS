<?php

use App\Http\Controllers\ReportExportController;
use App\Livewire\Auth\Login;
use App\Livewire\Categories\CategoryIndex;
use App\Livewire\Dashboard\DashboardIndex;
use App\Livewire\Pos\Cashier;
use App\Livewire\Products\ProductIndex;
use App\Livewire\Reports\SalesReport;
use App\Livewire\Settings\StoreSettingIndex;
use App\Livewire\Stock\StockIndex;
use App\Livewire\Transactions\TransactionHistory;
use App\Livewire\Users\UserIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isAdmin()
        ? redirect()->route('dashboard')
        : redirect()->route('pos');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

// Route untuk Admin & Kasir
Route::middleware(['auth', 'role:admin,kasir'])->group(function () {
    Route::get('/pos', Cashier::class)->name('pos');
    Route::get('/transactions', TransactionHistory::class)->name('transactions.index');
    Route::get('/transactions/{transaction}/receipt', [ReportExportController::class, 'receipt'])
        ->name('transactions.receipt');
});

// Route khusus Administrator
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');
    Route::get('/products', ProductIndex::class)->name('products.index');
    Route::get('/categories', CategoryIndex::class)->name('categories.index');
    Route::get('/stock', StockIndex::class)->name('stock.index');
    Route::get('/reports', SalesReport::class)->name('reports.index');
    Route::get('/reports/export/pdf', [ReportExportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export/excel', [ReportExportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/users', UserIndex::class)->name('users.index');
    Route::get('/settings', StoreSettingIndex::class)->name('settings.index');
});
