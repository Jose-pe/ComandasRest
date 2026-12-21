<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CancellationLog;
use App\Models\CashCollection;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosTerminal;
use App\Models\TableReservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WaiterController extends Controller
{
    public function dashboard()
    {
        // Sync reservation 20-minute windows dynamically
        DiningTable::syncAllReservationWindows();

        $userId = Auth::id();

        $tables = DiningTable::with([
            'activeOrders.user',
            'activeReservation',
            'seatedReservations',
            'latestPaidOrder',
        ])->get();

        $tablesById = $tables->keyBy('id');

        // Single aggregated query for the 3 official states counters
        $todayStart = Carbon::today();
        $countsRow = Order::where('user_id', $userId)
            ->selectRaw("
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cooking_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as ready_count,
                SUM(CASE WHEN status = ? AND paid_at >= ? THEN 1 ELSE 0 END) as paid_count
            ", [Order::STATUS_COOKING, Order::STATUS_READY, Order::STATUS_PAID, $todayStart])
            ->first();

        $myCookingOrdersCount = (int) ($countsRow->cooking_count ?? 0);
        $myReadyOrdersCount = (int) ($countsRow->ready_count ?? 0);
        $myPaidOrdersCount = (int) ($countsRow->paid_count ?? 0);
        $myActiveOrdersCount = $myCookingOrdersCount + $myReadyOrdersCount;

        // Pending and recently resolved cancellation requests for this waiter
        $myPendingCancellations = CancellationLog::where('user_id', $userId)
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latest()
            ->get();

        $myResolvedCancellations = CancellationLog::where('user_id', $userId)
            ->whereIn('status', [CancellationLog::STATUS_APPROVED, CancellationLog::STATUS_REJECTED])
            ->where('waiter_ack', false)
            ->latest('resolved_at')
            ->get();

        // Reservations list also available for waiters in real time (reusing already eager-loaded tables)
        $reservationsList = TableReservation::orderByRaw("CASE WHEN status = 'reserved' THEN 0 WHEN status = 'seated' THEN 1 ELSE 2 END")
            ->orderBy('reservation_date', 'asc')
            ->orderBy('reservation_time', 'asc')
            ->take(25)
            ->get();

        foreach ($reservationsList as $res) {
            if ($tablesById->has($res->dining_table_id)) {
                $res->setRelation('table', $tablesById->get($res->dining_table_id));
            }
        }

        $liveSignature = $this->computeLiveSignature($userId);

        $posSummaries = PosTerminal::getStatusSummaries();
        $myPosAlerts = $posSummaries->filter(fn ($p) => $p['needs_alert'])->values();
        $myAssignedPos = $posSummaries->first(fn ($p) => (int) $p['assigned_waiter_id'] === (int) $userId);

        return view('waiter.dashboard', compact(
            'tables',
            'myActiveOrdersCount',
            'myCookingOrdersCount',
            'myReadyOrdersCount',
            'myPaidOrdersCount',
            'myPendingCancellations',
            'myResolvedCancellations',
            'reservationsList',
            'liveSignature',
            'myPosAlerts',
            'myAssignedPos'
        ));
    }

    /**
     * Ultra-lightweight live state signature for waiter real-time sync.
     * Uses minimal indexed queries with no heavy model serialization.
     */
    private function computeLiveSignature(int $userId): string
    {
        $now = Carbon::now();

        $tablesSig = DB::table('dining_tables')
            ->orderBy('id')
            ->get(['id', 'status'])
            ->map(fn ($t) => "{$t->id}:{$t->status}")
            ->implode('|');

        $ordersRows = DB::table('orders')
            ->where(function ($q) use ($userId) {
                $q->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])
                    ->orWhere('user_id', $userId);
            })
            ->orderByDesc('updated_at')
            ->limit(40)
            ->get(['id', 'dining_table_id', 'status', 'total', 'updated_at']);

        $ordersSig = $ordersRows
            ->map(fn ($o) => "{$o->id}:{$o->dining_table_id}:{$o->status}:{$o->total}:{$o->updated_at}")
            ->implode('|');

        $activeOrderIds = $ordersRows->pluck('id')->all();
        $itemsSig = empty($activeOrderIds)
            ? ''
            : DB::table('order_items')
                ->whereIn('order_id', $activeOrderIds)
                ->orderBy('id')
                ->get(['id', 'order_id', 'status', 'quantity'])
                ->map(fn ($i) => "{$i->id}:{$i->order_id}:{$i->status}:{$i->quantity}")
                ->implode('|');

        $cancellationsSig = DB::table('cancellation_logs')
            ->where('user_id', $userId)
            ->where(function ($q) {
                $q->where('status', CancellationLog::STATUS_PENDING)
                    ->orWhere(function ($q2) {
                        $q2->whereIn('status', [CancellationLog::STATUS_APPROVED, CancellationLog::STATUS_REJECTED])
                            ->where('waiter_ack', false);
                    });
            })
            ->orderBy('id')
            ->get(['id', 'status', 'waiter_ack', 'updated_at'])
            ->map(fn ($c) => "{$c->id}:{$c->status}:{$c->waiter_ack}:{$c->updated_at}")
            ->implode('|');

        $reservationsSig = TableReservation::latest('updated_at')
            ->take(20)
            ->get(['id', 'dining_table_id', 'status', 'reservation_date', 'reservation_time', 'updated_at'])
            ->map(fn (TableReservation $r) => "{$r->id}:{$r->status}:" . ($r->isWithinBlockingWindow($now) ? '1' : '0') . ":{$r->updated_at?->timestamp}")
            ->implode('|');

        return md5("{$tablesSig}#{$ordersSig}#{$itemsSig}#{$cancellationsSig}#{$reservationsSig}");
    }

    /**
     * Real-time API for Waiter panels (Mesas, Mis Comandas, Cuenta Unificada).
     * Supports ?compact=1 for ultra-fast mobile/tablet polling (~80 bytes) while keeping full payload backwards-compatible.
     */
    public function apiLiveStatus(Request $request)
    {
        DiningTable::syncAllReservationWindows();

        $user = Auth::user();

        // Fast-path compact polling for mobile/tablet waiter views
        if ($request->boolean('compact')) {
            $payload = [
                'success' => true,
                'signature' => $this->computeLiveSignature($user->id),
            ];

            if ($request->filled('table_id')) {
                $tableId = (int) $request->input('table_id');
                $payload['table_total'] = (float) Order::where('dining_table_id', $tableId)
                    ->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])
                    ->sum('total');
            }

            return response()->json($payload);
        }

        $tables = DiningTable::with([
            'activeOrders.user',
            'activeOrders.items',
            'activeReservation',
            'seatedReservations',
            'latestPaidOrder',
        ])->get()->map(function (DiningTable $t) use ($user) {
            $owner = $t->current_waiter;
            $res = $t->activeReservation;
            $seatedRes = $t->current_seated_reservation;
            return [
                'id' => $t->id,
                'table_number' => $t->table_number,
                'capacity' => $t->capacity,
                'status' => $t->status,
                'is_blocked_by_reservation' => $t->isBlockedByReservation(),
                'active_orders_count' => $t->activeOrders->count(),
                'active_orders_total' => (float) $t->active_orders_total,
                'can_manage' => $t->canBeManagedBy($user),
                'owner_name' => $owner ? $owner->name : null,
                'active_reservation' => $res ? [
                    'id' => $res->id,
                    'customer_name' => $res->customer_name,
                    'reservation_date' => $res->reservation_date,
                    'reservation_time' => $res->reservation_time,
                    'guests_count' => $res->guests_count,
                    'is_blocking' => $res->isWithinBlockingWindow(),
                ] : null,
                'seated_reservation' => $seatedRes ? [
                    'id' => $seatedRes->id,
                    'customer_name' => $seatedRes->customer_name,
                    'customer_phone' => $seatedRes->customer_phone,
                    'reservation_date' => $seatedRes->reservation_date,
                    'reservation_time' => $seatedRes->reservation_time,
                    'guests_count' => $seatedRes->guests_count,
                ] : null,
                'order_numbers' => $t->activeOrders->map(fn($o) => [
                    'order_number' => $o->order_number,
                    'status' => $o->status,
                ]),
            ];
        });

        $todayStart = Carbon::today();
        $countsRow = Order::where('user_id', $user->id)
            ->selectRaw("
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cooking_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as ready_count,
                SUM(CASE WHEN status = ? AND paid_at >= ? THEN 1 ELSE 0 END) as paid_count
            ", [Order::STATUS_COOKING, Order::STATUS_READY, Order::STATUS_PAID, $todayStart])
            ->first();

        $myCookingOrdersCount = (int) ($countsRow->cooking_count ?? 0);
        $myReadyOrdersCount = (int) ($countsRow->ready_count ?? 0);
        $myPaidOrdersCount = (int) ($countsRow->paid_count ?? 0);
        $myActiveOrdersCount = $myCookingOrdersCount + $myReadyOrdersCount;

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

        $myPendingCancellations = CancellationLog::where('user_id', $user->id)
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latest()
            ->get()
            ->map(fn(CancellationLog $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'type_label' => $c->type_label,
                'order_number' => $c->order_number,
                'table_name' => $c->table_name,
                'description' => $c->description,
                'reason' => $c->reason,
                'status' => $c->status,
                'time' => $c->created_at->format('H:i:s'),
            ]);

        $myResolvedCancellations = CancellationLog::where('user_id', $user->id)
            ->whereIn('status', [CancellationLog::STATUS_APPROVED, CancellationLog::STATUS_REJECTED])
            ->where('waiter_ack', false)
            ->latest('resolved_at')
            ->get()
            ->map(fn(CancellationLog $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'type_label' => $c->type_label,
                'order_number' => $c->order_number,
                'table_name' => $c->table_name,
                'description' => $c->description,
                'reason' => $c->reason,
                'status' => $c->status,
                'status_label' => $c->status_label,
                'admin_notes' => $c->admin_notes,
                'resolved_time' => $c->resolved_at ? $c->resolved_at->format('H:i:s') : $c->updated_at->format('H:i:s'),
            ]);

        $reservationsSnapshot = TableReservation::latest('updated_at')
            ->take(20)
            ->get()
            ->map(fn(TableReservation $r) => [
                'id' => $r->id,
                'status' => $r->status,
                'is_blocking' => $r->isWithinBlockingWindow(),
                'updated_at' => $r->updated_at?->timestamp,
            ]);

        $signature = $this->computeLiveSignature($user->id);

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
            'pending_cancellations' => $myPendingCancellations,
            'resolved_cancellations' => $myResolvedCancellations,
            'reservations' => $reservationsSnapshot,
        ]);
    }

    /**
     * View to take a new order or add more orders to the same table.
     * Enforces exclusive waiter ownership AND 20-minute reservation blocking rule.
     */
    public function createOrder(Request $request, DiningTable $table)
    {
        $table->syncAvailability();

        if ($table->isBlockedByReservation() && ! Auth::user()->isAdmin() && ! $table->activeOrders()->exists()) {
            $res = $table->activeReservation;
            return redirect()->route('waiter.dashboard')
                ->with('error', "Mesa bloqueada por reserva: La {$table->table_number} está reservada para {$res->customer_name} ({$res->reservation_date} {$res->reservation_time}). Bloqueo activo 20 minutos antes de la reserva.");
        }

        if (! $table->canBeManagedBy(Auth::user())) {
            $ownerName = $table->current_waiter ? $table->current_waiter->name : 'otro mozo';
            return redirect()->route('waiter.dashboard')
                ->with('error', "Acceso restringido: La {$table->table_number} está siendo atendida por {$ownerName}. Cada mozo solo puede gestionar sus propios pedidos.");
        }

        $categories = Category::select(['id', 'name', 'icon', 'destination', 'sort_order'])
            ->with(['dishes' => function ($q) {
                $q->where('is_available', true)
                    ->select(['id', 'category_id', 'name', 'description', 'price', 'estimated_minutes', 'is_available'])
                    ->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->get();

        $existingOrders = $table->activeOrders()->get(['id', 'dining_table_id', 'total', 'status']);
        $accumulatedTotal = (float) $existingOrders->sum('total');

        return view('waiter.create-order', compact('table', 'categories', 'existingOrders', 'accumulatedTotal'));
    }

    /**
     * Store new order for a table.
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
        $table->syncAvailability();

        if ($table->isBlockedByReservation() && ! Auth::user()->isAdmin() && ! $table->activeOrders()->exists()) {
            $res = $table->activeReservation;
            return redirect()->route('waiter.dashboard')
                ->with('error', "No puedes abrir la {$table->table_number} porque está bloqueada por la reserva de {$res->customer_name} (20 minutos antes de la hora de reserva).");
        }

        if (! $table->canBeManagedBy(Auth::user())) {
            $ownerName = $table->current_waiter ? $table->current_waiter->name : 'otro mozo';
            return redirect()->route('waiter.dashboard')
                ->with('error', "No puedes agregar pedidos a la {$table->table_number} porque pertenece a {$ownerName}.");
        }

        $order = DB::transaction(function () use ($validated, $table) {
            $nextId = (Order::max('id') ?? 0) + 1;
            $orderCode = 'CMD-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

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
                $qty = max(1, (int) $itemData['quantity']);
                $subtotal = $dish->price * $qty;
                $total += $subtotal;

                $destination = $dish->category
                    ? ($dish->category->destination ?: Category::detectDestinationFromName($dish->category->name))
                    : Category::detectDestinationFromName($dish->name);

                // Requirement: "en la pantalla de mozos en comandas tendra que listarse cada plato por separado,
                // para asi poder eliminar 1x plato en lugar de 2x platos"
                for ($i = 0; $i < $qty; $i++) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'dish_id' => $dish->id,
                        'dish_name' => $dish->name,
                        'destination' => $destination,
                        'price' => $dish->price,
                        'quantity' => 1,
                        'notes' => $itemData['notes'] ?? null,
                        'status' => 'pending',
                    ]);
                }
            }

            $order->total = $total;
            $order->save();

            // Table remains occupied until paid
            $table->status = 'occupied';
            $table->save();

            return $order;
        });

        $newTableTotal = number_format($table->fresh()->active_orders_total, 2);
        $orderFormattedTotal = number_format((float) $order->total, 2);

        ActivityLog::record(
            'crear_comanda',
            'Comandas',
            "Registró la comanda {$order->order_number} en {$table->table_number} por S/. {$orderFormattedTotal} (Total acumulado mesa: S/. {$newTableTotal}).",
            'Order',
            $order->order_number
        );

        return redirect()->route('waiter.my-orders')
            ->with('success', "¡Comanda {$order->order_number} enviada en tiempo real a Cocina/Bar! Total acumulado de la {$table->table_number}: S/. {$newTableTotal}.");
    }

    /**
     * Requirement: "los mozos solo puedan ver sus comandas"
     */
    public function myOrders(Request $request)
    {
        DiningTable::syncAllReservationWindows();

        $userId = Auth::id();
        $status = $request->get('status', 'active');

        $query = Order::with(['items.pendingCancellation', 'pendingCancellation', 'table.activeOrders'])
            ->where('user_id', $userId);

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

        $myActiveTables = DiningTable::whereHas('activeOrders', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->with(['activeOrders'])->get();

        // Pending and resolved cancellation requests for real-time feedback to the waiter
        $myPendingCancellations = CancellationLog::where('user_id', $userId)
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latest()
            ->get();

        $myResolvedCancellations = CancellationLog::where('user_id', $userId)
            ->whereIn('status', [CancellationLog::STATUS_APPROVED, CancellationLog::STATUS_REJECTED])
            ->where('waiter_ack', false)
            ->latest('resolved_at')
            ->get();

        $countsRow = Order::where('user_id', $userId)
            ->selectRaw("
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cooking_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as ready_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as paid_count
            ", [Order::STATUS_COOKING, Order::STATUS_READY, Order::STATUS_PAID])
            ->first();

        $stateCounts = [
            'cooking' => (int) ($countsRow->cooking_count ?? 0),
            'ready' => (int) ($countsRow->ready_count ?? 0),
            'paid' => (int) ($countsRow->paid_count ?? 0),
        ];
        $stateCounts['active'] = $stateCounts['cooking'] + $stateCounts['ready'];

        $liveSignature = $this->computeLiveSignature($userId);

        return view('waiter.my-orders', compact(
            'orders',
            'status',
            'stateCounts',
            'myActiveTables',
            'myPendingCancellations',
            'myResolvedCancellations',
            'liveSignature'
        ));
    }

    /**
     * Unified table bill view.
     */
    public function showTableBill(DiningTable $table)
    {
        $table->loadMissing(['activeOrders', 'activeReservation']);

        if (! $table->canBeManagedBy(Auth::user())) {
            return redirect()->route('waiter.dashboard')
                ->with('error', "No tienes permiso para ver o cobrar la cuenta de la {$table->table_number} porque pertenece a otro mozo.");
        }

        $activeOrdersQuery = $table->activeOrders()->with(['items']);
        if (! Auth::user()->isAdmin()) {
            $activeOrdersQuery->where('user_id', Auth::id());
        }

        $activeOrders = $activeOrdersQuery->get();

        if ($activeOrders->isEmpty()) {
            return redirect()->route('waiter.dashboard')->with('error', "La {$table->table_number} no tiene comandas activas pendientes de cobro.");
        }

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

        $userId = Auth::id();
        $myPendingCancellations = CancellationLog::where('user_id', $userId)
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latest()
            ->get();

        $myResolvedCancellations = CancellationLog::where('user_id', $userId)
            ->whereIn('status', [CancellationLog::STATUS_APPROVED, CancellationLog::STATUS_REJECTED])
            ->where('waiter_ack', false)
            ->latest('resolved_at')
            ->get();

        $liveSignature = $this->computeLiveSignature($userId);

        $posTerminals = PosTerminal::getStatusSummaries();
        $myAssignedPos = $posTerminals->first(fn ($p) => (int) $p['assigned_waiter_id'] === (int) $userId);
        $posAlerts = $posTerminals->filter(fn ($p) => $p['needs_alert'])->values();

        return view('waiter.table-bill', compact(
            'table',
            'activeOrders',
            'consolidatedDishes',
            'grandTotal',
            'myPendingCancellations',
            'myResolvedCancellations',
            'liveSignature',
            'posTerminals',
            'myAssignedPos',
            'posAlerts'
        ));
    }

    /**
     * Unifies and charges all active orders of the table, and marks table as available (libre).
     */
    public function payTableBill(Request $request, DiningTable $table)
    {
        if (! $table->canBeManagedBy(Auth::user())) {
            return redirect()->route('waiter.dashboard')
                ->with('error', "No puedes cobrar la {$table->table_number} porque pertenece a otro mozo.");
        }

        $activeOrdersQuery = $table->activeOrders()->with('items');
        if (! Auth::user()->isAdmin()) {
            $activeOrdersQuery->where('user_id', Auth::id());
        }

        $activeOrders = $activeOrdersQuery->get();

        if ($activeOrders->isEmpty()) {
            return redirect()->route('waiter.dashboard')->with('error', "No hay pedidos pendientes de cobro para la {$table->table_number}.");
        }

        $validated = $request->validate([
            'payment_method' => 'nullable|in:' . implode(',', array_keys(CashCollection::PAYMENT_METHODS)),
            'tip_amount' => 'nullable|numeric|min:0|max:5000',
            'pos_terminal_id' => 'nullable|exists:pos_terminals,id',
        ]);

        $paymentMethod = $validated['payment_method'] ?? 'efectivo';
        $tipAmount = isset($validated['tip_amount']) ? round((float) $validated['tip_amount'], 2) : 0.0;
        $posTerminalId = ! empty($validated['pos_terminal_id']) ? (int) $validated['pos_terminal_id'] : null;

        // If paying with card and no POS explicitly selected, try the waiter's assigned POS
        if ($paymentMethod === 'tarjeta' && ! $posTerminalId) {
            PosTerminal::ensureDefaults();
            $assignedPos = PosTerminal::where('assigned_waiter_id', Auth::id())->first();
            $posTerminalId = $assignedPos?->id;
        }

        $posAlertWarning = null;
        if ($paymentMethod === 'tarjeta' && $posTerminalId) {
            $pos = PosTerminal::find($posTerminalId);
            if ($pos) {
                $currentTotal = $pos->getCardTotalForDate();
                $billAmount = (float) $activeOrders->sum('total');
                $projectedTotal = $currentTotal + $billAmount + $tipAmount;

                if ($currentTotal >= (float) $pos->limit_amount) {
                    return back()->with('error', "🚫 {$pos->name} ha alcanzado el límite diario de S/. " . number_format((float) $pos->limit_amount, 2) . ". No se pueden realizar más cobros con tarjeta en este POS. Usa otro método de pago (Efectivo / Yape / Plin).");
                }

                if ($projectedTotal > (float) $pos->limit_amount) {
                    return back()->with('error', "🚫 Este cobro (S/. " . number_format($billAmount + $tipAmount, 2) . ") haría que {$pos->name} supere el límite de S/. " . number_format((float) $pos->limit_amount, 2) . " (acumulado actual: S/. " . number_format($currentTotal, 2) . ").");
                }

                if ($projectedTotal >= (float) $pos->warning_threshold) {
                    $posAlertWarning = " ⚠️ ALERTA POS: {$pos->name} acumuló S/. " . number_format($projectedTotal, 2) . " (cerca del límite de S/. " . number_format((float) $pos->limit_amount, 2) . "). ¡Evitar más cobros con tarjeta/POS!";
                }
            }
        }

        $totalPaid = 0;
        $orderCodes = [];
        $cashCollection = null;

        DB::transaction(function () use ($activeOrders, $table, $paymentMethod, $tipAmount, $posTerminalId, &$totalPaid, &$orderCodes, &$cashCollection) {
            $paidTimestamp = Carbon::now();

            foreach ($activeOrders as $order) {
                $order->status = Order::STATUS_PAID;
                $order->paid_at = $paidTimestamp;
                $order->save();

                $totalPaid += $order->total;
                $orderCodes[] = $order->order_number;
            }

            // Register consolidated waiter collection so Cashier can accept money into Caja
            $cashCollection = CashCollection::createFromOrders(
                $activeOrders,
                $table,
                Auth::user(),
                $paidTimestamp,
                $paymentMethod,
                $tipAmount,
                $paymentMethod === 'tarjeta' ? $posTerminalId : null
            );

            // Ensure any seated reservation on this table has resolved_at strictly before paid_at so its ficha closes upon payment
            $table->reservations()
                ->where('status', TableReservation::STATUS_SEATED)
                ->where('resolved_at', '>=', $paidTimestamp)
                ->update(['resolved_at' => $paidTimestamp->copy()->subSecond()]);

            $table->syncAvailability();
        });

        $ordersList = implode(', ', $orderCodes);
        $formattedTotal = number_format($totalPaid, 2);
        $formattedTip = number_format($tipAmount, 2);
        $collectionCode = $cashCollection ? $cashCollection->collection_code : '';

        ActivityLog::record(
            'cobrar_cuenta_mesa',
            'Comandas',
            "Cobró la cuenta unificada de {$table->table_number} ({$ordersList}) por S/. {$formattedTotal} + Propina S/. {$formattedTip} [{$paymentMethod}] [Cobro {$collectionCode} enviado a Caja] y liberó la mesa.",
            'DiningTable',
            $table->table_number
        );

        return redirect()->route('waiter.dashboard')
            ->with('success', "¡Cuenta unificada de la {$table->table_number} cobrada exitosamente por S/. {$formattedTotal}" . ($tipAmount > 0 ? " + Propina S/. {$formattedTip}" : '') . " ({$ordersList})! El cobro {$collectionCode} fue enviado a Caja y la mesa ha quedado libre." . ($posAlertWarning ?: ''));
    }

    /**
     * Direct individual order payment if paid separately.
     */
    public function payOrder(Order $order)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'No puedes cobrar una comanda que no te pertenece.');
        }

        $paidTimestamp = Carbon::now();
        $cashCollection = null;

        DB::transaction(function () use ($order, $paidTimestamp, &$cashCollection) {
            $order->status = Order::STATUS_PAID;
            $order->paid_at = $paidTimestamp;
            $order->save();

            $cashCollection = CashCollection::createFromOrders(
                collect([$order->load('items')]),
                $order->table,
                Auth::user(),
                $paidTimestamp
            );

            if ($order->table) {
                $order->table->reservations()
                    ->where('status', TableReservation::STATUS_SEATED)
                    ->where('resolved_at', '>=', $paidTimestamp)
                    ->update(['resolved_at' => $paidTimestamp->copy()->subSecond()]);

                $order->table->syncAvailability();
            }
        });

        $collectionCode = $cashCollection ? $cashCollection->collection_code : '';

        ActivityLog::record(
            'cobrar_comanda',
            'Comandas',
            "Cobró la comanda {$order->order_number} ({$order->table_name}) por S/. " . number_format((float) $order->total, 2) . " [Cobro {$collectionCode} enviado a Caja].",
            'Order',
            $order->order_number
        );

        if ($order->table && $order->table->status === 'available') {
            return back()->with('success', "¡Comanda {$order->order_number} cobrada ({$collectionCode} enviado a Caja)! La {$order->table->table_number} no tiene más pedidos y ha quedado libre.");
        }

        return back()->with('success', "Comanda {$order->order_number} marcada como cobrada ({$collectionCode} enviado a Caja). Aún quedan otros pedidos activos en la mesa.");
    }

    /**
     * Requirement:
     * "ahora para que una comanda o plato se elimine de la comanda, el Administrador deberá autorizar la eliminacion de ese plato o comanda en tiempo real
     *  ademas al mozo le debera aparecer un mensaje de que su comanda esta siendo analizada por el Administrador"
     */
    public function deleteOrderItem(Request $request, Order $order, OrderItem $item)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Solo puedes solicitar la eliminación de platos de tus propias comandas.');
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
            'reason.required' => 'Debes ingresar una justificación obligatoria de por qué estás solicitando eliminar el plato.',
            'reason.min' => 'La justificación debe tener al menos 3 caracteres.',
        ]);

        $reason = trim($validated['reason']);

        // If an item record had quantity > 1, split 1x unit off so only 1x dish is requested for deletion
        if ($item->quantity > 1) {
            $item->quantity = $item->quantity - 1;
            $item->save();

            $item = OrderItem::create([
                'order_id' => $order->id,
                'dish_id' => $item->dish_id,
                'dish_name' => $item->dish_name,
                'destination' => $item->destination,
                'price' => $item->price,
                'quantity' => 1,
                'notes' => $item->notes,
                'status' => $item->status,
            ]);
        }

        $dishName = $item->dish_name;
        $itemQuantity = 1;
        $deductedAmount = (float) $item->price;
        $orderNumber = $order->order_number;

        // Create or update a PENDING authorization request for the Administrator
        CancellationLog::updateOrCreate(
            [
                'type' => 'item',
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'status' => CancellationLog::STATUS_PENDING,
            ],
            [
                'order_number' => $order->order_number,
                'table_name' => $order->table_name,
                'user_id' => Auth::id(),
                'waiter_name' => Auth::user()->name,
                'description' => "{$itemQuantity}x {$dishName} (" . ($item->destination === 'bar' ? 'Bar' : 'Cocina') . ")",
                'quantity' => $itemQuantity,
                'amount' => $deductedAmount,
                'reason' => $reason,
                'waiter_ack' => false,
            ]
        );

        ActivityLog::record(
            'solicitar_eliminacion_plato',
            'Eliminaciones',
            "Solicitó eliminar '1x {$dishName}' (S/. " . number_format($deductedAmount, 2) . ") de la comanda {$orderNumber} ({$order->table_name}). Motivo: \"{$reason}\".",
            'OrderItem',
            $orderNumber
        );

        return back()->with(
            'success',
            "⏳ Tu solicitud para eliminar '{$itemQuantity}x {$dishName}' de la comanda {$orderNumber} está siendo analizada por el Administrador. Se te notificará en tiempo real en cuanto sea Aprobada o Rechazada."
        );
    }

    /**
     * Requirement:
     * "ahora para que una comanda o plato se elimine de la comanda, el Administrador deberá autorizar la eliminacion de ese plato o comanda en tiempo real
     *  ademas al mozo le debera aparecer un mensaje de que su comanda esta siendo analizada por el Administrador"
     */
    public function deleteOrder(Request $request, Order $order)
    {
        if ((int) $order->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Solo puedes solicitar la anulación de tus propias comandas.');
        }

        if ($order->status === Order::STATUS_PAID) {
            return back()->with('error', 'No se puede anular una comanda que ya fue cobrada.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Debes ingresar una justificación obligatoria de por qué estás solicitando anular la comanda.',
            'reason.min' => 'La justificación debe tener al menos 3 caracteres.',
        ]);

        $reason = trim($validated['reason']);
        $orderNumber = $order->order_number;
        $tableName = $order->table_name;

        $dishesSummary = $order->items->map(function ($i) {
            return "{$i->quantity}x {$i->dish_name}";
        })->join(', ') ?: 'Sin platos detallados';

        $totalQty = (int) ($order->items->sum('quantity') ?: 1);
        $deductedAmount = (float) $order->total;

        // Create or update a PENDING authorization request for the Administrator
        CancellationLog::updateOrCreate(
            [
                'type' => 'order',
                'order_id' => $order->id,
                'status' => CancellationLog::STATUS_PENDING,
            ],
            [
                'order_number' => $orderNumber,
                'table_name' => $tableName,
                'user_id' => Auth::id(),
                'waiter_name' => Auth::user()->name,
                'description' => "Comanda entera ({$dishesSummary})",
                'quantity' => $totalQty,
                'amount' => $deductedAmount,
                'reason' => $reason,
                'waiter_ack' => false,
            ]
        );

        ActivityLog::record(
            'solicitar_anulacion_comanda',
            'Eliminaciones',
            "Solicitó anular la comanda completa {$orderNumber} ({$tableName}) por S/. " . number_format($deductedAmount, 2) . ". Motivo: \"{$reason}\".",
            'Order',
            $orderNumber
        );

        return back()->with(
            'success',
            "⏳ Tu comanda {$orderNumber} está siendo analizada por el Administrador para su anulación. Recibirás la respuesta (Aprobada o Rechazada) inmediatamente en tiempo real."
        );
    }

    /**
     * Waiter acknowledges the real-time notification of the Admin's decision (Approved or Rejected).
     */
    public function acknowledgeCancellation(Request $request, CancellationLog $cancellation)
    {
        if ((int) $cancellation->user_id !== (int) Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403);
        }

        $cancellation->waiter_ack = true;
        $cancellation->save();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }
}
