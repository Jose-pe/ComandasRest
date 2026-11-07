<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index()
    {
        $activeOrders = Order::with(['items.dish', 'user', 'table'])
            ->whereIn('status', ['pending', 'cooking'])
            ->orderBy('created_at', 'asc') // Oldest first (FIFO)
            ->get();

        $dispatchedToday = Order::with(['items.dish', 'user', 'table'])
            ->where('status', 'ready')
            ->whereDate('updated_at', Carbon::today())
            ->latest('dispatched_at')
            ->take(12)
            ->get();

        return view('kitchen.index', compact('activeOrders', 'dispatchedToday'));
    }

    /**
     * Real-time polling API for the Kitchen Display System (KDS).
     * Returns pending and cooking orders with exact elapsed seconds and timer category.
     */
    public function apiOrders()
    {
        $orders = Order::with(['items', 'user'])
            ->whereIn('status', ['pending', 'cooking'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (Order $order) {
                $now = Carbon::now();
                $elapsedSeconds = (int) $order->created_at->diffInSeconds($now);
                $elapsedMinutes = (int) floor($elapsedSeconds / 60);

                // Timing Rule:
                // 1 - 10 min: white
                // 10 - 15 min: yellow
                // > 15 min: red
                $timerStatus = 'white';
                if ($elapsedMinutes < 10) {
                    $timerStatus = 'white';
                } elseif ($elapsedMinutes <= 15) {
                    $timerStatus = 'yellow';
                } else {
                    $timerStatus = 'red';
                }

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'table_name' => $order->table_name,
                    'waiter_name' => $order->user ? $order->user->name : 'Mozo',
                    'status' => $order->status,
                    'notes' => $order->notes,
                    'created_at' => $order->created_at->toIso8601String(),
                    'created_time' => $order->created_at->format('H:i'),
                    'elapsed_seconds' => $elapsedSeconds,
                    'elapsed_minutes' => $elapsedMinutes,
                    'timer_status' => $timerStatus,
                    'items' => $order->items->map(function (OrderItem $item) {
                        return [
                            'id' => $item->id,
                            'dish_name' => $item->dish_name,
                            'quantity' => $item->quantity,
                            'notes' => $item->notes,
                            'status' => $item->status,
                        ];
                    }),
                ];
            });

        return response()->json([
            'success' => true,
            'timestamp' => now()->timestamp,
            'orders' => $orders,
            'count' => $orders->count(),
        ]);
    }

    /**
     * Cook dispatches the order.
     */
    public function dispatchOrder(Request $request, Order $order)
    {
        $order->status = 'ready';
        $order->dispatched_at = Carbon::now();
        $order->save();

        // Also mark all items as ready
        $order->items()->update(['status' => 'ready']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "¡Comanda {$order->order_number} despachada con éxito!",
                'order_id' => $order->id,
            ]);
        }

        return back()->with('success', "¡Comanda {$order->order_number} despachada!");
    }

    /**
     * Revert dispatched order back to cooking if clicked accidentally.
     */
    public function revertOrder(Request $request, Order $order)
    {
        $order->status = 'cooking';
        $order->dispatched_at = null;
        $order->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Comanda {$order->order_number} devuelta a cocina.",
            ]);
        }

        return back()->with('success', "Comanda {$order->order_number} devuelta a preparación.");
    }
}
