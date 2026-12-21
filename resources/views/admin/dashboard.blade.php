@extends('layouts.app', ['title' => 'Panel de Administración'])

@section('content')
<div x-data="{
    currentSignature: null,
    init() {
        this.checkLive(true);
        setInterval(() => this.checkLive(false), 3000);
    },
    async checkLive(isFirst) {
        try {
            const res = await fetch('{{ route('admin.api.live') }}');
            const data = await res.json();
            if (data.success) {
                if (isFirst) {
                    this.currentSignature = data.signature;
                } else if (this.currentSignature && data.signature !== this.currentSignature) {
                    this.currentSignature = data.signature;
                    window.location.reload();
                }
            }
        } catch (e) {
            console.error('Error syncing admin dashboard:', e);
        }
    }
}" class="space-y-6">
    <!-- Header with greeting & actions -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">👑</span>
                <h1 class="fluid-heading font-black text-slate-900">Panel de Administración</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Monitoreo en vivo de comandas (Cocina y Bar), mesas, mozos y reporte de anulaciones con justificación</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.dishes.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition">
                <span>➕ Carta</span>
            </a>
            <a href="{{ route('admin.tables.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs shadow-sm transition">
                <span>🪑 Mesas</span>
            </a>
            <a href="{{ route('admin.staff.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs shadow-sm transition">
                <span>👥 Personal</span>
            </a>
            <a href="{{ route('cashier.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-sm transition">
                <span>💰 Caja{{ ($stats['pending_cash_count'] ?? 0) > 0 ? ' (' . $stats['pending_cash_count'] . ')' : '' }}</span>
            </a>
            <a href="{{ route('admin.settings.kitchen') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs shadow-sm transition">
                <span>⏱️ Semáforo</span>
            </a>
            <a href="{{ route('admin.orders.export') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                <span>📥 Reporte Excel</span>
            </a>
            <a href="{{ route('admin.cancellations.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition">
                <span>🚨 Eliminaciones ({{ $stats['cancellations_count'] }})</span>
            </a>
            <a href="{{ route('admin.activity.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs shadow-sm transition">
                <span>🛡️ Bitácora</span>
            </a>
            <a href="{{ route('kitchen.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition">
                <span>👨‍🍳 Cocina</span>
            </a>
            <a href="{{ route('bar.index') }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-sm transition">
                <span>🍹 Bar</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards (6 metrics) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Comandas Hoy</span>
                <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-xs shrink-0">🧾</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black text-slate-900 tabular-nums">{{ $stats['total_orders_today'] }}</div>
            <div class="text-[10px] text-blue-600 font-semibold">{{ $stats['ready_orders'] }} listas</div>
        </div>

        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">En Cocina</span>
                <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs shrink-0">🔥</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black text-slate-900 tabular-nums">{{ $stats['active_orders'] }}</div>
            <div class="text-[10px] text-amber-600 font-semibold">Pendientes</div>
        </div>

        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Ventas Hoy</span>
                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs shrink-0">💰</span>
            </div>
            <div class="mt-2 text-lg sm:text-xl xl:text-2xl font-black text-slate-900 font-mono tabular-nums">S/. {{ number_format($stats['revenue_today'], 2) }}</div>
            <div class="text-[10px] text-emerald-600 font-semibold">Total bruto (Soles)</div>
        </div>

        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Mesas</span>
                <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-xs shrink-0">🪑</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black text-slate-900 tabular-nums">{{ $stats['total_tables'] }}</div>
            <div class="text-[10px] text-purple-600 font-semibold">{{ $stats['occupied_tables'] }} ocup. &bull; {{ $stats['reserved_tables'] ?? 0 }} res.</div>
        </div>

        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Personal Total</span>
                <span class="w-6 h-6 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center text-xs shrink-0">👥</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black text-slate-900 tabular-nums">{{ $stats['total_staff'] ?? $stats['total_waiters'] }}</div>
            <div class="text-[10px] text-teal-600 font-semibold">{{ $stats['total_waiters'] }} mozos &bull; Roles activos</div>
        </div>

        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Platos Carta</span>
                <span class="w-6 h-6 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center text-xs shrink-0">📋</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black text-slate-900 tabular-nums">{{ $stats['total_dishes'] }}</div>
            <div class="text-[10px] text-orange-600 font-semibold">{{ $stats['available_dishes'] }} disponibles</div>
        </div>
    </div>

    <!-- Main Grid: Recent Orders & Top Dishes / Semáforo Rules -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">

        <!-- Recent Orders (2 Columns) -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Comandas en Curso & Recientes</h2>
                    <p class="text-xs text-slate-500">Monitoreo con código de tiempo transcurrido</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.orders.export') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1">
                        <span>📥 Excel</span>
                    </a>
                    <span>&bull;</span>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-amber-600 hover:text-amber-700">Ver todas &rarr;</a>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentOrders as $order)
                    @php
                        $badgeClasses = match($order->timer_status) {
                            'white' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'yellow' => 'bg-amber-100 text-amber-800 border-amber-300 font-bold',
                            'red' => 'bg-rose-100 text-rose-800 border-rose-300 font-black animate-pulse',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="px-2.5 min-w-12 h-10 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-xs sm:text-sm text-slate-700 shrink-0">
                                {{ $order->table_name }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-extrabold text-sm text-slate-900 font-mono">{{ $order->order_number }}</span>
                                    <span class="text-xs text-slate-400">&bull; {{ $order->user->name ?? 'Mozo' }}</span>
                                </div>
                                <div class="text-xs text-slate-500 truncate mt-0.5">
                                    {{ $order->items->pluck('dish_name')->join(', ') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-3 text-right shrink-0">
                            <div>
                                <span class="px-2.5 py-1 rounded-lg text-xs border font-mono tabular-nums {{ $badgeClasses }}">
                                    ⏱️ {{ $order->elapsed_minutes }} min
                                </span>
                            </div>
                            <div>
                                @if($order->status === 'pending' || $order->status === 'cooking')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">En Cocina</span>
                                @elseif($order->status === 'ready')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Lista para servir</span>
                                @elseif($order->status === 'paid')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Cobrada</span>
                                @endif
                                <div class="text-xs font-black font-mono tabular-nums text-slate-900 mt-0.5">S/. {{ number_format($order->total, 2) }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-400 text-sm">
                        No hay comandas registradas hoy todavía.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right Side: Configured Semáforo & Top Dishes -->
        <div class="space-y-6">
            <!-- Dynamic Semáforo status box -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 flex items-center gap-1.5">
                        <span>⏱️</span> Reglas de Semáforo Activas
                    </h3>
                    <a href="{{ route('admin.settings.kitchen') }}" class="text-[11px] font-bold text-amber-300 hover:underline">
                        Configurar &rarr;
                    </a>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-3">
                    Umbrales configurados para la pantalla de cocina:
                </p>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between p-2 rounded-lg bg-white/10">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-white border border-slate-300"></span>
                            <strong>1 a {{ $settings->timer_yellow_minutes }} min</strong>
                        </span>
                        <span class="text-slate-200">Blanco (Normal)</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-amber-500/20 text-amber-200">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                            <strong>{{ $settings->timer_yellow_minutes }} a {{ $settings->timer_red_minutes }} min</strong>
                        </span>
                        <span class="font-bold">Amarillo (Alerta)</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-rose-500/20 text-rose-200">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500 animate-ping"></span>
                            <strong>&gt; {{ $settings->timer_red_minutes }} min</strong>
                        </span>
                        <span class="font-black">Rojo (¡Urgente!)</span>
                    </div>
                </div>
            </div>

            <!-- Cancellations / Deletions Reported to Admin with Real-Time Approve/Reject -->
            <div class="bg-white rounded-2xl shadow-sm border-2 {{ ($stats['pending_cancellations_count'] ?? 0) > 0 ? 'border-amber-400 ring-4 ring-amber-100' : 'border-rose-200' }} p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-extrabold text-rose-800 text-sm flex items-center gap-1.5">
                        <span>🚨</span> Solicitudes de Eliminación ({{ $stats['cancellations_count'] }})
                    </h3>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.cancellations.export') }}" class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1">
                            <span>📥 Excel</span>
                        </a>
                        <span>&bull;</span>
                        <a href="{{ route('admin.cancellations.index') }}" class="text-xs font-bold text-rose-600 hover:underline">
                            Ver todas &rarr;
                        </a>
                    </div>
                </div>
                <div class="space-y-2.5">
                    @forelse($recentCancellations as $log)
                        <div class="p-3 rounded-xl {{ $log->status === 'pending' ? 'bg-amber-50 border-2 border-amber-300' : 'bg-rose-50/70 border border-rose-100' }} text-xs space-y-1.5">
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>{{ $log->table_name }} ({{ $log->order_number }})</span>
                                @if($log->status === 'pending')
                                    <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-black text-[10px] uppercase animate-pulse">
                                        ⏳ Pendiente
                                    </span>
                                @elseif($log->status === 'approved')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] uppercase">
                                        ✅ Aprobada
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px] uppercase">
                                        ❌ Rechazada
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-800 font-bold flex items-center justify-between">
                                <span>{{ $log->description }}</span>
                                <span class="text-rose-600 font-mono">-S/. {{ number_format($log->amount, 2) }}</span>
                            </div>
                            @if($log->reason)
                                <div class="p-1.5 rounded-lg bg-white border border-rose-200 text-[11px] text-rose-900 italic">
                                    <strong>Justificación:</strong> "{{ $log->reason }}"
                                </div>
                            @endif

                            @if($log->status === 'pending')
                                <div class="grid grid-cols-2 gap-1.5 pt-1">
                                    <form method="POST" action="{{ route('admin.cancellations.approve', $log) }}">
                                        @csrf
                                        <button type="submit" class="w-full py-1.5 px-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] shadow-xs transition cursor-pointer">
                                            ✅ Aprobar
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.cancellations.reject', $log) }}">
                                        @csrf
                                        <button type="submit" class="w-full py-1.5 px-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-black text-[11px] shadow-xs transition cursor-pointer">
                                            ❌ Rechazar
                                        </button>
                                    </form>
                                </div>
                            @endif

                            <div class="text-[10px] text-slate-400 flex items-center justify-between">
                                <span>Mozo: {{ $log->waiter_name }}</span>
                                <span>{{ $log->created_at->format('H:i:s') }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Sin solicitudes de eliminación registradas.</p>
                    @endforelse
                </div>
            </div>

            <!-- Top Dishes list -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-900 text-sm">Platos Más Populares</h3>
                    <span class="text-xs text-slate-400">Ranking</span>
                </div>
                <div class="space-y-3">
                    @forelse($topDishes as $dish)
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-400">#{{ $loop->iteration }}</span>
                                <span class="font-medium text-slate-800">{{ $dish->name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 font-bold text-slate-700">
                                {{ $dish->orders_count }} pedidos
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Aún no hay platos pedidos.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
