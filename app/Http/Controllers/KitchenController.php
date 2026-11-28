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

class KitchenController extends Controller
{
    public function index()
    {
        $settings = RestaurantSetting::getSettings();

        $activeOrders = Order::with(['kitchenItems.dish', 'user', 'table'])
            ->where('status', '!=', Order::STATUS_PAID)
            ->where(function ($q) {
                $q->whereHas('items', function ($iq) {
                    $iq->where('destination', Category::DEST_KITCHEN)
                       ->where('status', '!=', 'ready');
                })->orWhere(function ($oq) {
                    $oq->where('status', Order::STATUS_COOKING)
                       ->doesntHave('items');
                });
            })
            ->orderBy('created_at', 'asc')
            ->get();

        $dispatchedToday = Order::with(['kitchenItems.dish', 'user', 'table'])
            ->where(function ($q) {
                $q->whereHas('items', function ($iq) {
                    $iq->where('destination', Category::DEST_KITCHEN)
                       ->where('status', 'ready');
                })->orWhere(function ($oq) {
                    $oq->whereIn('status', [Order::STATUS_READY, Order::STATUS_PAID])
                       ->doesntHave('items');
                });
            })
            ->whereDate('updated_at', Carbon::today())
            ->latest('updated_at')
            ->take(12)
            ->get();

        // Only show cancellation notices from the last 30 minutes in Kitchen (they remain permanently in Admin)
        $recentCancellations = CancellationLog::whereIn('status', [CancellationLog::STATUS_PENDING, CancellationLog::STATUS_APPROVED])
            ->where('updated_at', '>=', Carbon::now()->subMinutes(30))
            ->latest('updated_at')
            ->take(8)
            ->get();

        return view('kitchen.index', compact('activeOrders', 'dispatchedToday', 'recentCancellations', 'settings'));
    }

    /**
     * Real-time polling API for the Kitchen Display System (KDS).
     * Returns active kitchen orders AND real-time cancellations/deleted dishes with justification.
     */
    public function apiOrders()
    {
        $settings = RestaurantSetting::getSettings();
        $yellow = $settings->timer_yellow_minutes;
        $red = $settings->timer_red_minutes;

        $orders = Order::with(['kitchenItems', 'user'])
            ->where('status', '!=', Order::STATUS_PAID)
            ->where(function ($q) {
                $q->whereHas('items', function ($iq) {
                    $iq->where('destination', Category::DEST_KITCHEN)
                       ->where('status', '!=', 'ready');
                })->orWhere(function ($oq) {
                    $oq->where('status', Order::STATUS_COOKING)
                       ->doesntHave('items');
                });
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

                // Only show kitchen items pending preparation
                $kitchenItems = $order->kitchenItems->where('status', '!=', 'ready')->values();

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
                    'items' => $kitchenItems->map(function (OrderItem $item) {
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
     * Cook dispatches the kitchen items of the order.
     */
    public function dispatchOrder(Request $request, Order $order)
    {
        $now = Carbon::now();

        if ($order->items()->count() === 0) {
            $order->status = Order::STATUS_READY;
            $order->dispatched_at = $now;
            $order->save();
        } else {
            $order->items()
                ->where('destination', Category::DEST_KITCHEN)
                ->update([
                    'status' => 'ready',
                    'dispatched_at' => $now,
                ]);

            $order->syncStatusFromItems();
        }

        ActivityLog::record(
            'despachar_cocina',
            'Cocina (KDS)',
            "Despachó los platos de cocina de la comanda {$order->order_number} ({$order->table_name}).",
            'Order',
            $order->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "¡Platos de cocina de la comanda {$order->order_number} despachados!",
                'order_id' => $order->id,
            ]);
        }

        return back()->with('success', "¡Platos de cocina de {$order->order_number} marcados como listos para servir!");
    }

    /**
     * Revert dispatched kitchen items back to cooking.
     */
    public function revertOrder(Request $request, Order $order)
    {
        if ($order->items()->count() === 0) {
            $order->status = Order::STATUS_COOKING;
            $order->dispatched_at = null;
            $order->save();
        } else {
            $order->items()
                ->where('destination', Category::DEST_KITCHEN)
                ->update([
                    'status' => 'pending',
                    'dispatched_at' => null,
                ]);

            $order->syncStatusFromItems();
        }

        ActivityLog::record(
            'revertir_cocina',
            'Cocina (KDS)',
            "Devolvió los platos de la comanda {$order->order_number} ({$order->table_name}) a preparación en cocina.",
            'Order',
            $order->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Comanda {$order->order_number} devuelta a cocina.",
            ]);
        }

        return back()->with('success', "Comanda {$order->order_number} devuelta a preparación en cocina.");
    }
}
