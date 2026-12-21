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
use App\Models\RestaurantSetting;
use App\Models\TableReservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard()
    {
        DiningTable::syncAllReservationWindows();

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
            'reserved_tables' => DiningTable::where('status', 'reserved')->count(),
            'total_waiters' => User::where('role', 'waiter')->count(),
            'total_staff' => User::whereIn('role', User::STAFF_ROLES)->count(),
            'pending_cash_count' => CashCollection::where('status', CashCollection::STATUS_PENDING)->count(),
            'received_cash_today' => CashCollection::where('status', CashCollection::STATUS_RECEIVED)->whereDate('received_at', $today)->sum('amount'),
            'cancellations_count' => CancellationLog::count(),
            'pending_cancellations_count' => CancellationLog::where('status', CancellationLog::STATUS_PENDING)->count(),
            'cancellations_amount' => CancellationLog::where('status', CancellationLog::STATUS_APPROVED)->sum('amount'),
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

        // Pending and recent cancellations / deletions reported to Admin
        $pendingCancellations = CancellationLog::where('status', CancellationLog::STATUS_PENDING)
            ->latest()
            ->get();

        $recentCancellations = CancellationLog::latest()->take(8)->get();

        // Active reservations
        $activeReservations = TableReservation::with('table')
            ->where('status', TableReservation::STATUS_RESERVED)
            ->orderBy('reservation_date')
            ->orderBy('reservation_time')
            ->get();

        return view('admin.dashboard', compact('stats', 'topDishes', 'recentOrders', 'pendingCancellations', 'recentCancellations', 'activeReservations', 'settings'));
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

        $dish = Dish::create($validated);

        ActivityLog::record(
            'crear_plato',
            'Carta y Menú',
            "Agregó el plato '{$dish->name}' a la carta con precio S/. " . number_format((float) $dish->price, 2) . ".",
            'Dish',
            $dish->name
        );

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

        ActivityLog::record(
            'editar_plato',
            'Carta y Menú',
            "Actualizó los datos del plato '{$dish->name}' (S/. " . number_format((float) $dish->price, 2) . ").",
            'Dish',
            $dish->name
        );

        return redirect()->route('admin.dishes.index')
            ->with('success', '¡Plato actualizado correctamente!');
    }

    public function toggleDish(Dish $dish)
    {
        $dish->is_available = ! $dish->is_available;
        $dish->save();

        $statusText = $dish->is_available ? 'habilitado' : 'deshabilitado/agotado';

        ActivityLog::record(
            'cambiar_disponibilidad_plato',
            'Carta y Menú',
            "Cambió la disponibilidad del plato '{$dish->name}' a {$statusText}.",
            'Dish',
            $dish->name
        );

        return back()->with('success', "Plato '{$dish->name}' {$statusText}.");
    }

    public function deleteDish(Dish $dish)
    {
        $name = $dish->name;
        $dish->delete();

        ActivityLog::record(
            'eliminar_plato_carta',
            'Carta y Menú',
            "Eliminó el plato '{$name}' de la carta del restaurante.",
            'Dish',
            $name
        );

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

        $category = Category::create($validated);

        ActivityLog::record(
            'crear_categoria',
            'Categorías',
            "Creó la categoría '{$category->name}' con destino a " . ($category->destination === 'bar' ? 'Bar' : 'Cocina') . ".",
            'Category',
            $category->name
        );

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

        ActivityLog::record(
            'editar_categoria',
            'Categorías',
            "Actualizó la categoría '{$category->name}' (Destino: " . ($category->destination === 'bar' ? 'Bar' : 'Cocina') . ").",
            'Category',
            $category->name
        );

        return redirect()->route('admin.categories.index')
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function deleteCategory(Category $category)
    {
        $name = $category->name;
        $category->delete();

        ActivityLog::record(
            'eliminar_categoria',
            'Categorías',
            "Eliminó la categoría '{$name}'.",
            'Category',
            $name
        );

        return redirect()->route('admin.categories.index')
            ->with('success', "Categoría '{$name}' eliminada.");
    }

    // -------------------------------------------------------------
    // MESAS (DINING TABLES) & RESERVATIONS MANAGEMENT
    // -------------------------------------------------------------
    public function tables()
    {
        DiningTable::syncAllReservationWindows();

        $tables = DiningTable::with([
            'activeOrder.user',
            'activeReservation',
            'orders' => function ($q) {
                $q->latest()->take(5);
            },
        ])->get();

        $reservationsHistory = TableReservation::with('table')
            ->latest()
            ->take(20)
            ->get();

        return view('admin.tables.index', compact('tables', 'reservationsHistory'));
    }

    public function storeTable(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:50|unique:dining_tables,table_number',
            'capacity' => 'required|integer|min:1|max:50',
        ]);

        $validated['status'] = 'available';

        $table = DiningTable::create($validated);

        ActivityLog::record(
            'crear_mesa',
            'Mesas y Reservas',
            "Creó la mesa '{$table->table_number}' con capacidad para {$table->capacity} personas.",
            'DiningTable',
            $table->table_number
        );

        return redirect()->route('admin.tables.index')
            ->with('success', "Mesa '{$validated['table_number']}' creada exitosamente.");
    }

    public function updateTable(Request $request, DiningTable $table)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:50|unique:dining_tables,table_number,' . $table->id,
            'capacity' => 'required|integer|min:1|max:50',
            'status' => 'required|in:available,occupied,reserved',
        ]);

        $table->update($validated);

        ActivityLog::record(
            'editar_mesa',
            'Mesas y Reservas',
            "Modificó la mesa '{$table->table_number}' (Capacidad: {$table->capacity}, Estado: {$table->status}).",
            'DiningTable',
            $table->table_number
        );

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

        ActivityLog::record(
            'eliminar_mesa',
            'Mesas y Reservas',
            "Eliminó la mesa '{$tableName}' del salón.",
            'DiningTable',
            $tableName
        );

        return redirect()->route('admin.tables.index')
            ->with('success', "Mesa '{$tableName}' eliminada.");
    }

    /**
     * Requirement:
     * "que el administrador pueda poner las mesas en estado reservado donde pueda ingresar
     *  el nombre de la persona que hizo la reserva, su numero de celular, la hora de la reserva, el numero de comensales"
     */
    public function storeReservation(Request $request)
    {
        $validated = $request->validate([
            'dining_table_id' => 'required|exists:dining_tables,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:40',
            'reservation_date' => 'nullable|date',
            'reservation_time' => 'required|string|max:40',
            'guests_count' => 'required|integer|min:1|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        $table = DiningTable::findOrFail($validated['dining_table_id']);

        if ($table->activeOrders()->exists()) {
            return back()->with('error', "No se puede reservar la '{$table->table_number}' porque actualmente tiene comandas activas en curso.");
        }

        $now = Carbon::now();
        $reservationDate = $validated['reservation_date'] ?? $now->toDateString();
        $scheduledAt = Carbon::parse("{$reservationDate} {$validated['reservation_time']}");

        // Validate that reservation date/time is not behind the real-time Peru clock
        if ($scheduledAt->lt($now->copy()->startOfMinute())) {
            return back()
                ->withInput()
                ->withErrors(['reservation_time' => "No se pueden registrar reservas para fechas u horas anteriores a la hora en tiempo real ({$now->format('d/m/Y H:i')})."])
                ->with('error', "No se pueden registrar reservas para fechas u horas anteriores a la hora en tiempo real de Perú ({$now->format('d/m/Y H:i')}).");
        }

        // If table already had an active reservation for this same date, mark previous as cancelled/replaced
        $table->reservations()
            ->where('status', TableReservation::STATUS_RESERVED)
            ->whereDate('reservation_date', $reservationDate)
            ->update([
                'status' => TableReservation::STATUS_CANCELLED,
                'resolved_at' => Carbon::now(),
            ]);

        $reservation = TableReservation::create([
            'dining_table_id' => $table->id,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'reservation_date' => $reservationDate,
            'reservation_time' => $validated['reservation_time'],
            'guests_count' => $validated['guests_count'],
            'status' => TableReservation::STATUS_RESERVED,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Table is ONLY blocked ('reserved') starting 20 minutes before the reservation date and time
        $table->syncAvailability();

        ActivityLog::record(
            'crear_reserva',
            'Mesas y Reservas',
            "Registró reserva en {$table->table_number} para {$validated['customer_name']} (Cel: {$validated['customer_phone']}, {$validated['guests_count']} comensales) el {$reservationDate} a las {$validated['reservation_time']}.",
            'TableReservation',
            $table->table_number
        );

        $blockNotice = $reservation->isWithinBlockingWindow()
            ? 'La mesa ya se encuentra dentro de los 20 minutos previos y ha quedado bloqueada.'
            : 'La mesa permanecerá libre y se bloqueará automáticamente 20 minutos antes de la fecha y hora de la reserva.';

        return back()->with(
            'success',
            "¡Reserva registrada en {$table->table_number} para {$validated['customer_name']} el {$reservationDate} a las {$validated['reservation_time']} ({$validated['guests_count']} comensales)! {$blockNotice}"
        );
    }

    /**
     * Requirement:
     * "y la posibilidad de cancelar la reserva o poner el estado de la reserva como recibido (sentados) o que no llegaron (no show)."
     */
    public function updateReservationStatus(Request $request, TableReservation $reservation)
    {
        $validated = $request->validate([
            'status' => 'required|in:seated,cancelled,no_show,reserved',
        ]);

        $newStatus = $validated['status'];
        $reservation->status = $newStatus;
        $reservation->resolved_at = $newStatus === TableReservation::STATUS_RESERVED ? null : Carbon::now();
        $reservation->save();

        $table = $reservation->table;
        if ($table) {
            $table->syncAvailability();
        }

        ActivityLog::record(
            'cambiar_estado_reserva',
            'Mesas y Reservas',
            "Cambió el estado de la reserva de {$reservation->customer_name} en " . ($table?->table_number ?? 'Mesa') . " a '{$newStatus}'.",
            'TableReservation',
            $table?->table_number
        );

        $statusMessages = [
            TableReservation::STATUS_SEATED => "Reserva de {$reservation->customer_name} marcada como RECIBIDO (Sentados). La {$table?->table_number} está lista para tomar su comanda.",
            TableReservation::STATUS_CANCELLED => "Reserva de {$reservation->customer_name} CANCELADA. La {$table?->table_number} ha quedado libre.",
            TableReservation::STATUS_NO_SHOW => "Reserva de {$reservation->customer_name} marcada como NO LLEGARON (No Show). La {$table?->table_number} ha quedado libre.",
            TableReservation::STATUS_RESERVED => "Reserva de {$reservation->customer_name} reactivada en la {$table?->table_number}.",
        ];

        return back()->with('success', $statusMessages[$newStatus] ?? 'Estado de la reserva actualizado.');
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

        $newWaiter = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'waiter',
        ]);

        ActivityLog::record(
            'crear_mozo',
            'Personal Mozos',
            "Registró al nuevo mozo '{$newWaiter->name}' ({$newWaiter->email}).",
            'User',
            $newWaiter->name
        );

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

        ActivityLog::record(
            'editar_mozo',
            'Personal Mozos',
            "Actualizó los datos del mozo '{$waiter->name}' ({$waiter->email}).",
            'User',
            $waiter->name
        );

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

        ActivityLog::record(
            'eliminar_mozo',
            'Personal Mozos',
            "Eliminó al mozo '{$name}' del sistema.",
            'User',
            $name
        );

        return redirect()->route('admin.waiters.index')
            ->with('success', "Mozo '{$name}' eliminado del sistema.");
    }

    // -------------------------------------------------------------
    // FULL STAFF MANAGEMENT (MOZOS, COCINEROS, BARTENDERS, CAJEROS)
    // -------------------------------------------------------------
    public function staff(Request $request)
    {
        $roleFilter = $request->get('role', 'all');
        if (! in_array($roleFilter, array_merge(['all'], User::STAFF_ROLES), true)) {
            $roleFilter = 'all';
        }

        $countsRaw = User::whereIn('role', User::STAFF_ROLES)
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = [
            'waiter' => (int) ($countsRaw['waiter'] ?? 0),
            'cook' => (int) ($countsRaw['cook'] ?? 0),
            'bartender' => (int) ($countsRaw['bartender'] ?? 0),
            'cashier' => (int) ($countsRaw['cashier'] ?? 0),
        ];
        $roleCounts['all'] = array_sum($roleCounts);

        $query = User::whereIn('role', User::STAFF_ROLES)
            ->withCount([
                'orders',
                'orders as active_orders_count' => function ($q) {
                    $q->whereIn('status', ['pending', 'cooking', 'ready']);
                },
                'waiterCollections as pending_collections_count' => function ($q) {
                    $q->where('status', CashCollection::STATUS_PENDING);
                },
                'cashierCollections as received_collections_count' => function ($q) {
                    $q->where('status', CashCollection::STATUS_RECEIVED);
                },
            ])
            ->withSum('orders as total_sales', 'total')
            ->withSum(['cashierCollections as total_cash_received' => function ($q) {
                $q->where('status', CashCollection::STATUS_RECEIVED);
            }], 'amount');

        if ($roleFilter !== 'all') {
            $query->where('role', $roleFilter);
        }

        $staff = $query
            ->orderByRaw("CASE role WHEN 'waiter' THEN 1 WHEN 'cook' THEN 2 WHEN 'bartender' THEN 3 WHEN 'cashier' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        return view('admin.staff.index', compact('staff', 'roleFilter', 'roleCounts'));
    }

    public function storeStaff(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:' . implode(',', User::STAFF_ROLES),
        ], [
            'role.in' => 'El rol seleccionado no es válido. Debe ser Mozo, Cocinero, Bartender o Cajero.',
        ]);

        $member = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        ActivityLog::record(
            'crear_personal',
            'Personal',
            "Registró a '{$member->name}' ({$member->email}) con el rol {$member->role_label}.",
            'User',
            $member->name
        );

        return redirect()->route('admin.staff.index', ['role' => $validated['role']])
            ->with('success', "{$member->role_label} '{$member->name}' registrado exitosamente con acceso restringido a su módulo.");
    }

    public function updateStaff(Request $request, User $member)
    {
        if (! in_array($member->role, User::STAFF_ROLES, true)) {
            abort(403, 'Solo se puede editar personal operativo (Mozos, Cocineros, Bartenders o Cajeros).');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $member->id,
            'role' => 'required|in:' . implode(',', User::STAFF_ROLES),
            'password' => 'nullable|string|min:6',
        ]);

        $oldRoleLabel = $member->role_label;
        $member->name = $validated['name'];
        $member->email = $validated['email'];
        $member->role = $validated['role'];

        if (! empty($validated['password'])) {
            $member->password = Hash::make($validated['password']);
        }

        $member->save();

        ActivityLog::record(
            'editar_personal',
            'Personal',
            "Actualizó a '{$member->name}' ({$member->email}) - Rol: {$oldRoleLabel} → {$member->role_label}.",
            'User',
            $member->name
        );

        return redirect()->route('admin.staff.index', ['role' => $member->role])
            ->with('success', "Datos de '{$member->name}' ({$member->role_label}) actualizados correctamente.");
    }

    public function deleteStaff(User $member)
    {
        if (! in_array($member->role, User::STAFF_ROLES, true)) {
            abort(403, 'Solo se puede eliminar personal operativo (Mozos, Cocineros, Bartenders o Cajeros).');
        }

        $activeOrdersCount = $member->orders()->whereIn('status', ['pending', 'cooking', 'ready'])->count();
        if ($activeOrdersCount > 0) {
            return back()->with('error', "No se puede eliminar a '{$member->name}' porque tiene {$activeOrdersCount} comanda(s) activas.");
        }

        $pendingCollectionsCount = $member->waiterCollections()->where('status', CashCollection::STATUS_PENDING)->count();
        if ($pendingCollectionsCount > 0) {
            return back()->with('error', "No se puede eliminar a '{$member->name}' porque tiene {$pendingCollectionsCount} cobro(s) pendiente(s) de rendir en caja.");
        }

        $name = $member->name;
        $roleLabel = $member->role_label;
        $member->delete();

        ActivityLog::record(
            'eliminar_personal',
            'Personal',
            "Eliminó al {$roleLabel} '{$name}' del sistema.",
            'User',
            $name
        );

        return redirect()->route('admin.staff.index')
            ->with('success', "{$roleLabel} '{$name}' eliminado del sistema.");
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

        ActivityLog::record(
            'actualizar_semaforo',
            'Configuración',
            "Actualizó las reglas del semáforo de cocina/bar (Amarillo: {$validated['timer_yellow_minutes']} min, Rojo: {$validated['timer_red_minutes']} min).",
            'RestaurantSetting',
            $validated['restaurant_name']
        );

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
                'Total (S/.)',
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
    // CANCELLATIONS & DELETIONS AUTHORIZATION & AUDIT FOR ADMIN
    // -------------------------------------------------------------
    public function cancellations(Request $request)
    {
        $query = CancellationLog::with('user');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('table_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhere('waiter_name', 'like', "%{$search}%");
            });
        }

        $totalDeductedAmount = (float) CancellationLog::where('status', CancellationLog::STATUS_APPROVED)->sum('amount');
        $pendingCount = CancellationLog::where('status', CancellationLog::STATUS_PENDING)->count();
        $cancellations = $query->latest()->paginate(20)->withQueryString();
        $waiters = User::where('role', 'waiter')->get();

        return view('admin.cancellations.index', compact('cancellations', 'waiters', 'totalDeductedAmount', 'pendingCount'));
    }

    /**
     * Requirement: "ademas que se puedan sacar reportes en excel de las eliminaciones."
     * Generates an Excel-compatible CSV with UTF-8 BOM for all dish deletions and order cancellations.
     */
    public function exportCancellationsExcel(Request $request): StreamedResponse
    {
        $query = CancellationLog::with('user');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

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

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('table_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhere('waiter_name', 'like', "%{$search}%");
            });
        }

        $cancellations = $query->latest()->get();
        $filename = 'Reporte_Eliminaciones_y_Anulaciones_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($cancellations) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel automatically recognizes encoding and special characters (tildes, ñ)
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID Registro',
                'Fecha Solicitud',
                'Hora Solicitud',
                'Tipo de Solicitud',
                'N° Comanda',
                'Mesa',
                'Mozo Solicitante',
                'Detalle Eliminado / Anulado',
                'Cantidad',
                'Monto (S/.)',
                'Justificación del Mozo',
                'Estado de Autorización',
                'Nota del Administrador',
                'Fecha y Hora de Resolución',
            ], ';');

            foreach ($cancellations as $log) {
                $typeLabel = $log->type === 'order' ? 'Comanda Entera' : 'Plato Individual (1x)';
                $statusLabel = match ($log->status) {
                    CancellationLog::STATUS_APPROVED => 'Aprobada (Eliminado)',
                    CancellationLog::STATUS_REJECTED => 'Rechazada (Continúa activo)',
                    default => 'En análisis (Pendiente)',
                };

                fputcsv($handle, [
                    $log->id,
                    $log->created_at->format('Y-m-d'),
                    $log->created_at->format('H:i:s'),
                    $typeLabel,
                    $log->order_number,
                    $log->table_name,
                    $log->waiter_name,
                    $log->description,
                    $log->quantity,
                    number_format((float) $log->amount, 2, '.', ''),
                    $log->reason ?: 'Sin justificación',
                    $statusLabel,
                    $log->admin_notes ?: 'N/A',
                    $log->resolved_at ? $log->resolved_at->format('Y-m-d H:i:s') : 'Pendiente',
                ], ';');
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Requirement:
     * "ahora para que una comanda o plato se elimine de la comanda, el Administrador deberá autorizar la eliminacion de ese plato o comanda en tiempo real
     *  y en cuanto el Administrador decida si es Aprobada la eliminacion o es Rechazada, debera informar al mozo del estado de su pedido inmediatamente y en tiempo real."
     */
    public function approveCancellation(Request $request, CancellationLog $cancellation)
    {
        if ($cancellation->status !== CancellationLog::STATUS_PENDING) {
            return back()->with('error', 'Esta solicitud ya fue procesada anteriormente.');
        }

        DB::transaction(function () use ($cancellation, $request) {
            if ($cancellation->type === 'item') {
                $item = $cancellation->order_item_id ? OrderItem::find($cancellation->order_item_id) : null;
                $order = $cancellation->order_id ? Order::find($cancellation->order_id) : ($item ? $item->order : null);
                $table = $order ? $order->table : null;

                if ($item) {
                    $item->delete();
                }

                if ($order) {
                    if ($order->items()->count() === 0) {
                        $order->delete();
                    } else {
                        $order->recalculateTotal();
                        $order->syncStatusFromItems();
                    }
                }

                if ($table) {
                    $table->syncAvailability();
                }
            } elseif ($cancellation->type === 'order') {
                $order = $cancellation->order_id ? Order::find($cancellation->order_id) : Order::where('order_number', $cancellation->order_number)->first();
                $table = $order ? $order->table : null;

                if ($order) {
                    // Resolve any other pending item requests for this same order
                    CancellationLog::where('order_id', $order->id)
                        ->where('id', '!=', $cancellation->id)
                        ->where('status', CancellationLog::STATUS_PENDING)
                        ->update([
                            'status' => CancellationLog::STATUS_APPROVED,
                            'resolved_at' => Carbon::now(),
                            'admin_notes' => 'Incluido en anulación de comanda entera',
                            'waiter_ack' => true,
                        ]);

                    $order->delete();
                }

                if ($table) {
                    $table->syncAvailability();
                }
            }

            $cancellation->status = CancellationLog::STATUS_APPROVED;
            $cancellation->resolved_at = Carbon::now();
            $cancellation->admin_notes = $request->input('admin_notes', 'Eliminación autorizada por el Administrador');
            $cancellation->waiter_ack = false;
            $cancellation->save();

            ActivityLog::record(
                'aprobar_eliminacion',
                'Eliminaciones',
                "APROBÓ la eliminación de '{$cancellation->description}' (-S/. " . number_format((float) $cancellation->amount, 2) . ") de la comanda {$cancellation->order_number} ({$cancellation->table_name}) solicitada por {$cancellation->waiter_name}.",
                'CancellationLog',
                $cancellation->order_number
            );
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Eliminación de {$cancellation->description} ({$cancellation->order_number}) APROBADA. Se notificó al mozo y se recalculó la cuenta en tiempo real.",
            ]);
        }

        return back()->with(
            'success',
            "✅ Eliminación APROBADA: Se eliminó {$cancellation->description} de {$cancellation->order_number}, se recalculó la cuenta de la {$cancellation->table_name} y se notificó en tiempo real al mozo {$cancellation->waiter_name}."
        );
    }

    /**
     * Administrator REJECTS the cancellation/deletion request.
     * The dish or order remains active and the waiter is notified immediately in real time.
     */
    public function rejectCancellation(Request $request, CancellationLog $cancellation)
    {
        if ($cancellation->status !== CancellationLog::STATUS_PENDING) {
            return back()->with('error', 'Esta solicitud ya fue procesada anteriormente.');
        }

        $cancellation->status = CancellationLog::STATUS_REJECTED;
        $cancellation->resolved_at = Carbon::now();
        $cancellation->admin_notes = $request->input('admin_notes', 'Solicitud rechazada por el Administrador');
        $cancellation->waiter_ack = false;
        $cancellation->save();

        ActivityLog::record(
            'rechazar_eliminacion',
            'Eliminaciones',
            "RECHAZÓ la solicitud de eliminación de '{$cancellation->description}' en la comanda {$cancellation->order_number} ({$cancellation->table_name}) solicitada por {$cancellation->waiter_name}.",
            'CancellationLog',
            $cancellation->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Solicitud de eliminación de {$cancellation->description} RECHAZADA. Se notificó al mozo en tiempo real.",
            ]);
        }

        return back()->with(
            'success',
            "❌ Solicitud RECHAZADA: El plato/comanda {$cancellation->order_number} continúa activo y se ha informado en tiempo real al mozo {$cancellation->waiter_name}."
        );
    }

    // -------------------------------------------------------------
    // SYSTEM ACTIVITY / AUDIT LOGS (EXCLUSIVE FOR ADMINISTRATOR)
    // -------------------------------------------------------------
    public function activityLogs(Request $request)
    {
        $query = ActivityLog::query();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('role')) {
            $query->where('user_role', $request->role);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('module', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('target_ref', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest()->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get();
        $modules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');

        return view('admin.activity.index', compact('logs', 'users', 'modules'));
    }

    public function exportActivityLogsExcel(Request $request): StreamedResponse
    {
        $query = ActivityLog::query();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('role')) {
            $query->where('user_role', $request->role);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('module', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('target_ref', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest()->get();
        $filename = 'Bitacora_Actividad_Usuarios_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID',
                'Fecha (Perú)',
                'Hora (Perú)',
                'Usuario',
                'Correo',
                'Rol',
                'Módulo',
                'Acción Realizada',
                'Detalle Completo de la Acción',
                'Referencia',
                'Dirección IP',
            ], ';');

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->created_at->format('Y-m-d'),
                    $log->created_at->format('H:i:s'),
                    $log->user_name,
                    $log->user_email ?: 'N/A',
                    $log->role_label,
                    $log->module,
                    $log->action_label,
                    $log->description,
                    $log->target_ref ?: 'N/A',
                    $log->ip_address ?: '127.0.0.1',
                ], ';');
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Real-time polling API for the Admin panel (Dashboard, Comandas, Anulaciones, Mesas).
     */
    public function apiLiveData()
    {
        DiningTable::syncAllReservationWindows();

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
            'reserved_tables' => DiningTable::where('status', 'reserved')->count(),
            'reservations_count' => TableReservation::count(),
            'total_waiters' => User::where('role', 'waiter')->count(),
            'total_staff' => User::whereIn('role', User::STAFF_ROLES)->count(),
            'pending_cash_count' => CashCollection::where('status', CashCollection::STATUS_PENDING)->count(),
            'received_cash_today' => CashCollection::where('status', CashCollection::STATUS_RECEIVED)->whereDate('received_at', $today)->sum('amount'),
            'cancellations_count' => CancellationLog::count(),
            'pending_cancellations_count' => CancellationLog::where('status', CancellationLog::STATUS_PENDING)->count(),
            'cancellations_amount' => number_format((float) CancellationLog::where('status', CancellationLog::STATUS_APPROVED)->sum('amount'), 2),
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

        $recentCancellations = CancellationLog::latest('updated_at')
            ->take(12)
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
                    'status' => $log->status,
                    'status_label' => $log->status_label,
                    'time' => $log->created_at->format('H:i:s'),
                    'date' => $log->created_at->format('d/m/Y'),
                    'updated_at' => $log->updated_at?->timestamp,
                ];
            });

        $reservationsSnapshot = TableReservation::latest('updated_at')
            ->take(15)
            ->get()
            ->map(fn($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'is_blocking' => $r->isWithinBlockingWindow(),
                'updated_at' => $r->updated_at?->timestamp,
            ]);

        // Active 20-minute reservation alerts for today's date (Real-time notification to Admin)
        $imminentReservations = TableReservation::getActiveTwentyMinuteAlerts()
            ->map(fn(TableReservation $r) => [
                'id' => $r->id,
                'table_id' => $r->dining_table_id,
                'table_name' => $r->table?->table_number ?? 'Mesa',
                'customer_name' => $r->customer_name,
                'customer_phone' => $r->customer_phone,
                'reservation_date' => $r->reservation_date,
                'reservation_time' => $r->reservation_time,
                'guests_count' => $r->guests_count,
                'notes' => $r->notes,
                'minutes_remaining' => $r->minutes_remaining,
                'status_url' => route('admin.reservations.status', $r),
            ]);

        $signature = md5(json_encode([
            'stats' => $stats,
            'orders' => $recentOrders,
            'cancellations' => $recentCancellations,
            'reservations' => $reservationsSnapshot,
            'imminent_reservations' => $imminentReservations,
            'activity_count' => ActivityLog::count(),
        ]));

        return response()->json([
            'success' => true,
            'signature' => $signature,
            'stats' => $stats,
            'recent_orders' => $recentOrders,
            'recent_cancellations' => $recentCancellations,
            'imminent_reservations' => $imminentReservations,
        ]);
    }
}
