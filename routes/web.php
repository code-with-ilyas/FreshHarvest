<?php

use App\Http\Controllers\Admin\CashbookController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\WastageController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FreshHarvest — foundation routes
|--------------------------------------------------------------------------
|
| Public registration is closed: staff accounts are created by an admin
| from the Users page. Fruit shop modules add their routes here when they
| are built per the project prompt.
|
*/

Route::view('/', 'home')->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:dashboard.view'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])
            ->middleware('can:settings.view')
            ->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])
            ->middleware('can:settings.update')
            ->name('settings.update');

        // Phase 3: Categories + Products (products.* permissions cover both)
        Route::get('/categories', [CategoryController::class, 'index'])->middleware('can:products.view')->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->middleware('can:products.create')->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->middleware('can:products.create')->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->middleware('can:products.update')->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->middleware('can:products.update')->name('categories.update');
        Route::patch('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->middleware('can:products.update')->name('categories.toggle-active');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->middleware('can:products.delete')->name('categories.destroy');

        Route::get('/products', [ProductController::class, 'index'])->middleware('can:products.view')->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->middleware('can:products.create')->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->middleware('can:products.create')->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('can:products.update')->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('can:products.update')->name('products.update');
        Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])->middleware('can:products.update')->name('products.toggle-active');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('can:products.delete')->name('products.destroy');

        // Phase 4: Suppliers + Purchases
        Route::get('/suppliers', [SupplierController::class, 'index'])->middleware('can:suppliers.view')->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->middleware('can:suppliers.create')->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->middleware('can:suppliers.create')->name('suppliers.store');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->middleware('can:suppliers.view')->name('suppliers.show');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('can:suppliers.update')->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('can:suppliers.update')->name('suppliers.update');
        Route::patch('/suppliers/{supplier}/toggle-active', [SupplierController::class, 'toggleActive'])->middleware('can:suppliers.update')->name('suppliers.toggle-active');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->middleware('can:suppliers.delete')->name('suppliers.destroy');
        Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'storePayment'])->middleware('can:suppliers.update')->name('suppliers.payments.store');

        Route::get('/purchases', [PurchaseController::class, 'index'])->middleware('can:purchases.view')->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->middleware('can:purchases.create')->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->middleware('can:purchases.create')->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->middleware('can:purchases.view')->name('purchases.show');
        Route::get('/purchases/{purchase}/print', [PurchaseController::class, 'print'])->middleware('can:purchases.view')->name('purchases.print');
        Route::post('/purchases/{purchase}/returns', [PurchaseController::class, 'storeReturn'])->middleware('can:purchases.update')->name('purchases.returns.store');

        // Phase 5: Inventory, Batches, Wastage

        Route::get('/pos', [SalesController::class, 'pos'])->middleware('can:sales.create')->name('pos.index');
        Route::post('/pos/sales', [SalesController::class, 'store'])->middleware('can:sales.create')->name('pos.store');
        Route::get('/pos/barcode/{code}', [SalesController::class, 'barcode'])->middleware('can:sales.create')->name('pos.barcode');
        Route::post('/pos/customers', [SalesController::class, 'quickCustomer'])->middleware('can:sales.create')->name('pos.customers.store');
        Route::get('/sales', [SalesController::class, 'index'])->middleware('can:sales.view')->name('sales.index');
        Route::get('/sales/{sale}', [SalesController::class, 'show'])->middleware('can:sales.view')->name('sales.show');
        Route::get('/sales/{sale}/print', [SalesController::class, 'print'])->middleware('can:sales.view')->name('sales.print');
        Route::post('/sales/{sale}/returns', [SalesController::class, 'storeReturn'])->middleware('can:sales.update')->name('sales.returns.store');

        // Phase 7: Customers + Payments
        Route::get('/customers', [CustomerController::class, 'index'])->middleware('can:customers.view')->name('customers.index');
        Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('can:customers.create')->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->middleware('can:customers.create')->name('customers.store');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('can:customers.view')->name('customers.show');
        Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement'])->middleware('can:customers.view')->name('customers.statement');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->middleware('can:customers.update')->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('can:customers.update')->name('customers.update');
        Route::patch('/customers/{customer}/toggle-active', [CustomerController::class, 'toggleActive'])->middleware('can:customers.update')->name('customers.toggle-active');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->middleware('can:customers.delete')->name('customers.destroy');
        Route::post('/customers/{customer}/payments', [CustomerController::class, 'storePayment'])->middleware('can:payments.create')->name('customers.payments.store');

        Route::get('/inventory', [InventoryController::class, 'index'])->middleware('can:inventory.view')->name('inventory.index');
        Route::get('/inventory/batches', [InventoryController::class, 'batches'])->middleware('can:inventory.view')->name('inventory.batches');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->middleware('can:inventory.view')->name('inventory.movements');
        Route::get('/inventory/adjust', [InventoryController::class, 'adjustForm'])->middleware('can:inventory.update')->name('inventory.adjust');
        Route::post('/inventory/adjust', [InventoryController::class, 'storeAdjustment'])->middleware('can:inventory.update')->name('inventory.adjust.store');
        Route::post('/inventory/count', [InventoryController::class, 'storeCount'])->middleware('can:inventory.update')->name('inventory.count.store');
        Route::get('/inventory/products/{product}/ledger', [InventoryController::class, 'ledger'])->middleware('can:inventory.view')->name('inventory.ledger');

        Route::get('/wastage', [WastageController::class, 'index'])->middleware('can:wastage.view')->name('wastage.index');
        Route::get('/wastage/create', [WastageController::class, 'create'])->middleware('can:wastage.create')->name('wastage.create');
        Route::post('/wastage', [WastageController::class, 'store'])->middleware('can:wastage.create')->name('wastage.store');

        // Phase 8: Expenses + Daily Cashbook
        Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('can:expenses.view')->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->middleware('can:expenses.create')->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('can:expenses.create')->name('expenses.store');
        Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->middleware('can:expenses.update')->name('expenses.edit');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->middleware('can:expenses.update')->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('can:expenses.delete')->name('expenses.destroy');
        Route::get('/expense-categories', [ExpenseController::class, 'categories'])->middleware('can:expenses.view')->name('expense-categories.index');
        Route::post('/expense-categories', [ExpenseController::class, 'storeCategory'])->middleware('can:expenses.create')->name('expense-categories.store');
        Route::put('/expense-categories/{category}', [ExpenseController::class, 'updateCategory'])->middleware('can:expenses.update')->name('expense-categories.update');
        Route::patch('/expense-categories/{category}/toggle-active', [ExpenseController::class, 'toggleCategory'])->middleware('can:expenses.update')->name('expense-categories.toggle-active');
        Route::delete('/expense-categories/{category}', [ExpenseController::class, 'destroyCategory'])->middleware('can:expenses.delete')->name('expense-categories.destroy');

        Route::get('/cashbook', [CashbookController::class, 'index'])->middleware('can:reports.view')->name('cashbook.index');
        Route::get('/cashbook/print', [CashbookController::class, 'print'])->middleware('can:reports.view')->name('cashbook.print');
        Route::post('/cashbook/reconciliation', [CashbookController::class, 'storeReconciliation'])->middleware('can:expenses.update')->name('cashbook.reconciliation.store');
        Route::post('/cashbook/opening', [CashbookController::class, 'updateOpening'])->middleware('can:expenses.update')->name('cashbook.opening.update');

        // Phase 9: Employees, attendance, salaries
        Route::get('/employees', [EmployeeController::class, 'index'])->middleware('can:employees.view')->name('employees.index');
        Route::get('/employees/create', [EmployeeController::class, 'create'])->middleware('can:employees.create')->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('can:employees.create')->name('employees.store');
        Route::get('/employees/attendance', [EmployeeController::class, 'attendance'])->middleware('can:employees.view')->name('employees.attendance');
        Route::post('/employees/attendance', [EmployeeController::class, 'storeAttendance'])->middleware('can:employees.update')->name('employees.attendance.store');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->middleware('can:employees.view')->name('employees.show');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->middleware('can:employees.update')->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->middleware('can:employees.update')->name('employees.update');
        Route::patch('/employees/{employee}/toggle-active', [EmployeeController::class, 'toggleActive'])->middleware('can:employees.update')->name('employees.toggle-active');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->middleware('can:employees.delete')->name('employees.destroy');
        Route::post('/employees/{employee}/advances', [EmployeeController::class, 'storeAdvance'])->middleware('can:employees.update')->name('employees.advances.store');
        Route::post('/employees/{employee}/salaries', [EmployeeController::class, 'storeSalary'])->middleware('can:employees.update')->name('employees.salaries.store');

        // Phase 10: Reports + backup/restore (Super Admin only)
        Route::get('/reports', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
        Route::get('/reports/category-daily', [ReportController::class, 'categoryDaily'])->middleware('can:reports.view')->name('reports.category-daily');
        Route::get('/reports/category-daily/print', [ReportController::class, 'categoryDailyPrint'])->middleware('can:reports.view')->name('reports.category-daily.print');
        Route::get('/reports/print', [ReportController::class, 'print'])->middleware('can:reports.view')->name('reports.print');
        Route::get('/reports/export', [ReportController::class, 'export'])->middleware('can:reports.export')->name('reports.export');
        Route::get('/backup', [BackupController::class, 'index'])->middleware('can:settings.update')->name('backup.index');
        Route::get('/backup/download', [BackupController::class, 'download'])->middleware('can:settings.update')->name('backup.download');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->middleware('can:settings.update')->name('backup.restore');

        // Phase 11: Activity log / audit trail
        Route::get('/activity-log', [ActivityLogController::class, 'index'])->middleware('can:settings.view')->name('activity.index');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('can:users.view')
            ->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])
            ->middleware('can:users.create')
            ->name('users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('can:users.create')
            ->name('users.store');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
            ->middleware('can:users.update')
            ->name('users.toggle-active');
    });
});

require __DIR__.'/auth.php';
