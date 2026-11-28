<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CancellationLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BarController extends Controller
{
    public function index()
    {
        $settings = RestaurantSetting::getSettings();

        $activeOrders = Order::with(['barItems.dish', 'user', 'table'])
            ->where('status', '!=', Order::STATUS_PAID)
            ->whereHas('items', function ($iq) {
                $iq->where('destination', Category::DEST_BAR)
                   ->where('status', '!=', 'ready');
            })
            ->orderBy('created_at', 'asc')
            ->get();

        $dispatchedToday = Order::with(['barItems.dish', 'user', 'table'])
            ->whereHas('items', function ($iq) {
                $iq->where('destination', Category::DEST_BAR)
                   ->where('status', 'ready');
            })
            ->whereDate('updated_at', Carbon::today())
            ->latest('updated_at')
            ->take(12)
            ->get();

        // Only show cancellation notices from the last 30 minutes in Bar (they remain permanently in Admin)
        $recentCancellations = CancellationLog::whereIn('status', [CancellationLog::STATUS_PENDING, CancellationLog::STATUS_APPROVED])
            ->where('updated_at', '>=', Carbon::now()->subMinutes(30))
            ->latest('updated_at')
            ->take(8)
            ->get();

        return view('bar.index', compact('activeOrders', 'dispatchedToday', 'recentCancellations', 'settings'));
    }

    /**
     * Real-time polling API for the Bar Display System (Bebidas, Cócteles, Limonadas, etc.).
     * Returns active bar orders AND real-time cancellations/deleted items with justification.
     */
    public function apiOrders()
    {
        $settings = RestaurantSetting::getSettings();
        $yellow = $settings->timer_yellow_minutes;
        $red = $settings->timer_red_minutes;

        $orders = Order::with(['barItems', 'user'])
            ->where('status', '!=', Order::STATUS_PAID)
            ->whereHas('items', function ($iq) {
                $iq->where('destination', Category::DEST_BAR)
                   ->where('status', '!=', 'ready');
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (Order $order) use ($yellow, $red) {
                $now = Carbon::now();
                $elapsedSeconds = (int) $order->created_at->diffInSeconds($now);
                $elapsedMinutes = (int) floor($elapsedSeconds / 60);

                $timerStatus = 'white';
                if ($elapsedMinutes < $yellow) {
                    $timerStatus = 'white';
                } elseif ($elapsedMinutes <= $red) {
                    $timerStatus = 'yellow';
                } else {
                    $timerStatus = 'red';
                }

                // Only show bar items pending preparation
                $barItems = $order->barItems->where('status', '!=', 'ready')->values();

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'table_name' => $order->table_name,
                    'waiter_name' => $order->user ? $order->user->name : 'Mozo',
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'notes' => $order->notes,
                    'created_at' => $order->created_at->toIso8601String(),
                    'created_time' => $order->created_at->format('H:i'),
                    'elapsed_seconds' => $elapsedSeconds,
                    'elapsed_minutes' => $elapsedMinutes,
                    'timer_status' => $timerStatus,
                    'items' => $barItems->map(function (OrderItem $item) {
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

        $now = Carbon::now();
        $cancellations = CancellationLog::whereIn('status', [CancellationLog::STATUS_PENDING, CancellationLog::STATUS_APPROVED])
            ->where('updated_at', '>=', $now->copy()->subMinutes(30))
            ->latest('updated_at')
            ->take(8)
            ->get()
            ->map(function (CancellationLog $log) use ($now) {
                $elapsedMin = (int) floor($log->updated_at->diffInSeconds($now) / 60);
                return [
                    'id' => $log->id,
                    'type' => $log->type,
                    'type_label' => $log->type_label,
                    'status' => $log->status,
                    'status_label' => $log->status_label,
                    'order_number' => $log->order_number,
                    'table_name' => $log->table_name,
                    'waiter_name' => $log->waiter_name,
                    'description' => $log->description,
                    'amount' => number_format($log->amount, 2),
                    'reason' => $log->reason,
                    'time' => $log->updated_at->format('H:i:s'),
                    'remaining_minutes' => max(1, 30 - $elapsedMin),
                ];
            });

        return response()->json([
            'success' => true,
            'timestamp' => now()->timestamp,
            'settings' => [
                'timer_yellow_minutes' => $yellow,
                'timer_red_minutes' => $red,
            ],
            'orders' => $orders,
            'count' => $orders->count(),
            'cancellations' => $cancellations,
        ]);
    }

    /**
     * Bartender dispatches the bar items (drinks/cocktails/lemonades) of the order.
     */
    public function dispatchOrder(Request $request, Order $order)
    {
        $now = Carbon::now();

        $order->items()
            ->where('destination', Category::DEST_BAR)
            ->update([
                'status' => 'ready',
                'dispatched_at' => $now,
            ]);

        $order->syncStatusFromItems();

        ActivityLog::record(
            'despachar_bar',
            'Bar (KDS)',
            "Despachó las bebidas/cócteles de la comanda {$order->order_number} ({$order->table_name}) en Bar.",
            'Order',
            $order->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "¡Bebidas de la comanda {$order->order_number} despachadas en Bar!",
                'order_id' => $order->id,
            ]);
        }

        return back()->with('success', "¡Bebidas de {$order->order_number} listas para servir!");
    }

    /**
     * Revert dispatched bar items back to pending preparation.
     */
    public function revertOrder(Request $request, Order $order)
    {
        $order->items()
            ->where('destination', Category::DEST_BAR)
            ->update([
                'status' => 'pending',
                'dispatched_at' => null,
            ]);

        $order->syncStatusFromItems();

        ActivityLog::record(
            'revertir_bar',
            'Bar (KDS)',
            "Devolvió las bebidas de la comanda {$order->order_number} ({$order->table_name}) a preparación en Bar.",
            'Order',
            $order->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Bebidas de la comanda {$order->order_number} devueltas a Bar.",
            ]);
        }

        return back()->with('success', "Bebidas de la comanda {$order->order_number} devueltas a preparación en Bar.");
    }
}
