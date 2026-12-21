@extends('layouts.app', ['title' => 'Mesas - Terminal de Mozos'])

@section('content')
<div x-data="{
    currentSignature: @js($liveSignature ?? null),
    isSyncing: false,
    tableFilter: 'all',
    init() {
        const poll = () => {
            if (!document.hidden) this.checkLiveStatus();
        };
        setInterval(poll, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.checkLiveStatus();
        });
    },
    async checkLiveStatus() {
        if (this.isSyncing) return;
        this.isSyncing = true;
        try {
            const res = await fetch('{{ route('waiter.api.live', ['compact' => 1]) }}', { cache: 'no-store' });
            const data = await res.json();
            if (data.success) {
                if (!this.currentSignature) {
                    this.currentSignature = data.signature;
                } else if (data.signature !== this.currentSignature) {
                    this.currentSignature = data.signature;
                    window.location.reload();
                }
            }
        } catch (e) {
            console.error('Error syncing waiter tables:', e);
        } finally {
            this.isSyncing = false;
        }
    }
}" class="space-y-4 sm:space-y-6">
    <!-- Header with greeting & status (Mobile-first compact header) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🍽️</span>
                <h1 class="fluid-heading font-black text-slate-900">Salón & Mesas</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Mozo: <strong>{{ auth()->user()->name }}</strong> &bull; Moneda: <strong class="text-slate-800">Soles (S/.)</strong>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('waiter.my-orders') }}" class="touch-target w-full sm:w-auto relative inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs sm:text-sm shadow-md transition">
                <span>📋 Mis Comandas</span>
                @if($myReadyOrdersCount > 0)
                    <span class="px-2 py-0.5 bg-emerald-500 text-white text-[10px] font-black rounded-full animate-bounce shadow">
                        {{ $myReadyOrdersCount }} LISTAS
                    </span>
                @endif
            </a>
        </div>
    </div>

    <!-- Real-time POS Card Limit Alert Banner (≥ S/. 6,900.00 warning / ≥ S/. 7,000.00 blocked) -->
    @if(isset($myPosAlerts) && $myPosAlerts->isNotEmpty())
        <div class="space-y-2.5">
            @foreach($myPosAlerts as $posAlert)
                @php $isBlocked = $posAlert['is_blocked']; @endphp
                <div class="p-4 rounded-2xl border-2 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $isBlocked ? 'bg-rose-50 border-rose-500 text-rose-950' : 'bg-amber-50 border-amber-400 text-amber-950' }}">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl">{{ $isBlocked ? '🚫' : '⚠️' }}</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $isBlocked ? 'bg-rose-600 text-white' : 'bg-amber-500 text-slate-950' }}">
                                    {{ $isBlocked ? 'LÍMITE POS ALCANZADO' : 'ALERTA POS: CERCA AL LÍMITE' }}
                                </span>
                                <span class="font-black text-sm">{{ $posAlert['name'] }} ({{ $posAlert['code'] }})</span>
                                @if($posAlert['assigned_waiter_name'])
                                    <span class="text-xs font-semibold text-slate-600">&bull; Asignado a: {{ $posAlert['assigned_waiter_name'] }}</span>
                                @endif
                            </div>
                            <p class="text-xs font-bold mt-1">
                                Acumulado hoy: <span class="font-mono">S/. {{ number_format($posAlert['total_charged'], 2) }}</span> / S/. {{ number_format($posAlert['limit_amount'], 2) }}
                                &bull; Disponible: <span class="font-mono">S/. {{ number_format($posAlert['remaining_amount'], 2) }}</span>.
                                <strong>No realizar más cobros con tarjeta en este POS.</strong>
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Real-time Cancellation Resolution Notifications (Approved / Rejected by Admin) -->
    @if(isset($myResolvedCancellations) && $myResolvedCancellations->count() > 0)
        <div class="space-y-2.5">
            @foreach($myResolvedCancellations as $resolvedLog)
                @php
                    $isApproved = $resolvedLog->status === 'approved';
                @endphp
                <div class="p-4 rounded-2xl border-2 {{ $isApproved ? 'bg-emerald-50 border-emerald-400 text-emerald-950' : 'bg-rose-50 border-rose-400 text-rose-950' }} shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl">{{ $isApproved ? '✅' : '❌' }}</span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $isApproved ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                                    {{ $isApproved ? 'ELIMINACIÓN APROBADA POR ADMIN' : 'ELIMINACIÓN RECHAZADA POR ADMIN' }}
                                </span>
                                <span class="text-xs font-mono font-bold text-slate-600">{{ $resolvedLog->order_number }} ({{ $resolvedLog->table_name }})</span>
                            </div>
                            <p class="text-sm font-black mt-1">
                                {{ $resolvedLog->type === 'order' ? 'Anulación de Comanda Completa' : 'Eliminación de Plato: ' . $resolvedLog->dish_name }}
                            </p>
                            <p class="text-xs font-medium mt-0.5">
                                @if($isApproved)
                                    El Administrador autorizó la solicitud. Se eliminó el registro y el total de la mesa fue recalculado.
                                @else
                                    El Administrador rechazó la eliminación. El plato/comanda continúa activo en la cuenta.
                                @endif
                            </p>
                        </div>
                    </div>
                    <form action="{{ route('waiter.cancellations.ack', $resolvedLog) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl {{ $isApproved ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-rose-700 hover:bg-rose-800' }} text-white font-black text-xs shadow-sm transition cursor-pointer">
                            Entendido ✓
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Real-time Pending Cancellations Banner ("Analizando por el Administrador") -->
    @if(isset($myPendingCancellations) && $myPendingCancellations->count() > 0)
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-950 shadow-sm space-y-2">
            <div class="flex items-center gap-2.5">
                <span class="text-2xl animate-spin">⏳</span>
                <div>
                    <h3 class="text-sm font-black text-amber-950">Tu solicitud de eliminación está siendo analizada por el Administrador en tiempo real...</h3>
                    <p class="text-xs text-amber-800">En cuanto el Administrador apruebe o rechace tu solicitud, recibirás la confirmación aquí de inmediato.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                @foreach($myPendingCancellations as $pendingLog)
                    <div class="px-3 py-2 rounded-xl bg-white/90 border border-amber-300 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-black text-slate-900">{{ $pendingLog->order_number }} ({{ $pendingLog->table_name }})</span>
                            <span class="text-slate-600 block">{{ $pendingLog->type === 'order' ? 'Comanda Completa' : $pendingLog->dish_name }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-200 text-amber-900 animate-pulse">
                            En Análisis...
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4 Clear Comanda States Summary Cards (2x2 on Phones, 4 Columns on Tablets & Desktop) -->
    @php
        $activeCount = $myActiveOrdersCount ?? ($myCookingOrdersCount + $myReadyOrdersCount);
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3.5">
        <!-- 1. Activas -->
        <a href="{{ route('waiter.my-orders', ['status' => 'active']) }}" class="touch-target p-3.5 sm:p-4 rounded-2xl bg-white border-2 border-slate-200 border-l-4 border-l-amber-500 hover:border-amber-400 shadow-xs transition flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-600 flex items-center gap-1">
                    <span aria-hidden="true">🔥</span> Comandas
                </span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-amber-700 transition leading-tight mt-0.5">Activas</h3>
                <span class="text-[10px] sm:text-xs text-slate-500 block">En curso + listas</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center font-black font-mono tabular-nums text-lg sm:text-2xl shrink-0 shadow-xs">
                {{ $activeCount }}
            </div>
        </a>

        <!-- 2. Cocina y Bar -->
        <a href="{{ route('waiter.my-orders', ['status' => 'cooking']) }}" class="touch-target p-3.5 sm:p-4 rounded-2xl bg-white border-2 border-blue-100 border-l-4 border-l-blue-600 hover:border-blue-400 shadow-xs transition flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 flex items-center gap-1">
                    <span aria-hidden="true">🍳</span> Preparando
                </span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-blue-700 transition leading-tight mt-0.5">Cocina y Bar</h3>
                <span class="text-[10px] sm:text-xs text-slate-500 block">En proceso</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center font-black font-mono tabular-nums text-lg sm:text-2xl shrink-0">
                {{ $myCookingOrdersCount }}
            </div>
        </a>

        <!-- 3. Para Servir -->
        <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="touch-target p-3.5 sm:p-4 rounded-2xl {{ $myReadyOrdersCount > 0 ? 'bg-emerald-50/70 border-emerald-400 ring-2 ring-emerald-100 animate-pulse-slow' : 'bg-white border-emerald-100' }} border-2 border-l-4 border-l-emerald-600 hover:border-emerald-500 shadow-xs transition flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 flex items-center gap-1">
                    <span aria-hidden="true">🔔</span> Despachadas
                </span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-emerald-700 transition leading-tight mt-0.5">Para Servir</h3>
                <span class="text-[10px] sm:text-xs text-emerald-700 font-semibold block">{{ $myReadyOrdersCount > 0 ? '¡Recoger ahora!' : 'Listas en pase' }}</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl {{ $myReadyOrdersCount > 0 ? 'bg-emerald-600 text-white shadow-sm' : 'bg-emerald-100 text-emerald-800' }} flex items-center justify-center font-black font-mono tabular-nums text-lg sm:text-2xl shrink-0">
                {{ $myReadyOrdersCount }}
            </div>
        </a>

        <!-- 4. Cobradas -->
        <a href="{{ route('waiter.my-orders', ['status' => 'paid']) }}" class="touch-target p-3.5 sm:p-4 rounded-2xl bg-white border-2 border-purple-100 border-l-4 border-l-purple-600 hover:border-purple-400 shadow-xs transition flex items-center justify-between gap-2 group">
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-purple-600 flex items-center gap-1">
                    <span aria-hidden="true">✅</span> Hoy
                </span>
                <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-purple-700 transition leading-tight mt-0.5">Cobradas</h3>
                <span class="text-[10px] sm:text-xs text-slate-500 block">Liberadas hoy</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center font-black font-mono tabular-nums text-lg sm:text-2xl shrink-0">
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

    <!-- Tables Grid with Mobile Touch Filters -->
    <div class="waiter-cards-container">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                <span aria-hidden="true">🪑</span> Mesas del Salón
            </h2>

            <!-- Quick Mobile Touch Filter Pills -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 text-xs font-bold">
                <button type="button" data-no-spinner="1" @click="tableFilter = 'all'" class="touch-target px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer" :class="tableFilter === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'">
                    Todas ({{ $tables->count() }})
                </button>
                <button type="button" data-no-spinner="1" @click="tableFilter = 'free'" class="touch-target px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer" :class="tableFilter === 'free' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-emerald-700 border border-emerald-200'">
                    🟢 Libres
                </button>
                <button type="button" data-no-spinner="1" @click="tableFilter = 'mine'" class="touch-target px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer" :class="tableFilter === 'mine' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-white text-amber-800 border border-amber-200'">
                    🍽️ Mis Mesas
                </button>
                <button type="button" data-no-spinner="1" @click="tableFilter = 'reserved'" class="touch-target px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer" :class="tableFilter === 'reserved' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-indigo-700 border border-indigo-200'">
                    🔒 Reservadas
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 min-[420px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4">
            @foreach($tables as $table)
                @php
                    $isOccupied = $table->status === 'occupied';
                    $isReserved = $table->isBlockedByReservation();
                    $activeRes = $table->activeReservation;
                    $seatedRes = $table->current_seated_reservation;
                    $activeOrders = $table->activeOrders;
                    $tableTotal = $table->active_orders_total;
                    $ordersCount = $activeOrders->count();
                    $canManage = $table->canBeManagedBy(auth()->user());
                    $ownerWaiter = $table->current_waiter;
                    $filterCategory = $isOccupied ? ($canManage ? 'mine' : 'other') : ($isReserved ? 'reserved' : 'free');
                @endphp
                <div x-show="tableFilter === 'all' || tableFilter === '{{ $filterCategory }}'"
                     class="contained-card bg-white rounded-2xl p-3.5 sm:p-5 border-2 {{ $isOccupied ? ($canManage ? 'border-amber-400 shadow-amber-500/10 ring-2 ring-amber-100' : 'border-slate-300 bg-slate-50/70 opacity-85') : ($isReserved ? 'border-indigo-400 ring-2 ring-indigo-50 bg-indigo-50/20' : ($seatedRes ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-emerald-200 hover:border-emerald-400')) }} shadow-sm transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1 mb-2">
                            <span class="text-xl sm:text-2xl" aria-hidden="true">{{ $isOccupied ? ($canManage ? '🍽️' : '🔒') : ($isReserved ? '🔒' : ($seatedRes ? '✅' : '✨')) }}</span>
                            @if($isOccupied)
                                <span class="px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-bold uppercase tracking-wider {{ $canManage ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-slate-200 text-slate-700 border border-slate-300' }}">
                                    {{ $canManage ? 'Mi Mesa' : 'Otro Mozo' }}
                                </span>
                            @elseif($isReserved)
                                <span class="px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-black uppercase tracking-wider bg-indigo-600 text-white">
                                    🔒 Reservada
                                </span>
                            @elseif($seatedRes)
                                <span class="px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-black uppercase tracking-wider bg-emerald-600 text-white">
                                    ✅ Recibido (Sentados)
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Libre
                                </span>
                            @endif
                        </div>

                        <h3 class="text-base sm:text-lg font-black text-slate-900 leading-snug">{{ $table->table_number }}</h3>
                        <p class="text-[11px] sm:text-xs text-slate-400 font-medium">Capacidad: {{ $table->capacity }} pers.</p>

                        @if($isReserved && $activeRes)
                            <div class="mt-2.5 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs space-y-1">
                                <div class="font-black text-indigo-950 flex items-center gap-1 text-[11px]">
                                    <span aria-hidden="true">👤</span>
                                    <span>{{ $activeRes->customer_name }}</span>
                                </div>
                                <div class="text-[10px] text-indigo-800 flex items-center justify-between font-mono tabular-nums">
                                    <span>📅 {{ $activeRes->reservation_date }} · {{ $activeRes->reservation_time }}</span>
                                    <span>👥 {{ $activeRes->guests_count }}p</span>
                                </div>
                                <div class="text-[10px] font-bold text-rose-700">
                                    🔒 Reservada (20m antes)
                                </div>
                            </div>
                        @elseif($seatedRes)
                            <!-- Ficha de la Reserva: Visible when marked as Recibido (Sentados) until the table bill is paid -->
                            <div class="mt-2.5 p-2.5 rounded-xl bg-emerald-50/90 border border-emerald-300 text-xs space-y-1">
                                <div class="text-[9px] font-black uppercase tracking-wider text-emerald-700 flex items-center justify-between border-b border-emerald-200 pb-1">
                                    <span>📋 Ficha de Reserva</span>
                                    <span>Recibido (Sentados)</span>
                                </div>
                                <div class="font-black text-emerald-950 flex items-center gap-1 text-[11px] pt-0.5">
                                    <span aria-hidden="true">👤</span>
                                    <span>{{ $seatedRes->customer_name }}</span>
                                </div>
                                <div class="text-[10px] text-emerald-800 flex items-center justify-between font-mono tabular-nums">
                                    <span>🕒 {{ $seatedRes->reservation_time }} ({{ $seatedRes->reservation_date }})</span>
                                    <span>👥 {{ $seatedRes->guests_count }}p</span>
                                </div>
                                <div class="text-[10px] text-emerald-700 font-mono tabular-nums">
                                    📱 {{ $seatedRes->customer_phone }}
                                </div>
                                @if($seatedRes->notes)
                                    <div class="text-[10px] text-emerald-900 italic bg-white/80 px-1.5 py-0.5 rounded border border-emerald-200">
                                        "{{ $seatedRes->notes }}"
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($isOccupied && $ordersCount > 0)
                            <div class="mt-2.5 p-2.5 rounded-xl {{ $canManage ? 'bg-amber-50/80 border border-amber-200' : 'bg-slate-100 border border-slate-200' }} text-xs space-y-1.5">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between font-bold text-slate-900">
                                    <span class="text-[11px]">{{ $ordersCount }} comanda(s)</span>
                                    <span class="text-xs sm:text-sm font-black text-emerald-700 font-mono tabular-nums">S/. {{ number_format($tableTotal, 2) }}</span>
                                </div>

                                @if($ownerWaiter)
                                    <div class="text-[10px] font-semibold text-slate-600 truncate">
                                        Mozo: <strong class="text-slate-900">{{ $ownerWaiter->name }}</strong>
                                    </div>
                                @endif

                                <div class="flex flex-wrap gap-1">
                                    @foreach($activeOrders as $ord)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] sm:text-[10px] font-mono font-bold {{ $ord->status === 'ready' ? 'bg-emerald-200 text-emerald-900' : 'bg-white text-slate-700 border border-amber-300' }}">
                                            {{ $ord->order_number }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Actions on table (Touch friendly 44px minimum on mobile) -->
                    <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-1.5">
                        @if($isOccupied)
                            @if($canManage)
                                <!-- Button 1: Add more orders / Tomar Pedido on same table -->
                                <a href="{{ route('waiter.orders.create', $table) }}" class="touch-target w-full inline-flex items-center justify-center gap-1 py-2 px-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-[11px] sm:text-xs shadow-sm transition">
                                    <span>➕ {{ $seatedRes ? 'Tomar Pedido' : 'Aumentar' }}</span>
                                </a>

                                <!-- Button 2: Charge unified table bill (ONLY shown when comandas are Ready to serve!) -->
                                @if($table->can_be_charged)
                                    <a href="{{ route('waiter.tables.bill', $table) }}" class="touch-target w-full inline-flex items-center justify-center gap-1 py-2 px-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] sm:text-xs shadow-sm transition">
                                        <span>💳 Cobrar (S/. {{ number_format($tableTotal, 2) }})</span>
                                    </a>
                                @else
                                    <div class="w-full py-2 px-2 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[10px] text-center">
                                        🍳 En Cocina/Bar (Esperando despacho)
                                    </div>
                                @endif
                            @else
                                <div class="w-full py-2 px-2 rounded-xl bg-slate-200 text-slate-500 font-bold text-[10px] sm:text-[11px] text-center">
                                    🔒 {{ $ownerWaiter->name ?? 'Otro mozo' }}
                                </div>
                            @endif
                        @elseif($isReserved)
                            <div class="w-full py-2 px-2 rounded-xl bg-indigo-100 text-indigo-800 border border-indigo-200 font-extrabold text-[10px] sm:text-[11px] text-center">
                                🔒 Bloqueada (20m antes)
                            </div>
                        @else
                            <!-- Button for available or seated-reservation table: Take order -->
                            <a href="{{ route('waiter.orders.create', $table) }}" class="touch-target w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition">
                                <span>➕ Tomar Pedido</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Reservations List Available for Waiters in Real Time (Below-the-fold deferred rendering) -->
    <div class="deferred-section bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                    <span aria-hidden="true">📅</span> Lista de Reservas de Mesas (Tiempo Real)
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Consulta de reservas programadas, clientes recibidos (sentados) listos para tomar pedido, inasistencias y cancelaciones
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 self-start sm:self-center">
                {{ isset($reservationsList) ? $reservationsList->count() : 0 }} reserva(s) registradas
            </span>
        </div>

        <div class="responsive-table-wrapper" role="region" aria-label="Lista de reservas para mozos" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Cliente</th>
                        <th class="py-3 px-4">Celular</th>
                        <th class="py-3 px-4">Fecha y Hora (Perú)</th>
                        <th class="py-3 px-4 text-center">Comensales</th>
                        <th class="py-3 px-4">Estado de Reserva</th>
                        <th class="py-3 px-4 text-right">Acción Mozo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($reservationsList ?? [] as $res)
                        @php
                            $resTable = $res->table;
                            $seatedForRes = $resTable?->current_seated_reservation;
                            $isSeatedActive = $seatedForRes && $seatedForRes->id === $res->id;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $isSeatedActive ? 'row-highlight-seated bg-emerald-50/50' : '' }}">
                            <td data-label="Mesa" class="py-3 px-4 font-black text-slate-900 whitespace-nowrap">
                                {{ $resTable->table_number ?? 'Mesa' }}
                            </td>
                            <td data-label="Cliente" class="py-3 px-4 font-bold text-slate-800">
                                <div>{{ $res->customer_name }}</div>
                                @if($res->notes)
                                    <div class="text-[11px] text-slate-500 italic font-normal">"{{ $res->notes }}"</div>
                                @endif
                            </td>
                            <td data-label="Celular" class="py-3 px-4 font-mono tabular-nums text-slate-600 whitespace-nowrap">
                                {{ $res->customer_phone }}
                            </td>
                            <td data-label="Fecha y Hora" class="py-3 px-4 font-mono tabular-nums font-bold text-indigo-700 whitespace-nowrap">
                                <div>{{ $res->reservation_date ? \Carbon\Carbon::parse($res->reservation_date)->format('d/m/Y') : $res->created_at->format('d/m/Y') }}</div>
                                <div class="text-[11px] text-indigo-500">{{ $res->reservation_time }} hrs</div>
                            </td>
                            <td data-label="Comensales" class="py-3 px-4 text-center font-bold text-slate-700 tabular-nums whitespace-nowrap">
                                {{ $res->guests_count }} pers.
                            </td>
                            <td data-label="Estado" class="py-3 px-4 whitespace-nowrap">
                                @if($res->status === 'reserved')
                                    @if($res->isWithinBlockingWindow())
                                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-indigo-600 text-white">
                                            🔒 Reservada (Bloqueada 20m antes)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                            🕒 Programada (Libre hasta {{ $res->block_starts_at->format('H:i') }})
                                        </span>
                                    @endif
                                @elseif($res->status === 'seated')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        ✅ Recibido (Sentados)
                                    </span>
                                @elseif($res->status === 'no_show')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        🚫 No llegaron (No Show)
                                    </span>
                                @elseif($res->status === 'cancelled')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                        ❌ Cancelada
                                    </span>
                                @endif
                            </td>
                            <td data-label="Acción" class="py-3 px-4 text-right whitespace-nowrap">
                                @if($isSeatedActive && $resTable && $resTable->canBeManagedBy(auth()->user()))
                                    <a href="{{ route('waiter.orders.create', $resTable) }}" class="touch-target inline-flex items-center justify-center gap-1 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] shadow-xs transition">
                                        <span>➕ Tomar Pedido</span>
                                    </a>
                                @elseif($res->status === 'reserved' && !$res->isWithinBlockingWindow() && $resTable && $resTable->canBeManagedBy(auth()->user()))
                                    <span class="text-[11px] text-emerald-700 font-bold">Mesa Libre</span>
                                @else
                                    <span class="text-[11px] text-slate-400 font-mono tabular-nums">
                                        {{ $res->resolved_at ? $res->resolved_at->format('H:i') : 'En espera' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state-cell py-8 text-center text-slate-400">
                                No hay reservas registradas en el sistema.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
