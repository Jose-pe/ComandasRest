<?php

namespace App\Http\Controllers;

use App\Models\CancellationLog;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WaiterController extends Controller
{
    public function dashboard()
    {
        $tables = DiningTable::with([
            'activeOrders.user',
            'activeOrders.items',
        ])->get();

        // 3 States counters for this waiter
        $myCookingOrdersCount = Order::where('user_id', Auth::id())
            ->where('status', Order::STATUS_COOKING)
            ->count();

        $myReadyOrdersCount = Order::where('user_id', Auth::id())
            ->where('status', Order::STATUS_READY)
            ->count();

        $myPaidOrdersCount = Order::where('user_id', Auth::id())
            ->where('status', Order::STATUS_PAID)
            ->whereDate('paid_at', Carbon::today())
            ->count();

        $recentCancellations = CancellationLog::where('user_id', Auth::id())
            ->latest()
            ->take(5)
            ->get();

        return view('waiter.dashboard', compact(
            'tables',
            'myCookingOrdersCount',
            'myReadyOrdersCount',
            'myPaidOrdersCount',
            'recentCancellations'
        ));
    }

    /**
     * Real-time API for Waiter panels (Mesas, Mis Comandas, Cuenta Unificada).
     * Allows all waiter screens to stay synchronized in real time.
     */
    public function apiLiveStatus(Request $request)
    {
        $user = Auth::user();

        $tables = DiningTable::with(['activeOrders.user', 'activeOrders.items'])->get()->map(function (DiningTable $t) use ($user) {
            $owner = $t->current_waiter;
            return [
                'id' => $t->id,
                'table_number' => $t->table_number,
                'capacity' => $t->capacity,
                'status' => $t->status,
                'active_orders_count' => $t->activeOrders->count(),
                'active_orders_total' => (float) $t->active_orders_total,
                'can_manage' => $t->canBeManagedBy($user),
                'owner_name' => $owner ? $owner->name : null,
                'order_numbers' => $t->activeOrders->map(fn($o) => [
                    'order_number' => $o->order_number,
                    'status' => $o->status,
                ]),
            ];
        });

        $myCookingOrdersCount = Order::where('user_id', $user->id)
            ->where('status', Order::STATUS_COOKING)
            ->count();

        $myReadyOrdersCount = Order::where('user_id', $user->id)
            ->where('status', Order::STATUS_READY)
            ->count();

        $myPaidOrdersCount = Order::where('user_id', $user->id)
            ->where('status', Order::STATUS_PAID)
            ->whereDate('paid_at', Carbon::today())
            ->count();

        // Signature of current orders, items, tables, and cancellations to trigger seamless reactive updates
        $myOrdersSnapshot = Order::with('items')
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->take(30)
            ->get()
            ->map(function (Order $o) {
                return [
                    'id' => $o->id,
                    'status' => $o->status,
                    'total' => (float) $o->total,
                    'updated_at' => $o->updated_at?->timestamp,
                    'items' => $o->items->map(fn($i) => [
                        'id' => $i->id,
                        'status' => $i->status,
                        'quantity' => $i->quantity,
                    ]),
                ];
            });

        $cancellationsCount = CancellationLog::count();

        $signature = md5(json_encode([
            'tables' => $tables,
            'orders' => $myOrdersSnapshot,
            'cancellations' => $cancellationsCount,
        ]));

        return response()->json([
            'success' => true,
            'signature' => $signature,
            'counts' => [
                'cooking' => $myCookingOrdersCount,
                'ready' => $myReadyOrdersCount,
                'paid' => $myPaidOrdersCount,
            ],
            'tables' => $tables,
            'orders_snapshot' => $myOrdersSnapshot,
        ]);
    }

    /**
     * View to take a new order or add more orders to the same table.
     * Enforces that each waiter can only add orders to their own active tables.
     */
    public function createOrder(Request $request, DiningTable $table)
    {
        if (! $table->canBeManagedBy(Auth::user())) {
            $ownerName = $table->current_waiter ? $table->current_waiter->name : 'otro mozo';
            return redirect()->route('waiter.dashboard')
                ->with('error', "Acceso restringido: La {$table->table_number} está siendo atendida por {$ownerName}. Cada mozo solo puede gestionar sus propios pedidos.");
        }

        $categories = Category::with(['dishes' => function ($q) {
            $q->where('is_available', true);
        }])->orderBy('sort_order')->get();

        // Active orders already existing on this table
        $existingOrders = $table->activeOrders()->with('items')->get();
        $accumulatedTotal = $table->active_orders_total;

        return view('waiter.create-order', compact('table', 'categories', 'existingOrders', 'accumulatedTotal'));
    }

    /**
     * Store new order for a table (can be the first or an additional order for the same table).
     * Separates items automatically between Cocina ('kitchen') and Bar ('bar') while keeping the same comanda.
     */
    public function storeOrder(Request $request)
    {
        $validated = $request->validate([
            'table_id' => 'required|exists:dining_tables,id',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.dish_id' => 'required|exists:dishes,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $table = DiningTable::findOrFail($validated['table_id']);

        // Enforce exclusive waiter ownership
        if (! $table->canBeManagedBy(Auth::user())) {
            $ownerName = $table->current_waiter ? $table->current_waiter->name : 'otro mozo';
            return redirect()->route('waiter.dashboard')
                ->with('error', "No puedes agregar pedidos a la {$table->table_number} porque pertenece a {$ownerName}.");
        }

        $order = DB::transaction(function () use ($validated, $table) {
            // Generate sequential order code
            $nextId = (Order::max('id') ?? 0) + 1;
            $orderCode = 'CMD-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            // New order starts in "En curso / En Cocina" (cooking)
            $order = Order::create([
                'order_number' => $orderCode,
                'dining_table_id' => $table->id,
                'table_name' => $table->table_number,
                'user_id' => Auth::id(),
                'status' => Order::STATUS_COOKING,
                'notes' => $validated['notes'] ?? null,
                'total' => 0,
            ]);

            $total = 0;

            foreach ($validated['items'] as $itemData) {
                $dish = Dish::with('category')->findOrFail($itemData['dish_id']);
                $subtotal = $dish->price * $itemData['quantity'];
                $total += $subtotal;

                $destination = $dish->category
                    ? ($dish->category->destination ?: Category::detectDestinationFromName($dish->category->name))
                    : Category::detectDestinationFromName($dish->name);

                OrderItem::create([
                    'order_id' => $order->id,
                    'dish_id' => $dish->id,
                    'dish_name' => $dish->name,
                    'destination' => $destination,
                    'price' => $dish->price,
                    'quantity' => $itemData['quantity'],
                    'notes' => $itemData['notes'] ?? null,
                    'status' => 'pending',
                ]);
            }

            $order->total = $total;
            $order->save();

            // Table remains occupied until paid
            $table->status = 'occupied';
            $table->save();

            return $order;
        });

        $newTableTotal = number_format($table->fresh()->active_orders_total, 2);

        return redirect()->route('waiter.my-orders')
            ->with('success', "¡Comanda {$order->order_number} enviada en tiempo real a Cocina/Bar! Total acumulado de la {$table->table_number}: \${$newTableTotal}.");
    }

    /**
     * Requirement: "los mozos solo puedan ver sus comandas"
     */
    public function myOrders(Request $request)
    {
        $status = $request->get('status', 'active');

        $query = Order::with(['items.dish', 'table'])
            ->where('user_id', Auth::id()); // Strictly waiter's own orders

        if ($status === 'active') {
            $query->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY]);
        } elseif ($status === 'cooking') {
            $query->where('status', Order::STATUS_COOKING);
        } elseif ($status === 'ready') {
            $query->where('status', Order::STATUS_READY);
        } elseif ($status === 'paid') {
            $query->where('status', Order::STATUS_PAID);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        // Tables with active orders belonging strictly to this waiter
        $myActiveTables = DiningTable::whereHas('activeOrders', function ($q) {
            $q->where('user_id', Auth::id());
        })->with(['activeOrders.items'])->get();

        // Recent cancellations made by this waiter
        $myRecentCancellations = CancellationLog::where('user_id', Auth::id())
            ->latest()
            ->take(5)
            ->get();

        return view('waiter.my-orders', compact('orders', 'status', 'myActiveTables', 'myRecentCancellations'));
    }

    /**
     * Unified table bill view.
     * Enforces that only the owner waiter (or admin) can view and charge the table.
     */
    public function showTableBill(DiningTable $table)
    {
        if (! $table->canBeManagedBy(Auth::user())) {
            return redirect()->route('waiter.dashboard')
                ->with('error', "No tienes permiso para ver o cobrar la cuenta de la {$table->table_number} porque pertenece a otro mozo.");
        }

        $activeOrdersQuery = $table->activeOrders()->with(['items.dish', 'user']);
        if (! Auth::user()->isAdmin()) {
            $activeOrdersQuery->where('user_id', Auth::id());
        }

        $activeOrders = $activeOrdersQuery->get();

        if ($activeOrders->isEmpty()) {
            return redirect()->route('waiter.dashboard')->with('error', "La {$table->table_number} no tiene comandas activas pendientes de cobro.");
        }

        // Consolidated dishes across all orders for this table
        $consolidatedDishes = [];
        $grandTotal = 0;

        foreach ($activeOrders as $order) {
            $grandTotal += $order->total;
            foreach ($order->items as $item) {
                $dishKey = $item->dish_id ?: $item->dish_name;
                if (! isset($consolidatedDishes[$dishKey])) {
                    $consolidatedDishes[$dishKey] = [
                        'dish_name' => $item->dish_name,
                        'destination' => $item->destination,
                        'price' => (float) $item->price,
                        'quantity' => 0,
                        'subtotal' => 0,
                        'notes' => [],
                    ];
                }
                $consolidatedDishes[$dishKey]['quantity'] += $item->quantity;
                $consolidatedDishes[$dishKey]['subtotal'] += ($item->price * $item->quantity);
                if ($item->notes) {
                    $consolidatedDishes[$dishKey]['notes'][] = $item->notes;
                }
            }
        }

        return view('waiter.table-bill', compact('table', 'activeOrders', 'consolidatedDishes', 'grandTotal'));
    }

    /**
     * Unifies and charges all active orders of the table, and marks table as available (libre).
     * Enforces exclusive waiter ownership.
     */
    public function payTableBill(Request $request, DiningTable $table)
    {
        if (! $table->canBeManagedBy(Auth::user())) {
            return redirect()->route('waiter.dashboard')
                ->with('error', "No puedes cobrar la {$table->table_number} porque pertenece a otro mozo.");
        }

        $activeOrdersQuery = $table->activeOrders();
        if (! Auth::user()->isAdmin()) {
            $activeOrdersQuery->where('user_id', Auth::id());
        }

        $activeOrders = $activeOrdersQuery->get();

        if ($activeOrders->isEmpty()) {
            return redirect()->route('waiter.dashboard')->with('error', "No hay pedidos pendientes de cobro para la {$table->table_number}.");
        }

        $totalPaid = 0;
        $orderCodes = [];

        DB::transaction(function () use ($activeOrders, $table, &$totalPaid, &$orderCodes) {
            foreach ($activeOrders as $order) {
                $order->status = Order::STATUS_PAID; // "Cobradas"
                $order->paid_at = Carbon::now();
                $order->save();

                $totalPaid += $order->total;
                $orderCodes[] = $order->order_number;
            }

            // CRITICAL REQUIREMENT: Mesa solo queda libre cuando el mozo haya cobrado
            $table->syncAvailability();
        });

        $ordersList = implode(', ', $orderCodes);
        $formattedTotal = number_format($totalPaid, 2);

        return redirect()->route('waiter.dashboard')
            ->with('success', "¡Cuenta unificada de la {$table->table_number} cobrada exitosamente por un total de \${$formattedTotal} ({$ordersList})! La mesa ha quedado libre.");
    }

    /**
     * Direct individual order payment if paid separately.
     */
    public function payOrder(Order $order)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'No puedes cobrar una comanda que no te pertenece.');
        }

        $order->status = Order::STATUS_PAID;
        $order->paid_at = Carbon::now();
        $order->save();

        if ($order->table) {
            $order->table->syncAvailability();
            if ($order->table->status === 'available') {
                return back()->with('success', "¡Comanda {$order->order_number} cobrada! La {$order->table->table_number} no tiene más pedidos y ha quedado libre.");
            }
        }

        return back()->with('success', "Comanda {$order->order_number} marcada como cobrada. Aún quedan otros pedidos activos en la mesa.");
    }

    /**
     * Requirement:
     * "cada moso que anule una comanda o elimine un plato deba ingresar una justuficacion de por que esta eliminando el plato o anulando la comanda"
     */
    public function deleteOrderItem(Request $request, Order $order, OrderItem $item)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Solo puedes modificar o eliminar platos de tus propias comandas.');
        }

        if ((int) $item->order_id !== (int) $order->id) {
            abort(404, 'El plato no pertenece a esta comanda.');
        }

        if ($order->status === Order::STATUS_PAID) {
            return back()->with('error', 'No se pueden eliminar platos de una comanda que ya fue cobrada.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Debes ingresar una justificación obligatoria de por qué estás eliminando el plato.',
            'reason.min' => 'La justificación debe tener al menos 3 caracteres.',
        ]);

        $reason = trim($validated['reason']);
        $dishName = $item->dish_name;
        $itemQuantity = $item->quantity;
        $deductedAmount = (float) ($item->price * $item->quantity);
        $orderNumber = $order->order_number;
        $table = $order->table;

        DB::transaction(function () use ($order, $item, $reason, $dishName, $itemQuantity, $deductedAmount) {
            // 1. Report to Administrator, Kitchen and Bar via CancellationLog
            CancellationLog::create([
                'type' => 'item',
                'order_number' => $order->order_number,
                'table_name' => $order->table_name,
                'user_id' => Auth::id(),
                'waiter_name' => Auth::user()->name,
                'description' => "{$itemQuantity}x {$dishName} (" . ($item->destination === 'bar' ? 'Bar' : 'Cocina') . ")",
                'quantity' => $itemQuantity,
                'amount' => $deductedAmount,
                'reason' => $reason,
            ]);

            // 2. Delete the item
            $item->delete();

            // 3. Check if order still has items or if it became empty
            if ($order->items()->count() === 0) {
                $order->delete();
            } else {
                // Recalculate order total and sync status
                $order->recalculateTotal();
                $order->syncStatusFromItems();
            }

            // 4. Sync table availability and recalculate table totals
            if ($order->table) {
                $order->table->syncAvailability();
            }
        });

        $newTableTotal = $table ? number_format($table->fresh()->active_orders_total, 2) : '0.00';

        return back()->with(
            'success',
            "Plato '{$itemQuantity}x {$dishName}' eliminado de {$orderNumber} (Justificación: \"{$reason}\"). Reportado en tiempo real. Nuevo total de la mesa: \${$newTableTotal}."
        );
    }

    /**
     * Requirement:
     * "cada moso que anule una comanda o elimine un plato deba ingresar una justuficacion de por que esta eliminando el plato o anulando la comanda"
     */
    public function deleteOrder(Request $request, Order $order)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Solo puedes anular o eliminar tus propias comandas.');
        }

        if ($order->status === Order::STATUS_PAID) {
            return back()->with('error', 'No se puede eliminar una comanda que ya fue cobrada.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Debes ingresar una justificación obligatoria de por qué estás anulando la comanda.',
            'reason.min' => 'La justificación debe tener al menos 3 caracteres.',
        ]);

        $reason = trim($validated['reason']);
        $orderNumber = $order->order_number;
        $tableName = $order->table_name;
        $table = $order->table;

        $dishesSummary = $order->items->map(function ($i) {
            return "{$i->quantity}x {$i->dish_name}";
        })->join(', ') ?: 'Sin platos detallados';

        $totalQty = (int) ($order->items->sum('quantity') ?: 1);
        $deductedAmount = (float) $order->total;

        DB::transaction(function () use ($order, $table, $orderNumber, $tableName, $dishesSummary, $totalQty, $deductedAmount, $reason) {
            // 1. Report to Administrator, Kitchen and Bar via CancellationLog
            CancellationLog::create([
                'type' => 'order',
                'order_number' => $orderNumber,
                'table_name' => $tableName,
                'user_id' => Auth::id(),
                'waiter_name' => Auth::user()->name,
                'description' => "Comanda entera anulada ({$dishesSummary})",
                'quantity' => $totalQty,
                'amount' => $deductedAmount,
                'reason' => $reason,
            ]);

            // 2. Delete the entire order (cascade deletes its items)
            $order->delete();

            // 3. Sync table status (frees the table if no other active orders remain)
            if ($table) {
                $table->syncAvailability();
            }
        });

        $newTableTotal = $table ? number_format($table->fresh()->active_orders_total, 2) : '0.00';

        // If the table has no more active orders and the user was on the table-bill screen, redirect to my-orders
        if ($table && $table->fresh()->active_orders_count === 0) {
            return redirect()->route('waiter.my-orders')
                ->with('success', "Comanda {$orderNumber} anulada por completo (Justificación: \"{$reason}\"). La {$tableName} ha quedado libre.");
        }

        return back()->with(
            'success',
            "Comanda {$orderNumber} anulada por completo (Justificación: \"{$reason}\"). Nuevo total acumulado de la {$tableName}: \${$newTableTotal}."
        );
    }
}
