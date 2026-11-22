@extends('layouts.app', ['title' => 'Mesas - Terminal de Mozos'])

@section('content')
<div x-data="{
    currentSignature: null,
    lastSyncTime: '',
    init() {
        this.checkLiveStatus(true);
        setInterval(() => this.checkLiveStatus(false), 3000);
    },
    async checkLiveStatus(isFirst) {
        try {
            const res = await fetch('{{ route('waiter.api.live') }}');
            const data = await res.json();
            if (data.success) {
                this.lastSyncTime = new Date().toLocaleTimeString('es-ES');
                if (isFirst) {
                    this.currentSignature = data.signature;
                } else if (this.currentSignature && data.signature !== this.currentSignature) {
                    this.currentSignature = data.signature;
                    window.location.reload();
                }
            }
        } catch (e) {
            console.error('Error syncing waiter tables:', e);
        }
    }
}" class="space-y-6">
    <!-- Header with greeting & status -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="text-2xl">🍽️</span>
                <h1 class="text-2xl font-black text-slate-900">Salón & Mesas</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Bienvenido, <strong>{{ auth()->user()->name }}</strong>. El estado de todas las mesas y comandas se sincroniza automáticamente en vivo.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('waiter.my-orders') }}" class="relative inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-md transition">
                <span>📋 Mis Comandas</span>
                @if($myReadyOrdersCount > 0)
                    <span class="px-2 py-0.5 bg-emerald-500 text-white text-[10px] font-black rounded-full animate-bounce shadow">
                        {{ $myReadyOrdersCount }} LISTAS
                    </span>
                @endif
            </a>
        </div>
    </div>

    <!-- 3 Official States Summary Cards for the Waiter -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- 1. En curso / En Cocina -->
        <a href="{{ route('waiter.my-orders', ['status' => 'cooking']) }}" class="p-4 rounded-2xl bg-white border-2 border-blue-100 hover:border-blue-300 shadow-sm transition flex items-center justify-between group">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">1. Estado</span>
                <h3 class="text-sm font-black text-slate-900 group-hover:text-blue-600 transition">En curso / En Cocina</h3>
                <span class="text-xs text-slate-400">Cocineros preparando</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-black text-xl">
                {{ $myCookingOrdersCount }}
            </div>
        </a>

        <!-- 2. Listas para servir -->
        <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="p-4 rounded-2xl bg-white border-2 {{ $myReadyOrdersCount > 0 ? 'border-emerald-400 ring-2 ring-emerald-100 animate-pulse-slow' : 'border-emerald-100' }} hover:border-emerald-400 shadow-sm transition flex items-center justify-between group">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 block">2. Estado</span>
                <h3 class="text-sm font-black text-slate-900 group-hover:text-emerald-600 transition">Listas para servir</h3>
                <span class="text-xs text-slate-400">Despachadas por cocina</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black text-xl">
                {{ $myReadyOrdersCount }}
            </div>
        </a>

        <!-- 3. Cobradas -->
        <a href="{{ route('waiter.my-orders', ['status' => 'paid']) }}" class="p-4 rounded-2xl bg-white border-2 border-purple-100 hover:border-purple-300 shadow-sm transition flex items-center justify-between group">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-600 block">3. Estado</span>
                <h3 class="text-sm font-black text-slate-900 group-hover:text-purple-600 transition">Cobradas Hoy</h3>
                <span class="text-xs text-slate-400">Mesas ya liberadas</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-black text-xl">
                {{ $myPaidOrdersCount }}
            </div>
        </a>
    </div>

    <!-- Alert banner if any order is ready to serve -->
    @if($myReadyOrdersCount > 0)
        <div class="p-4 rounded-2xl bg-emerald-500 text-white shadow-lg flex items-center justify-between animate-pulse-slow">
            <div class="flex items-center gap-3">
                <span class="text-3xl">🔔</span>
                <div>
                    <h3 class="font-black text-base">¡Tienes {{ $myReadyOrdersCount }} comanda(s) lista(s) para servir!</h3>
                    <p class="text-xs text-emerald-100">La cocina ya despachó estos pedidos. Pasa a recogerlos para llevarlos a la mesa.</p>
                </div>
            </div>
            <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="px-4 py-2 rounded-xl bg-white text-emerald-800 font-extrabold text-xs shadow-sm hover:bg-emerald-50 transition">
                Ver Listas para Servir &rarr;
            </a>
        </div>
    @endif

    <!-- Tables Grid -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                <span>🪑</span> Mesas del Salón
            </h2>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <span class="flex items-center gap-1.5 text-emerald-700">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span> Libre (Disponible)
                </span>
                <span class="flex items-center gap-1.5 text-amber-700">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span> Ocupada (Con comandas activas)
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
            @foreach($tables as $table)
                @php
                    $isOccupied = $table->status === 'occupied';
                    $activeOrders = $table->activeOrders;
                    $tableTotal = $table->active_orders_total;
                    $ordersCount = $activeOrders->count();
                    $canManage = $table->canBeManagedBy(auth()->user());
                    $ownerWaiter = $table->current_waiter;
                @endphp
                <div class="bg-white rounded-2xl p-5 border-2 {{ $isOccupied ? ($canManage ? 'border-amber-300 shadow-amber-500/10 ring-2 ring-amber-100' : 'border-slate-300 bg-slate-50/70 opacity-85') : 'border-emerald-200 hover:border-emerald-400' }} shadow-sm transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-2xl">{{ $isOccupied ? ($canManage ? '🍽️' : '🔒') : '✨' }}</span>
                            <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $isOccupied ? ($canManage ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-slate-200 text-slate-700 border border-slate-300') : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                                {{ $isOccupied ? ($canManage ? 'Mi Mesa Activa' : 'Otro Mozo') : 'Libre' }}
                            </span>
                        </div>

                        <h3 class="text-lg font-black text-slate-900">{{ $table->table_number }}</h3>
                        <p class="text-xs text-slate-400 font-medium">Capacidad: {{ $table->capacity }} personas</p>

                        @if($isOccupied && $ordersCount > 0)
                            <div class="mt-3 p-3 rounded-xl {{ $canManage ? 'bg-amber-50/70 border border-amber-200' : 'bg-slate-100 border border-slate-200' }} text-xs space-y-2">
                                <div class="flex items-center justify-between font-bold text-slate-900">
                                    <span>{{ $ordersCount }} comanda(s)</span>
                                    <span class="text-sm font-black text-emerald-700 font-mono">${{ number_format($tableTotal, 2) }}</span>
                                </div>

                                @if($ownerWaiter)
                                    <div class="text-[11px] font-semibold text-slate-600">
                                        Mozo: <strong class="text-slate-900">{{ $ownerWaiter->name }}</strong>
                                    </div>
                                @endif

                                <div class="flex flex-wrap gap-1">
                                    @foreach($activeOrders as $ord)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold {{ $ord->status === 'ready' ? 'bg-emerald-200 text-emerald-900' : 'bg-white text-slate-700 border border-amber-300' }}">
                                            {{ $ord->order_number }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Actions on table -->
                    <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                        @if($isOccupied)
                            @if($canManage)
                                <!-- Button 1: Add more orders to same table -->
                                <a href="{{ route('waiter.orders.create', $table) }}" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs shadow-sm transition">
                                    <span>➕ Aumentar Comanda</span>
                                </a>

                                <!-- Button 2: Charge unified table bill -->
                                <a href="{{ route('waiter.tables.bill', $table) }}" class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition">
                                    <span>💳 Cobrar Mesa (${{ number_format($tableTotal, 2) }})</span>
                                </a>
                            @else
                                <div class="w-full py-2.5 px-3 rounded-xl bg-slate-200 text-slate-500 font-bold text-[11px] text-center">
                                    🔒 Atendida por {{ $ownerWaiter->name ?? 'otro mozo' }}
                                </div>
                            @endif
                        @else
                            <!-- Button for available table: Take initial order -->
                            <a href="{{ route('waiter.orders.create', $table) }}" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition">
                                <span>➕ Tomar Pedido</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
