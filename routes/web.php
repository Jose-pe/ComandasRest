<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\WaiterController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isAdmin()) return redirect()->route('admin.dashboard');
        if ($user->isWaiter()) return redirect()->route('waiter.dashboard');
        if ($user->isCook()) return redirect()->route('kitchen.index');
        if ($user->isBartender()) return redirect()->route('bar.index');
        if ($user->isCashier()) return redirect()->route('cashier.index');
    }
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('quick.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Routes
Route::middleware('auth')->group(function () {

    // ADMIN ROUTES (Admin only)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // Dishes & Menu Management (Carta)
        Route::get('/platos', [AdminController::class, 'dishes'])->name('dishes.index');
        Route::post('/platos', [AdminController::class, 'storeDish'])->name('dishes.store');
        Route::put('/platos/{dish}', [AdminController::class, 'updateDish'])->name('dishes.update');
        Route::patch('/platos/{dish}/toggle', [AdminController::class, 'toggleDish'])->name('dishes.toggle');
        Route::delete('/platos/{dish}', [AdminController::class, 'deleteDish'])->name('dishes.delete');

        // Categories Management
        Route::get('/categorias', [AdminController::class, 'categories'])->name('categories.index');
        Route::post('/categorias', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categorias/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categorias/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');

        // Tables Management (Mesas) & Reservations
        Route::get('/mesas', [AdminController::class, 'tables'])->name('tables.index');
        Route::post('/mesas', [AdminController::class, 'storeTable'])->name('tables.store');
        Route::put('/mesas/{table}', [AdminController::class, 'updateTable'])->name('tables.update');
        Route::delete('/mesas/{table}', [AdminController::class, 'deleteTable'])->name('tables.delete');
        Route::post('/reservas', [AdminController::class, 'storeReservation'])->name('reservations.store');
        Route::patch('/reservas/{reservation}/estado', [AdminController::class, 'updateReservationStatus'])->name('reservations.status');

        // Waiters Management (Legacy shortcut) & Full Staff Management (Mozos, Cocineros, Bartenders, Cajeros)
        Route::get('/mozos', [AdminController::class, 'waiters'])->name('waiters.index');
        Route::post('/mozos', [AdminController::class, 'storeWaiter'])->name('waiters.store');
        Route::put('/mozos/{waiter}', [AdminController::class, 'updateWaiter'])->name('waiters.update');
        Route::delete('/mozos/{waiter}', [AdminController::class, 'deleteWaiter'])->name('waiters.delete');

        Route::get('/personal', [AdminController::class, 'staff'])->name('staff.index');
        Route::post('/personal', [AdminController::class, 'storeStaff'])->name('staff.store');
        Route::put('/personal/{member}', [AdminController::class, 'updateStaff'])->name('staff.update');
        Route::delete('/personal/{member}', [AdminController::class, 'deleteStaff'])->name('staff.delete');

        // Kitchen Traffic Light Rules Configuration (Semáforo de Cocina/Bar)
        Route::get('/configuracion-cocina', [AdminController::class, 'kitchenSettings'])->name('settings.kitchen');
        Route::post('/configuracion-cocina', [AdminController::class, 'updateKitchenSettings'])->name('settings.kitchen.update');

        // All Orders & Excel Export (Global monitoring & Reporte Excel)
        Route::get('/comandas', [AdminController::class, 'orders'])->name('orders.index');
        Route::get('/comandas/exportar-excel', [AdminController::class, 'exportOrdersExcel'])->name('orders.export');

        // Cancellations & Deletions Audit & Authorization Report (Anulaciones reportadas al Administrador)
        Route::get('/anulaciones', [AdminController::class, 'cancellations'])->name('cancellations.index');
        Route::get('/anulaciones/exportar-excel', [AdminController::class, 'exportCancellationsExcel'])->name('cancellations.export');
        Route::post('/anulaciones/{cancellation}/aprobar', [AdminController::class, 'approveCancellation'])->name('cancellations.approve');
        Route::post('/anulaciones/{cancellation}/rechazar', [AdminController::class, 'rejectCancellation'])->name('cancellations.reject');

        // System User Activity / Audit Log (Exclusive to Administrator)
        Route::get('/actividad', [AdminController::class, 'activityLogs'])->name('activity.index');
        Route::get('/actividad/exportar-excel', [AdminController::class, 'exportActivityLogsExcel'])->name('activity.export');

        Route::get('/api/live-data', [AdminController::class, 'apiLiveData'])->name('api.live');
    });

    // WAITER ROUTES (Waiter and Admin)
    Route::middleware('role:waiter,admin')->prefix('mozo')->name('waiter.')->group(function () {
        Route::get('/', [WaiterController::class, 'dashboard'])->name('dashboard');
        Route::get('/api/live-status', [WaiterController::class, 'apiLiveStatus'])->name('api.live');
        Route::get('/mesa/{table}/nueva-comanda', [WaiterController::class, 'createOrder'])->name('orders.create');
        Route::post('/comandas', [WaiterController::class, 'storeOrder'])->name('orders.store');
        Route::get('/mis-comandas', [WaiterController::class, 'myOrders'])->name('my-orders');
        Route::get('/mesa/{table}/cuenta', [WaiterController::class, 'showTableBill'])->name('tables.bill');
        Route::post('/mesa/{table}/cobrar', [WaiterController::class, 'payTableBill'])->name('tables.pay');
        Route::post('/comandas/{order}/cobrar', [WaiterController::class, 'payOrder'])->name('orders.pay');

        // Request deletion of individual dish item & entire order (Pending Admin Authorization + Real-Time Notification)
        Route::delete('/comandas/{order}/items/{item}', [WaiterController::class, 'deleteOrderItem'])->name('orders.items.delete');
        Route::delete('/comandas/{order}', [WaiterController::class, 'deleteOrder'])->name('orders.delete');
        Route::post('/anulaciones/{cancellation}/enterado', [WaiterController::class, 'acknowledgeCancellation'])->name('cancellations.ack');
    });

    // KITCHEN DISPLAY SYSTEM ROUTES (Cook and Admin ONLY - Bar cannot access Kitchen)
    Route::middleware('role:cook,admin')->prefix('cocina')->name('kitchen.')->group(function () {
        Route::get('/', [KitchenController::class, 'index'])->name('index');
        Route::get('/api/orders', [KitchenController::class, 'apiOrders'])->name('api.orders');
        Route::post('/orders/{order}/despachar', [KitchenController::class, 'dispatchOrder'])->name('orders.dispatch');
        Route::post('/orders/{order}/revertir', [KitchenController::class, 'revertOrder'])->name('orders.revert');
    });

    // BAR DISPLAY SYSTEM ROUTES (Bartender and Admin ONLY - Kitchen cannot access Bar)
    Route::middleware('role:bartender,admin')->prefix('bar')->name('bar.')->group(function () {
        Route::get('/', [BarController::class, 'index'])->name('index');
        Route::get('/api/orders', [BarController::class, 'apiOrders'])->name('api.orders');
        Route::post('/orders/{order}/despachar', [BarController::class, 'dispatchOrder'])->name('orders.dispatch');
        Route::post('/orders/{order}/revertir', [BarController::class, 'revertOrder'])->name('orders.revert');
    });

    // CASHIER & DAILY CASH COLLECTIONS MODULE (Cashier and Admin ONLY)
    Route::middleware('role:cashier,admin')->prefix('caja')->name('cashier.')->group(function () {
        Route::get('/', [CashierController::class, 'index'])->name('index');
        Route::get('/api/live', [CashierController::class, 'apiLive'])->name('api.live');
        Route::post('/cobros/{collection}/aceptar', [CashierController::class, 'acceptCollection'])->name('collections.accept');
        Route::get('/cobros/{collection}/ticket-80mm', [CashierController::class, 'printTicket80mm'])->name('collections.print');
        Route::get('/propinas', [CashierController::class, 'tipsReport'])->name('tips');
        Route::post('/pos/{pos}/asignar', [CashierController::class, 'assignPos'])->name('pos.assign');
        Route::get('/reporte-diario/excel', [CashierController::class, 'exportDailyExcel'])->name('report.export');
    });
});
