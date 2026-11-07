<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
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

        // All Orders (Global monitoring)
        Route::get('/comandas', [AdminController::class, 'orders'])->name('orders.index');
    });

    // WAITER ROUTES (Waiter and Admin)
    Route::middleware('role:waiter,admin')->prefix('mozo')->name('waiter.')->group(function () {
        Route::get('/', [WaiterController::class, 'dashboard'])->name('dashboard');
        Route::get('/mesa/{table}/nueva-comanda', [WaiterController::class, 'createOrder'])->name('orders.create');
        Route::post('/comandas', [WaiterController::class, 'storeOrder'])->name('orders.store');
        Route::get('/mis-comandas', [WaiterController::class, 'myOrders'])->name('my-orders');
        Route::patch('/comandas/{order}/entregar', [WaiterController::class, 'markDelivered'])->name('orders.deliver');
    });

    // KITCHEN DISPLAY SYSTEM ROUTES (Cook and Admin)
    Route::middleware('role:cook,admin')->prefix('cocina')->name('kitchen.')->group(function () {
        Route::get('/', [KitchenController::class, 'index'])->name('index');
        Route::get('/api/orders', [KitchenController::class, 'apiOrders'])->name('api.orders');
        Route::post('/orders/{order}/despachar', [KitchenController::class, 'dispatchOrder'])->name('orders.dispatch');
        Route::post('/orders/{order}/revertir', [KitchenController::class, 'revertOrder'])->name('orders.revert');
    });
});
