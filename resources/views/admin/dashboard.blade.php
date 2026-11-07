@extends('layouts.app', ['title' => 'Panel de Administración'])

@section('content')
<div class="space-y-6">
    <!-- Header with greeting & actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">👑</span>
                <h1 class="text-2xl font-black text-slate-900">Panel de Administración</h1>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Control global del restaurante, métricas en vivo, gestión de carta y comandas</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.dishes.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-900 font-bold text-sm shadow-sm transition">
                <span>➕ Agregar Plato a la Carta</span>
            </a>
            <a href="{{ route('kitchen.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-sm transition">
                <span>👨‍🍳 Pantalla Cocina KDS</span>
            </a>
            <a href="{{ route('waiter.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                <span>🍽️ Vista Mozos</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Comandas Activas</span>
                <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-sm font-bold">🔥</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">{{ $stats['active_orders'] }}</span>
                <span class="text-xs text-amber-600 font-semibold">En preparación</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Comandas Hoy</span>
                <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-bold">🧾</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">{{ $stats['total_orders_today'] }}</span>
                <span class="text-xs text-blue-600 font-semibold">{{ $stats['ready_orders'] }} despachadas</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Ventas Estimadas Hoy</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm font-bold">💰</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">${{ number_format($stats['revenue_today'], 2) }}</span>
                <span class="text-xs text-emerald-600 font-semibold">Total bruto</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Carta y Platos</span>
                <span class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-sm font-bold">📋</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900">{{ $stats['total_dishes'] }}</span>
                <span class="text-xs text-purple-600 font-semibold">{{ $stats['available_dishes'] }} disponibles</span>
            </div>
        </div>
    </div>

    <!-- Main Grid: Recent Orders & Top Dishes -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Recent Orders (2 Columns) -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Comandas en Curso & Recientes</h2>
                    <p class="text-xs text-slate-500">Monitoreo con código de tiempo transcurrido</p>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-amber-600 hover:text-amber-700">Ver todas &rarr;</a>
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
                    <div class="py-3.5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-sm text-slate-700">
                                {{ $order->table_name }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-sm text-slate-900">{{ $order->order_number }}</span>
                                    <span class="text-xs text-slate-400">&bull; {{ $order->user->name ?? 'Mozo' }}</span>
                                </div>
                                <div class="text-xs text-slate-500 truncate max-w-xs mt-0.5">
                                    {{ $order->items->pluck('dish_name')->join(', ') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 text-right">
                            <div>
                                <span class="px-2.5 py-1 rounded-lg text-xs border {{ $badgeClasses }}">
                                    ⏱️ {{ $order->elapsed_minutes }} min
                                </span>
                            </div>
                            <div>
                                @if($order->status === 'pending')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">En Espera</span>
                                @elseif($order->status === 'cooking')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Cocinando</span>
                                @elseif($order->status === 'ready')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Despachado</span>
                                @elseif($order->status === 'delivered')
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Entregado</span>
                                @endif
                                <div class="text-xs font-bold text-slate-900 mt-0.5">${{ number_format($order->total, 2) }}</div>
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

        <!-- Top Dishes & Rules (1 Column) -->
        <div class="space-y-6">
            <!-- Time Rule explanation -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-sm">
                <h3 class="text-sm font-bold uppercase tracking-wider text-amber-400 mb-2 flex items-center gap-1.5">
                    <span>⏱️</span> Regla de Semáforo Cocina
                </h3>
                <p class="text-xs text-slate-300 leading-relaxed mb-3">
                    El sistema clasifica automáticamente el tiempo transcurrido de cada comanda para alertar al equipo de cocina:
                </p>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between p-2 rounded-lg bg-white/10">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-white border border-slate-300"></span>
                            <strong>1 a 10 min</strong>
                        </span>
                        <span class="text-slate-200">Normal (Blanco)</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-amber-500/20 text-amber-200">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                            <strong>10 a 15 min</strong>
                        </span>
                        <span class="font-bold">Alerta (Amarillo)</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-rose-500/20 text-rose-200">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500 animate-ping"></span>
                            <strong>&gt; 15 min</strong>
                        </span>
                        <span class="font-black">Urgente (Rojo)</span>
                    </div>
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
