@extends('layouts.app', ['title' => 'Mesas - Terminal de Mozos'])

@section('content')
<div class="space-y-6">
    <!-- Header with greeting & status -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">🍽️</span>
                <h1 class="text-2xl font-black text-slate-900">Salón & Mesas</h1>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Bienvenido, <strong>{{ auth()->user()->name }}</strong>. Selecciona una mesa para tomar un pedido.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('waiter.my-orders') }}" class="relative inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-md transition">
                <span>📋 Mis Comandas</span>
                @if($myReadyToDeliverCount > 0)
                    <span class="absolute -top-1.5 -right-1.5 px-2 py-0.5 bg-rose-500 text-white text-[10px] font-black rounded-full animate-bounce shadow">
                        {{ $myReadyToDeliverCount }} LISTAS
                    </span>
                @elseif($myActiveOrdersCount > 0)
                    <span class="px-2 py-0.5 bg-emerald-500/20 text-emerald-400 text-xs font-bold rounded-md">
                        {{ $myActiveOrdersCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>

    <!-- Ready to deliver alert if applicable -->
    @if($myReadyToDeliverCount > 0)
        <div class="p-4 rounded-2xl bg-emerald-500 text-white shadow-lg flex items-center justify-between animate-pulse-slow">
            <div class="flex items-center gap-3">
                <span class="text-3xl">🔔</span>
                <div>
                    <h3 class="font-black text-base">¡Tienes {{ $myReadyToDeliverCount }} comanda(s) lista(s) para entregar!</h3>
                    <p class="text-xs text-emerald-100">La cocina ya despachó tus pedidos. Pasa por el pase a recogerlos.</p>
                </div>
            </div>
            <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="px-4 py-2 rounded-xl bg-white text-emerald-800 font-extrabold text-xs shadow-sm hover:bg-emerald-50 transition">
                Ver Listos para Servir &rarr;
            </a>
        </div>
    @endif

    <!-- Tables Grid -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                <span>🪑</span> Mesas del Restaurante
            </h2>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <span class="flex items-center gap-1.5 text-emerald-700">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span> Mesa Libre
                </span>
                <span class="flex items-center gap-1.5 text-amber-700">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span> Mesa Ocupada
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            @foreach($tables as $table)
                @php
                    $isOccupied = $table->status === 'occupied';
                    $activeOrder = $table->activeOrder;
                @endphp
                <div class="bg-white rounded-2xl p-5 border-2 {{ $isOccupied ? 'border-amber-300 shadow-amber-500/10' : 'border-emerald-200 hover:border-emerald-400' }} shadow-sm transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-2xl">{{ $isOccupied ? '🍽️' : '✨' }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $isOccupied ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $isOccupied ? 'Ocupada' : 'Libre' }}
                            </span>
                        </div>

                        <h3 class="text-lg font-black text-slate-900">{{ $table->table_number }}</h3>
                        <p class="text-xs text-slate-400 font-medium">Capacidad: {{ $table->capacity }} personas</p>

                        @if($isOccupied && $activeOrder)
                            <div class="mt-3 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                <div class="flex items-center justify-between font-mono font-bold text-slate-700">
                                    <span>{{ $activeOrder->order_number }}</span>
                                    <span>${{ number_format($activeOrder->total, 2) }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                    Mozo: {{ $activeOrder->user->name ?? 'Mozo' }}
                                </div>
                                <div class="mt-1 flex items-center gap-1 text-[10px] font-semibold text-amber-600">
                                    <span>⏱️ Hace {{ $activeOrder->elapsed_minutes }} min</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <a href="{{ route('waiter.orders.create', $table) }}" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl {{ $isOccupied ? 'bg-amber-500 hover:bg-amber-600 text-slate-950' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }} font-bold text-xs shadow-sm transition">
                            <span>➕ {{ $isOccupied ? 'Añadir / Nueva' : 'Tomar Pedido' }}</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
