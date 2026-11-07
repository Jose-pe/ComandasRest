<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WaiterController extends Controller
{
    public function dashboard()
    {
        $tables = DiningTable::with(['activeOrder.user', 'activeOrder.items'])->get();

        $myActiveOrdersCount = Order::where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'cooking', 'ready'])
            ->count();

        $myReadyToDeliverCount = Order::where('user_id', Auth::id())
            ->where('status', 'ready')
            ->count();

        return view('waiter.dashboard', compact('tables', 'myActiveOrdersCount', 'myReadyToDeliverCount'));
    }

    public function createOrder(Request $request, DiningTable $table)
    {
        $categories = Category::with(['dishes' => function ($q) {
            $q->where('is_available', true);
        }])->orderBy('sort_order')->get();

        return view('waiter.create-order', compact('table', 'categories'));
    }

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

        $order = DB::transaction(function () use ($validated, $table) {
            // Generate sequential order code
            $nextId = (Order::max('id') ?? 0) + 1;
            $orderCode = 'CMD-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderCode,
                'dining_table_id' => $table->id,
                'table_name' => $table->table_number,
                'user_id' => Auth::id(),
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'total' => 0,
            ]);

            $total = 0;

            foreach ($validated['items'] as $itemData) {
                $dish = Dish::findOrFail($itemData['dish_id']);
                $subtotal = $dish->price * $itemData['quantity'];
                $total += $subtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'dish_id' => $dish->id,
                    'dish_name' => $dish->name,
                    'price' => $dish->price,
                    'quantity' => $itemData['quantity'],
                    'notes' => $itemData['notes'] ?? null,
                    'status' => 'pending',
                ]);
            }

            $order->total = $total;
            $order->save();

            // Mark table occupied
            $table->status = 'occupied';
            $table->save();

            return $order;
        });

        return redirect()->route('waiter.my-orders')
            ->with('success', "¡Comanda {$order->order_number} enviada a cocina con éxito!");
    }

    /**
     * Requirement: "los mozos solo puedan ver sus comandas"
     */
    public function myOrders(Request $request)
    {
        $status = $request->get('status', 'active');

        $query = Order::with(['items.dish', 'table'])
            ->where('user_id', Auth::id()); // STRICTLY waiter's own orders

        if ($status === 'active') {
            $query->whereIn('status', ['pending', 'cooking', 'ready']);
        } elseif ($status === 'ready') {
            $query->where('status', 'ready');
        } elseif ($status === 'delivered') {
            $query->where('status', 'delivered');
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('waiter.my-orders', compact('orders', 'status'));
    }

    public function markDelivered(Order $order)
    {
        // Ensure only the owner waiter (or admin) can mark it delivered
        if ($order->user_id !== Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'No puedes modificar una comanda que no te pertenece.');
        }

        $order->status = 'delivered';
        $order->save();

        // Check if table has other active orders, if not free the table
        $otherActiveOrders = Order::where('dining_table_id', $order->dining_table_id)
            ->whereIn('status', ['pending', 'cooking', 'ready'])
            ->exists();

        if (! $otherActiveOrders && $order->table) {
            $order->table->status = 'available';
            $order->table->save();
        }

        return back()->with('success', "Comanda {$order->order_number} marcada como entregada a los comensales.");
    }
}
