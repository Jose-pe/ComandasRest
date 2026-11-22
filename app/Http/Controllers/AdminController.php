<?php

namespace App\Http\Controllers;

use App\Models\CancellationLog;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\RestaurantSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today();
        $settings = RestaurantSetting::getSettings();

        $stats = [
            'total_orders_today' => Order::whereDate('created_at', $today)->count(),
            'cooking_orders' => Order::where('status', Order::STATUS_COOKING)->count(),
            'ready_orders' => Order::where('status', Order::STATUS_READY)->count(),
            'paid_orders' => Order::where('status', Order::STATUS_PAID)->whereDate('updated_at', $today)->count(),
            'active_orders' => Order::whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])->count(),
            'revenue_today' => Order::whereDate('created_at', $today)->sum('total'),
            'total_dishes' => Dish::count(),
            'available_dishes' => Dish::where('is_available', true)->count(),
            'total_tables' => DiningTable::count(),
            'occupied_tables' => DiningTable::where('status', 'occupied')->count(),
            'total_waiters' => User::where('role', 'waiter')->count(),
            'cancellations_count' => CancellationLog::count(),
            'cancellations_amount' => CancellationLog::sum('amount'),
        ];

        // Top 5 dishes
        $topDishes = Dish::withCount(['orderItems as orders_count' => function ($query) {
            $query->selectRaw('COALESCE(SUM(quantity), 0)');
        }])->orderByDesc('orders_count')->take(5)->get();

        // Recent orders
        $recentOrders = Order::with(['user', 'items.dish', 'table'])
            ->latest()
            ->take(8)
            ->get();

        // Recent cancellations / deletions reported to Admin
        $recentCancellations = CancellationLog::latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'topDishes', 'recentOrders', 'recentCancellations', 'settings'));
    }

    public function dishes(Request $request)
    {
        $categories = Category::withCount('dishes')->orderBy('sort_order')->get();

        $query = Dish::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $dishes = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.dishes.index', compact('dishes', 'categories'));
    }

    public function storeDish(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.01',
            'estimated_minutes' => 'required|integer|min:1|max:180',
            'is_available' => 'sometimes|boolean',
        ]);

        $validated['is_available'] = $request->has('is_available');

        Dish::create($validated);

        return redirect()->route('admin.dishes.index')
            ->with('success', '¡Plato agregado a la carta exitosamente!');
    }

    public function updateDish(Request $request, Dish $dish)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.01',
            'estimated_minutes' => 'required|integer|min:1|max:180',
            'is_available' => 'sometimes|boolean',
        ]);

        $validated['is_available'] = $request->has('is_available');

        $dish->update($validated);

        return redirect()->route('admin.dishes.index')
            ->with('success', '¡Plato actualizado correctamente!');
    }

    public function toggleDish(Dish $dish)
    {
        $dish->is_available = ! $dish->is_available;
        $dish->save();

        $statusText = $dish->is_available ? 'habilitado' : 'deshabilitado/agotado';

        return back()->with('success', "Plato '{$dish->name}' {$statusText}.");
    }

    public function deleteDish(Dish $dish)
    {
        $name = $dish->name;
        $dish->delete();

        return redirect()->route('admin.dishes.index')
            ->with('success', "Plato '{$name}' eliminado de la carta.");
    }

    public function categories()
    {
        $categories = Category::withCount('dishes')->orderBy('sort_order')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'destination' => 'nullable|in:kitchen,bar',
            'sort_order' => 'required|integer|min:0',
        ]);

        $validated['destination'] = Category::detectDestinationFromName(
            $validated['name'],
            $validated['destination'] ?? null
        );
        $validated['is_active'] = true;

        Category::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Categoría creada exitosamente.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'destination' => 'nullable|in:kitchen,bar',
            'sort_order' => 'required|integer|min:0',
        ]);

        $validated['destination'] = Category::detectDestinationFromName(
            $validated['name'],
            $validated['destination'] ?? null
        );

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function deleteCategory(Category $category)
    {
        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Categoría '{$name}' eliminada.");
    }

    // -------------------------------------------------------------
    // MESAS (DINING TABLES) MANAGEMENT
    // -------------------------------------------------------------
    public function tables()
    {
        $tables = DiningTable::with(['activeOrder.user', 'orders' => function ($q) {
            $q->latest()->take(5);
        }])->get();

        return view('admin.tables.index', compact('tables'));
    }

    public function storeTable(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:50|unique:dining_tables,table_number',
            'capacity' => 'required|integer|min:1|max:50',
        ]);

        $validated['status'] = 'available';

        DiningTable::create($validated);

        return redirect()->route('admin.tables.index')
            ->with('success', "Mesa '{$validated['table_number']}' creada exitosamente.");
    }

    public function updateTable(Request $request, DiningTable $table)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:50|unique:dining_tables,table_number,' . $table->id,
            'capacity' => 'required|integer|min:1|max:50',
            'status' => 'required|in:available,occupied',
        ]);

        $table->update($validated);

        return redirect()->route('admin.tables.index')
            ->with('success', "Mesa '{$table->table_number}' actualizada correctamente.");
    }

    public function deleteTable(DiningTable $table)
    {
        if ($table->status === 'occupied' || $table->activeOrder()->exists()) {
            return back()->with('error', "No se puede eliminar la mesa '{$table->table_number}' porque tiene una comanda activa.");
        }

        $tableName = $table->table_number;
        $table->delete();

        return redirect()->route('admin.tables.index')
            ->with('success', "Mesa '{$tableName}' eliminada.");
    }

    // -------------------------------------------------------------
    // MOZOS (WAITERS) MANAGEMENT
    // -------------------------------------------------------------
    public function waiters()
    {
        $waiters = User::where('role', 'waiter')
            ->withCount(['orders', 'orders as active_orders_count' => function ($q) {
                $q->whereIn('status', ['pending', 'cooking', 'ready']);
            }])
            ->withSum('orders as total_sales', 'total')
            ->get();

        return view('admin.waiters.index', compact('waiters'));
    }

    public function storeWaiter(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'waiter',
        ]);

        return redirect()->route('admin.waiters.index')
            ->with('success', "Mozo '{$validated['name']}' registrado exitosamente.");
    }

    public function updateWaiter(Request $request, User $waiter)
    {
        if (! $waiter->isWaiter()) {
            abort(403, 'Solo se pueden editar usuarios con rol de mozo.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $waiter->id,
            'password' => 'nullable|string|min:6',
        ]);

        $waiter->name = $validated['name'];
        $waiter->email = $validated['email'];

        if (! empty($validated['password'])) {
            $waiter->password = Hash::make($validated['password']);
        }

        $waiter->save();

        return redirect()->route('admin.waiters.index')
            ->with('success', "Datos del mozo '{$waiter->name}' actualizados correctamente.");
    }

    public function deleteWaiter(User $waiter)
    {
        if (! $waiter->isWaiter()) {
            abort(403, 'Solo se pueden eliminar usuarios con rol de mozo.');
        }

        $activeOrdersCount = $waiter->orders()->whereIn('status', ['pending', 'cooking', 'ready'])->count();
        if ($activeOrdersCount > 0) {
            return back()->with('error', "No se puede eliminar a '{$waiter->name}' porque tiene {$activeOrdersCount} comanda(s) activas.");
        }

        $name = $waiter->name;
        $waiter->delete();

        return redirect()->route('admin.waiters.index')
            ->with('success', "Mozo '{$name}' eliminado del sistema.");
    }

    // -------------------------------------------------------------
    // REGLAS DE SEMÁFORO DE COCINA (KITCHEN SETTINGS)
    // -------------------------------------------------------------
    public function kitchenSettings()
    {
        $settings = RestaurantSetting::getSettings();
        return view('admin.settings.kitchen', compact('settings'));
    }

    public function updateKitchenSettings(Request $request)
    {
        $validated = $request->validate([
            'restaurant_name' => 'required|string|max:100',
            'timer_yellow_minutes' => 'required|integer|min:1|max:120',
            'timer_red_minutes' => 'required|integer|gt:timer_yellow_minutes|max:240',
        ], [
            'timer_red_minutes.gt' => 'El tiempo de alerta roja (urgente) debe ser mayor que el tiempo de alerta amarilla.',
        ]);

        $settings = RestaurantSetting::getSettings();
        $settings->update($validated);

        return redirect()->route('admin.settings.kitchen')
            ->with('success', '¡Reglas del semáforo de cocina actualizadas correctamente!');
    }

    // -------------------------------------------------------------
    // ORDERS AUDIT & EXCEL REPORT
    // -------------------------------------------------------------
    public function orders(Request $request)
    {
        $query = Order::with(['user', 'items.dish', 'table']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('waiter_id')) {
            $query->where('user_id', $request->waiter_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();
        $waiters = User::where('role', 'waiter')->get();

        return view('admin.orders.index', compact('orders', 'waiters'));
    }

    /**
     * Requirement: "sacar un reporte en excel de todas las atenciones"
     * Generates an Excel-compatible CSV with UTF-8 BOM so Excel opens it with full formatting & encoding.
     */
    public function exportOrdersExcel(Request $request): StreamedResponse
    {
        $query = Order::with(['user', 'items.dish', 'table']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('waiter_id')) {
            $query->where('user_id', $request->waiter_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->latest()->get();
        $filename = 'Reporte_Atenciones_Comandas_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($orders) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel automatically recognizes encoding and special characters (tildes, ñ)
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Column Headers
            fputcsv($handle, [
                'ID Comanda',
                'N° Pedido',
                'Fecha',
                'Hora de Pedido',
                'Mesa',
                'Mozo Responsable',
                'Platos y Cantidades',
                'Notas Especiales',
                'Tiempo de Preparación (Minutos)',
                'Semáforo Cocina',
                'Hora de Despacho',
                'Hora de Cobro',
                'Total ($)',
                'Estado Actual',
            ], ';');

            foreach ($orders as $order) {
                // Summary of dishes
                $dishesSummary = $order->items->map(function ($item) {
                    $note = $item->notes ? " ({$item->notes})" : '';
                    return "{$item->quantity}x {$item->dish_name}{$note}";
                })->join(' | ');

                $statusLabel = match ($order->status) {
                    Order::STATUS_COOKING => 'En curso / En Cocina',
                    Order::STATUS_READY => 'Lista para servir',
                    Order::STATUS_PAID => 'Cobrada',
                    default => $order->status_label,
                };

                $timerLabel = match ($order->timer_status) {
                    'white' => 'Blanco (Normal)',
                    'yellow' => 'Amarillo (Alerta)',
                    'red' => 'Rojo (Urgente)',
                    default => 'Normal',
                };

                fputcsv($handle, [
                    $order->id,
                    $order->order_number,
                    $order->created_at->format('Y-m-d'),
                    $order->created_at->format('H:i:s'),
                    $order->table_name,
                    $order->user ? $order->user->name : 'N/A',
                    $dishesSummary,
                    $order->notes ?: 'Sin notas',
                    $order->elapsed_minutes,
                    $timerLabel,
                    $order->dispatched_at ? $order->dispatched_at->format('H:i:s') : 'Pendiente',
                    $order->paid_at ? $order->paid_at->format('H:i:s') : 'Pendiente',
                    number_format($order->total, 2, '.', ''),
                    $statusLabel,
                ], ';');
            }

            fclose($handle);
        }, 200, $headers);
    }

    // -------------------------------------------------------------
    // CANCELLATIONS & DELETIONS AUDIT REPORT FOR ADMIN
    // -------------------------------------------------------------
    public function cancellations(Request $request)
    {
        $query = CancellationLog::with('user');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('waiter_id')) {
            $query->where('user_id', $request->waiter_id);
        }

        $totalDeductedAmount = (float) (clone $query)->sum('amount');
        $cancellations = $query->latest()->paginate(20)->withQueryString();
        $waiters = User::where('role', 'waiter')->get();

        return view('admin.cancellations.index', compact('cancellations', 'waiters', 'totalDeductedAmount'));
    }

    /**
     * Real-time polling API for the Admin panel (Dashboard, Comandas, Anulaciones).
     * Returns live stats, active/recent orders (Kitchen & Bar), and live cancellations with justifications.
     */
    public function apiLiveData()
    {
        $today = Carbon::today();

        $stats = [
            'total_orders_today' => Order::whereDate('created_at', $today)->count(),
            'cooking_orders' => Order::where('status', Order::STATUS_COOKING)->count(),
            'ready_orders' => Order::where('status', Order::STATUS_READY)->count(),
            'paid_orders' => Order::where('status', Order::STATUS_PAID)->whereDate('updated_at', $today)->count(),
            'active_orders' => Order::whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])->count(),
            'revenue_today' => number_format((float) Order::whereDate('created_at', $today)->sum('total'), 0),
            'total_dishes' => Dish::count(),
            'available_dishes' => Dish::where('is_available', true)->count(),
            'total_tables' => DiningTable::count(),
            'occupied_tables' => DiningTable::where('status', 'occupied')->count(),
            'total_waiters' => User::where('role', 'waiter')->count(),
            'cancellations_count' => CancellationLog::count(),
            'cancellations_amount' => number_format((float) CancellationLog::sum('amount'), 2),
        ];

        $recentOrders = Order::with(['user', 'items'])
            ->latest('updated_at')
            ->take(10)
            ->get()
            ->map(function (Order $order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'table_name' => $order->table_name,
                    'waiter_name' => $order->user ? $order->user->name : 'Mozo',
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'elapsed_minutes' => $order->elapsed_minutes,
                    'timer_status' => $order->timer_status,
                    'total' => number_format((float) $order->total, 2),
                    'dishes_summary' => $order->items->map(function ($i) {
                        $dest = $i->destination === 'bar' ? '[Bar]' : '[Cocina]';
                        return "{$i->quantity}x {$i->dish_name} {$dest}";
                    })->join(', '),
                    'updated_at' => $order->updated_at?->timestamp,
                ];
            });

        $recentCancellations = CancellationLog::latest()
            ->take(10)
            ->get()
            ->map(function (CancellationLog $log) {
                return [
                    'id' => $log->id,
                    'type' => $log->type,
                    'type_label' => $log->type_label,
                    'order_number' => $log->order_number,
                    'table_name' => $log->table_name,
                    'waiter_name' => $log->waiter_name,
                    'description' => $log->description,
                    'amount' => number_format((float) $log->amount, 2),
                    'reason' => $log->reason ?: 'Sin justificación',
                    'time' => $log->created_at->format('H:i:s'),
                    'date' => $log->created_at->format('d/m/Y'),
                ];
            });

        $signature = md5(json_encode([
            'stats' => $stats,
            'orders' => $recentOrders,
            'cancellations' => $recentCancellations,
        ]));

        return response()->json([
            'success' => true,
            'signature' => $signature,
            'stats' => $stats,
            'recent_orders' => $recentOrders,
            'recent_cancellations' => $recentCancellations,
        ]);
    }
}
