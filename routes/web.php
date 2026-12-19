<?php

use App\Http\Controllers\CashFlowReportController;
use App\Http\Controllers\CashMovementReportController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductSalesReportController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\SaleAdjustmentController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleHistoryController;
use App\Http\Controllers\StockEntryController;
use App\Http\Controllers\StockLossController;
use App\Services\OfflineUpdateService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
Route::put('/payment-methods', [PaymentMethodController::class, 'update'])->name('payment-methods.update');

Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
Route::put('/sales/{sale}/items/{product}', [SaleController::class, 'updateItem'])->name('sales.items.update');
Route::post('/sales/{sale}/clear', [SaleController::class, 'clear'])->name('sales.clear');
Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
Route::post('/sales/{sale}/finalize', [SaleController::class, 'finalize'])->name('sales.finalize');
Route::get('/sale-history', [SaleHistoryController::class, 'index'])->name('sale-history.index');
Route::get('/sale-adjustments', [SaleAdjustmentController::class, 'index'])->name('sale-adjustments.index');
Route::post('/sale-adjustments/preview', [SaleAdjustmentController::class, 'preview'])->name('sale-adjustments.preview');
Route::post('/sale-adjustments/apply', [SaleAdjustmentController::class, 'apply'])->name('sale-adjustments.apply');
Route::get('/sale-history/{sale}', [SaleHistoryController::class, 'show'])->name('sale-history.show');
Route::post('/sale-history/{sale}/cancel', [SaleHistoryController::class, 'cancelFinalized'])->name('sale-history.cancel');
Route::get('/reports/financial', [FinancialReportController::class, 'index'])->name('reports.financial');
Route::get('/reports/product-sales', [ProductSalesReportController::class, 'index'])->name('reports.product-sales');
Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
Route::get('/receivables/check', fn () => response()->noContent())->name('receivables.check');
Route::put('/receivables/terms', [ReceivableController::class, 'updateTerms'])->name('receivables.terms');
Route::post('/receivables/{id}/settle', [ReceivableController::class, 'settle'])->whereNumber('id')->name('receivables.settle');
Route::post('/receivables/{id}/pending', [ReceivableController::class, 'markPending'])->whereNumber('id')->name('receivables.pending');
Route::post('/receivables/{id}/resume-automatic', [ReceivableController::class, 'resumeAutomatic'])->whereNumber('id')->name('receivables.resume-automatic');
Route::get('/reports/cash-movements', [CashMovementReportController::class, 'index'])->name('reports.cash-movements');
Route::get('/reports/cash-flow', [CashFlowReportController::class, 'index'])->name('reports.cash-flow');
Route::get('/backups', [DatabaseBackupController::class, 'index'])->name('backups.index');
Route::post('/backups', [DatabaseBackupController::class, 'store'])->name('backups.store');
Route::post('/backups/restore', [DatabaseBackupController::class, 'restore'])->name('backups.restore');
Route::get('/backups/{name}/download', [DatabaseBackupController::class, 'download'])->name('backups.download');
Route::get('/cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
Route::post('/cash-sessions', [CashSessionController::class, 'store'])->name('cash-sessions.store');
Route::post('/cash-sessions/{id}/close', [CashSessionController::class, 'close'])->whereNumber('id')->name('cash-sessions.close');
Route::post('/cash-sessions/{id}/movements', [CashSessionController::class, 'addMovement'])->whereNumber('id')->name('cash-sessions.movements.store');
Route::post('/cash-sessions/{id}/movements/{movementId}/reverse', [CashSessionController::class, 'reverseMovement'])->whereNumber(['id', 'movementId'])->name('cash-sessions.movements.reverse');
Route::get('/cash-sessions/{id}', [CashSessionController::class, 'show'])->whereNumber('id')->name('cash-sessions.show');
Route::get('/cash-sessions/{id}/pdf', [CashSessionController::class, 'pdf'])->whereNumber('id')->name('cash-sessions.pdf');

Route::resource('products', ProductController::class)->only(['index', 'create', 'store', 'edit', 'update']);
Route::resource('expenses', ExpenseController::class)->only(['index', 'create', 'store', 'edit', 'update']);
Route::post('/expenses/{expense}/settle', [ExpenseController::class, 'settle'])->name('expenses.settle');
Route::post('/expenses/{expense}/payments/{payment}/undo', [ExpenseController::class, 'undoSettlement'])->whereNumber('payment')->name('expenses.payments.undo');
Route::put('/expenses/{expense}/payments/{payment}', [ExpenseController::class, 'correctSettlement'])->whereNumber('payment')->name('expenses.payments.correct');
Route::post('/expenses/{expense}/payments/{payment}/restore', [ExpenseController::class, 'restoreSettlement'])->whereNumber('payment')->name('expenses.payments.restore');
Route::get('/products/{product}/stock-entries', [StockEntryController::class, 'index'])->name('stock-entries.index');
Route::get('/products/{product}/stock-entries/create', [StockEntryController::class, 'create'])->name('stock-entries.create');
Route::get('/products/{product}/stock-entries/{entry}/edit', [StockEntryController::class, 'edit'])->whereNumber('entry')->name('stock-entries.edit');
Route::put('/products/{product}/stock-entries/{entry}', [StockEntryController::class, 'update'])->whereNumber('entry')->name('stock-entries.update');
Route::post('/products/{product}/stock-entries', [StockEntryController::class, 'store'])->name('stock-entries.store');
Route::get('/products/{product}/stock-losses/create', [StockLossController::class, 'create'])->name('stock-losses.create');
Route::post('/products/{product}/stock-losses', [StockLossController::class, 'store'])->name('stock-losses.store');
Route::post('/products/{product}/stock-losses/{loss}/correct', [StockLossController::class, 'correct'])->whereNumber('loss')->name('stock-losses.correct');

Route::get('/updates', function (OfflineUpdateService $updates) {
    return view('updates', ['version' => $updates->version(), 'trustedKeyInstalled' => is_file($updates->publicKeyPath())]);
})->name('updates.index');
