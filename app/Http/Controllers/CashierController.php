<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashCollection;
use App\Models\PosTerminal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashierController extends Controller
{
    /**
     * Main real-time Cashier workbench & Daily Cash Report.
     * Accessible ONLY to Cashiers and Administrators.
     */
    public function index(Request $request)
    {
        $selectedDate = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : Carbon::today()->toDateString();

        $statusFilter = $request->input('status', 'all');
        if (! in_array($statusFilter, ['all', CashCollection::STATUS_PENDING, CashCollection::STATUS_RECEIVED], true)) {
            $statusFilter = 'all';
        }

        $waiterFilter = $request->filled('waiter_id') ? (int) $request->input('waiter_id') : null;
        $cashierFilter = $request->filled('cashier_id') ? (int) $request->input('cashier_id') : null;

        // 1. All pending waiter collections awaiting acceptance into Caja (across dates so none is missed)
        $pendingCollections = CashCollection::with(['waiter', 'table', 'orders', 'posTerminal'])
            ->where('status', CashCollection::STATUS_PENDING)
            ->latest('collected_at')
            ->get();

        // 2. All collections of the selected date (for daily KPIs & breakdowns)
        $allDayCollections = CashCollection::with(['waiter', 'cashier', 'table', 'orders', 'posTerminal'])
            ->whereDate('collected_at', $selectedDate)
            ->latest('collected_at')
            ->get();

        // 3. Filtered daily table collections
        $dailyCollections = $allDayCollections->filter(function (CashCollection $c) use ($statusFilter, $waiterFilter, $cashierFilter) {
            if ($statusFilter !== 'all' && $c->status !== $statusFilter) {
                return false;
            }
            if ($waiterFilter && (int) $c->waiter_id !== $waiterFilter) {
                return false;
            }
            if ($cashierFilter && (int) $c->cashier_id !== $cashierFilter) {
                return false;
            }

            return true;
        })->values();

        // 4. Daily KPI statistics
        $dayReceived = $allDayCollections->where('status', CashCollection::STATUS_RECEIVED);
        $dayPending = $allDayCollections->where('status', CashCollection::STATUS_PENDING);

        $dayTipsTotal = (float) $allDayCollections->sum('tip_amount');
        $tipsRestaurantShare = round($dayTipsTotal * 0.30, 2);
        $tipsStaffPool = round($dayTipsTotal - $tipsRestaurantShare, 2);

        $staffMembers = User::whereIn('role', User::STAFF_ROLES)
            ->orderByRaw("CASE role WHEN 'waiter' THEN 1 WHEN 'cook' THEN 2 WHEN 'bartender' THEN 3 WHEN 'cashier' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role']);
        $staffCount = $staffMembers->count();
        $tipsPerStaff = $staffCount > 0 ? round($tipsStaffPool / $staffCount, 2) : 0.0;

        $tipsSummary = [
            'total_tips' => $dayTipsTotal,
            'restaurant_percent' => 30,
            'staff_percent' => 70,
            'restaurant_share' => $tipsRestaurantShare,
            'staff_pool' => $tipsStaffPool,
            'staff_count' => $staffCount,
            'per_staff' => $tipsPerStaff,
        ];

        $dailyStats = [
            'global_pending_count' => $pendingCollections->count(),
            'global_pending_amount' => (float) $pendingCollections->sum('amount'),
            'day_collected_count' => $allDayCollections->count(),
            'day_collected_amount' => (float) $allDayCollections->sum('amount'),
            'day_received_count' => $dayReceived->count(),
            'day_received_amount' => (float) $dayReceived->sum('amount'),
            'day_pending_count' => $dayPending->count(),
            'day_pending_amount' => (float) $dayPending->sum('amount'),
            'day_orders_count' => (int) $allDayCollections->sum('orders_count'),
            'day_tips_total' => $dayTipsTotal,
        ];

        $posTerminals = PosTerminal::getStatusSummaries($selectedDate);
        $posAlerts = $posTerminals->filter(fn ($p) => $p['needs_alert'])->values();

        // 5. Breakdown by Waiter (who collected from tables)
        $byWaiter = $allDayCollections
            ->groupBy(fn (CashCollection $c) => $c->waiter_id ?: $c->waiter_name)
            ->map(function ($group) {
                $first = $group->first();
                $received = $group->where('status', CashCollection::STATUS_RECEIVED);
                $pending = $group->where('status', CashCollection::STATUS_PENDING);

                return [
                    'waiter_name' => $first->waiter?->name ?? $first->waiter_name,
                    'collections_count' => $group->count(),
                    'orders_count' => (int) $group->sum('orders_count'),
                    'total_collected' => (float) $group->sum('amount'),
                    'total_received' => (float) $received->sum('amount'),
                    'total_pending' => (float) $pending->sum('amount'),
                ];
            })
            ->sortByDesc('total_collected')
            ->values();

        // 6. Breakdown by Cashier (who accepted money into Caja)
        $byCashier = $dayReceived
            ->groupBy(fn (CashCollection $c) => $c->cashier_id ?: $c->cashier_name)
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'cashier_name' => $first->cashier?->name ?? ($first->cashier_name ?: 'Cajero'),
                    'collections_count' => $group->count(),
                    'orders_count' => (int) $group->sum('orders_count'),
                    'total_received' => (float) $group->sum('amount'),
                    'efectivo' => (float) $group->where('payment_method', 'efectivo')->sum('amount'),
                    'yape_plin' => (float) $group->where('payment_method', 'yape_plin')->sum('amount'),
                    'tarjeta' => (float) $group->where('payment_method', 'tarjeta')->sum('amount'),
                    'mixto' => (float) $group->where('payment_method', 'mixto')->sum('amount'),
                ];
            })
            ->sortByDesc('total_received')
            ->values();

        // 7. Breakdown by Payment Method (received on selected date)
        $byPaymentMethod = collect(CashCollection::PAYMENT_METHODS)->map(function ($label, $key) use ($dayReceived) {
            $subset = $dayReceived->where('payment_method', $key);

            return [
                'key' => $key,
                'label' => $label,
                'count' => $subset->count(),
                'amount' => (float) $subset->sum('amount'),
            ];
        })->values();

        // Filter dropdown lists
        $waiters = User::whereIn('role', [User::ROLE_WAITER, User::ROLE_ADMIN])->orderBy('name')->get(['id', 'name', 'role']);
        $cashiers = User::whereIn('role', [User::ROLE_CASHIER, User::ROLE_ADMIN])->orderBy('name')->get(['id', 'name', 'role']);

        $liveSignature = $this->computeCashSignature();

        return view('cashier.index', compact(
            'selectedDate',
            'statusFilter',
            'waiterFilter',
            'cashierFilter',
            'pendingCollections',
            'dailyCollections',
            'dailyStats',
            'tipsSummary',
            'staffMembers',
            'posTerminals',
            'posAlerts',
            'byWaiter',
            'byCashier',
            'byPaymentMethod',
            'waiters',
            'cashiers',
            'liveSignature'
        ));
    }

    /**
     * Real-time polling endpoint for Cashier & Admin live updates.
     */
    public function apiLive(Request $request)
    {
        $pendingSummary = DB::table('cash_collections')
            ->where('status', CashCollection::STATUS_PENDING)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        return response()->json([
            'success' => true,
            'signature' => $this->computeCashSignature(),
            'pending_count' => (int) ($pendingSummary->total_count ?? 0),
            'pending_amount' => (float) ($pendingSummary->total_amount ?? 0),
        ]);
    }

    /**
     * Cashier accepts the money collected by a waiter and registers its entry into Caja,
     * permanently linking Cashier + Waiter + Consolidated Orders of that attention.
     */
    public function acceptCollection(Request $request, CashCollection $collection)
    {
        $validated = $request->validate([
            'payment_method' => 'nullable|in:' . implode(',', array_keys(CashCollection::PAYMENT_METHODS)),
            'tip_amount' => 'nullable|numeric|min:0|max:5000',
            'pos_terminal_id' => 'nullable|exists:pos_terminals,id',
            'cashier_notes' => 'nullable|string|max:500',
        ]);

        $cashier = Auth::user();

        $result = DB::transaction(function () use ($collection, $validated, $cashier) {
            /** @var CashCollection $locked */
            $locked = CashCollection::where('id', $collection->id)->lockForUpdate()->firstOrFail();

            if ($locked->isReceived()) {
                return ['already_received' => true, 'collection' => $locked];
            }

            $locked->cashier_id = $cashier->id;
            $locked->cashier_name = $cashier->name;
            $locked->status = CashCollection::STATUS_RECEIVED;
            $locked->payment_method = $validated['payment_method'] ?? ($locked->payment_method ?: 'efectivo');
            if (array_key_exists('tip_amount', $validated) && $validated['tip_amount'] !== null) {
                $locked->tip_amount = round((float) $validated['tip_amount'], 2);
            }
            if ($locked->payment_method === 'tarjeta') {
                $locked->pos_terminal_id = ! empty($validated['pos_terminal_id'])
                    ? (int) $validated['pos_terminal_id']
                    : $locked->pos_terminal_id;
            } else {
                $locked->pos_terminal_id = null;
            }
            $locked->cashier_notes = ! empty($validated['cashier_notes']) ? trim($validated['cashier_notes']) : null;
            $locked->received_at = Carbon::now();
            $locked->save();

            return ['already_received' => false, 'collection' => $locked];
        });

        /** @var CashCollection $updated */
        $updated = $result['collection'];

        if ($result['already_received']) {
            return back()->with('error', "El cobro {$updated->collection_code} ya fue aceptado anteriormente por {$updated->cashier_name}.");
        }

        $formattedAmount = number_format((float) $updated->amount, 2);
        $formattedTip = number_format((float) $updated->tip_amount, 2);

        ActivityLog::record(
            'aceptar_ingreso_caja',
            'Caja',
            "Aceptó e ingresó a caja el cobro {$updated->collection_code} de {$updated->table_name} por S/. {$formattedAmount} + Propina S/. {$formattedTip} ({$updated->payment_method_label}). Cobrado por mozo {$updated->waiter_name} — Comandas: {$updated->order_numbers}.",
            'CashCollection',
            $updated->collection_code
        );

        return back()->with(
            'success',
            "¡Ingreso a caja registrado! Cobro {$updated->collection_code} ({$updated->table_name}) por S/. {$formattedAmount}" . ($updated->tip_amount > 0 ? " + Propina S/. {$formattedTip}" : '') . " ({$updated->payment_method_label}) aceptado por {$cashier->name} — Mozo: {$updated->waiter_name} — Comandas: {$updated->order_numbers}."
        );
    }

    /**
     * Assign a POS terminal (POS 1..4) to a waiter.
     */
    public function assignPos(Request $request, PosTerminal $pos)
    {
        $validated = $request->validate([
            'assigned_waiter_id' => 'nullable|exists:users,id',
        ]);

        $pos->assigned_waiter_id = ! empty($validated['assigned_waiter_id']) ? (int) $validated['assigned_waiter_id'] : null;
        $pos->save();

        $waiterName = $pos->assignedWaiter?->name ?? 'Sin asignar';

        ActivityLog::record(
            'asignar_pos',
            'Caja',
            "Asignó el terminal {$pos->name} ({$pos->code}) al mesero: {$waiterName}.",
            'PosTerminal',
            $pos->code
        );

        return back()->with('success', "{$pos->name} asignado correctamente a: {$waiterName}.");
    }

    /**
     * Export Daily Report of Waiter Collections & Cashier Cash Entries to Excel-compatible CSV (UTF-8 BOM).
     */
    public function exportDailyExcel(Request $request): StreamedResponse
    {
        $selectedDate = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : Carbon::today()->toDateString();

        $query = CashCollection::with(['waiter', 'cashier', 'orders'])
            ->whereDate('collected_at', $selectedDate);

        if ($request->filled('status') && in_array($request->status, [CashCollection::STATUS_PENDING, CashCollection::STATUS_RECEIVED], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('waiter_id')) {
            $query->where('waiter_id', (int) $request->waiter_id);
        }

        if ($request->filled('cashier_id')) {
            $query->where('cashier_id', (int) $request->cashier_id);
        }

        $collections = $query->orderBy('collected_at', 'asc')->get();

        ActivityLog::record(
            'exportar_reporte_caja',
            'Caja',
            "Exportó el reporte diario de caja correspondiente al {$selectedDate} ({$collections->count()} registros).",
            'CashCollection',
            $selectedDate
        );

        $filename = "Reporte_Diario_Caja_{$selectedDate}_" . Carbon::now()->format('His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($collections, $selectedDate) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Código Cobro',
                'Fecha',
                'Hora Cobro Mozo',
                'Mesa',
                'Mozo que Cobró',
                'Cant. Comandas',
                'Comandas Consolidadas',
                'Detalle Consolidado de Consumos',
                'Monto (S/.)',
                'Propina / Tip (S/.)',
                'Total + Propina (S/.)',
                'Estado en Caja',
                'Método de Pago',
                'POS Asignado',
                'Cajero que Registró el Ingreso',
                'Hora Ingreso a Caja',
                'Observaciones Caja',
            ], ';');

            $totalCollected = 0.0;
            $totalTips = 0.0;
            $totalReceived = 0.0;
            $totalPending = 0.0;

            foreach ($collections as $col) {
                $itemsText = collect($col->consolidated_items ?? [])
                    ->map(fn ($it) => ($it['quantity'] ?? 1) . 'x ' . ($it['dish_name'] ?? 'Ítem') . ' (S/. ' . number_format((float) ($it['subtotal'] ?? 0), 2) . ')')
                    ->implode(' | ');

                $amount = (float) $col->amount;
                $tip = (float) $col->tip_amount;
                $totalCollected += $amount;
                $totalTips += $tip;
                if ($col->isReceived()) {
                    $totalReceived += $amount;
                } else {
                    $totalPending += $amount;
                }

                fputcsv($handle, [
                    $col->collection_code,
                    $col->collected_at ? $col->collected_at->format('d/m/Y') : $selectedDate,
                    $col->collected_at ? $col->collected_at->format('H:i:s') : '',
                    $col->table_name,
                    $col->waiter?->name ?? $col->waiter_name,
                    $col->orders_count,
                    $col->order_numbers,
                    $itemsText,
                    number_format($amount, 2, '.', ''),
                    number_format($tip, 2, '.', ''),
                    number_format($amount + $tip, 2, '.', ''),
                    $col->status_label,
                    $col->isReceived() ? $col->payment_method_label : 'Pendiente',
                    $col->posTerminal?->name ?: '-',
                    $col->cashier?->name ?? ($col->cashier_name ?: 'Pendiente de recepción'),
                    $col->received_at ? $col->received_at->format('d/m/Y H:i:s') : '-',
                    $col->cashier_notes ?: '',
                ], ';');
            }

            $restaurantTips = round($totalTips * 0.30, 2);
            $staffTipsPool = round($totalTips - $restaurantTips, 2);
            $staffCount = User::whereIn('role', User::STAFF_ROLES)->count();
            $perStaffTip = $staffCount > 0 ? round($staffTipsPool / $staffCount, 2) : 0.0;

            // Summary rows
            fputcsv($handle, [], ';');
            fputcsv($handle, ['RESUMEN DEL DÍA', $selectedDate, '', '', '', '', '', 'TOTAL COBRADO POR MOZOS (S/.)', number_format($totalCollected, 2, '.', '')], ';');
            fputcsv($handle, ['', '', '', '', '', '', '', 'TOTAL INGRESADO A CAJA POR CAJEROS (S/.)', number_format($totalReceived, 2, '.', '')], ';');
            fputcsv($handle, ['', '', '', '', '', '', '', 'TOTAL PENDIENTE DE RECEPCIÓN EN CAJA (S/.)', number_format($totalPending, 2, '.', '')], ';');
            fputcsv($handle, [], ';');
            fputcsv($handle, ['REPARTO DE PROPINAS (TIPS)', $selectedDate, '', '', '', '', '', 'TOTAL PROPINAS DEL DÍA (S/.)', number_format($totalTips, 2, '.', '')], ';');
            fputcsv($handle, ['', '', '', '', '', '', '', '30% RESTAURANTE (S/.)', number_format($restaurantTips, 2, '.', '')], ';');
            fputcsv($handle, ['', '', '', '', '', '', '', '70% A REPARTIR ENTRE COLABORADORES (S/.)', number_format($staffTipsPool, 2, '.', '')], ';');
            fputcsv($handle, ['', '', '', '', '', '', '', "POR COLABORADOR ({$staffCount} colaboradores) (S/.)", number_format($perStaffTip, 2, '.', '')], ';');

            fclose($handle);
        }, 200, $headers);
    }

    private function computeCashSignature(): string
    {
        $rows = DB::table('cash_collections')
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get(['id', 'status', 'cashier_id', 'payment_method', 'amount', 'updated_at'])
            ->map(fn ($r) => "{$r->id}:{$r->status}:{$r->cashier_id}:{$r->payment_method}:{$r->amount}:{$r->updated_at}")
            ->implode('|');

        return md5($rows);
    }
}
