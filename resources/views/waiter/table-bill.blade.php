@extends('layouts.app', ['title' => 'Cuenta Unificada - ' . $table->table_number])

@section('content')
<div x-data="{
    currentSignature: @js($liveSignature ?? null),
    isSyncing: false,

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
            console.error('Error checking live table bill:', e);
        } finally {
            this.isSyncing = false;
        }
    }
}" class="max-w-6xl mx-auto space-y-5 sm:space-y-6">

    @php
        $totalUnitsCount = collect($consolidatedDishes)->sum('quantity');
    @endphp

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('waiter.dashboard') }}" aria-label="Volver a mesas" class="touch-target p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition inline-flex items-center justify-center shrink-0" title="Volver a mesas">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xl sm:text-2xl" aria-hidden="true">🧾</span>
                    <h1 class="fluid-heading font-black text-slate-900">Cuenta Unificada: {{ $table->table_number }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-amber-100 text-amber-900 border border-amber-300">
                        {{ $activeOrders->count() }} {{ $activeOrders->count() === 1 ? 'Comanda' : 'Comandas' }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Suma total en tiempo real en Soles (S/.). Al cobrar, la mesa quedará libre automáticamente.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('waiter.orders.create', $table) }}" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-950 border border-amber-300 font-extrabold text-xs sm:text-sm transition">
                <span>➕ Añadir Más Platos</span>
            </a>
        </div>
    </div>

    <!-- Real-time POS Card Limit Alert Banner (≥ S/. 6,900.00 / ≥ S/. 7,000.00) -->
    @if(isset($posAlerts) && $posAlerts->isNotEmpty())
        <div class="space-y-2.5">
            @foreach($posAlerts as $posAlert)
                @php $isBlocked = $posAlert['is_blocked']; @endphp
                <div class="p-4 rounded-2xl border-2 shadow-md flex items-start gap-3 {{ $isBlocked ? 'bg-rose-50 border-rose-500 text-rose-950' : 'bg-amber-50 border-amber-400 text-amber-950' }}">
                    <span class="text-2xl">{{ $isBlocked ? '🚫' : '⚠️' }}</span>
                    <div class="text-xs">
                        <div class="font-black text-sm uppercase">
                            {{ $isBlocked ? "LÍMITE ALCANZADO EN {$posAlert['name']}" : "ALERTA: {$posAlert['name']} CERCA DE S/. " . number_format($posAlert['limit_amount'], 2) }}
                        </div>
                        <p class="mt-0.5 font-semibold">
                            Acumulado hoy: <span class="font-mono">S/. {{ number_format($posAlert['total_charged'], 2) }}</span> / S/. {{ number_format($posAlert['limit_amount'], 2) }}.
                            <strong>No hacer más cobros con tarjeta en este POS.</strong>
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Mobile & Tablet Quick Total Bar (Immediate Visibility Above the Fold) -->
    <div class="xl:hidden bg-slate-900 text-white rounded-2xl p-4 shadow-md border border-slate-800 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Total Unificado a Cobrar</span>
            <div class="flex items-baseline gap-2.5 mt-0.5">
                <span class="text-2xl sm:text-3xl font-black font-mono tabular-nums text-amber-400">S/. {{ number_format($grandTotal, 2) }}</span>
                <span class="text-xs font-semibold text-slate-300">{{ $totalUnitsCount }} ítems &bull; {{ $activeOrders->count() }} comanda(s)</span>
            </div>
        </div>
        <a href="#cobrar-cuenta-box" data-no-spinner="1" class="touch-target inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-black text-xs sm:text-sm shadow-sm transition">
            <span>💳 Ir a Cobrar</span>
            <span aria-hidden="true">↓</span>
        </a>
    </div>

    <!-- REAL-TIME NOTIFICATIONS FROM ADMINISTRATOR: APPROVED OR REJECTED DELETION REQUESTS -->
    @if(isset($myResolvedCancellations) && $myResolvedCancellations->isNotEmpty())
        <div class="space-y-2.5">
            @foreach($myResolvedCancellations as $resLog)
                @php
                    $isApproved = $resLog->status === 'approved';
                @endphp
                <div class="p-4 rounded-2xl border-2 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $isApproved ? 'bg-emerald-50 border-emerald-400 text-emerald-950' : 'bg-rose-50 border-rose-400 text-rose-950' }}">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl">{{ $isApproved ? '✅' : '❌' }}</span>
                        <div class="text-xs space-y-0.5">
                            <div class="font-black text-sm uppercase">
                                {{ $isApproved ? '¡Eliminación APROBADA por el Administrador!' : 'Solicitud de Eliminación RECHAZADA por el Administrador' }}
                            </div>
                            <p class="font-semibold">
                                {{ $resLog->table_name }} ({{ $resLog->order_number }}) &bull; <strong>{{ $resLog->description }}</strong>
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('waiter.cancellations.ack', $resLog) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl font-black text-xs shadow-xs transition cursor-pointer {{ $isApproved ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white' }}">
                            Entendido ✓
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    <!-- REAL-TIME BANNER: REQUESTS CURRENTLY BEING ANALYZED BY ADMINISTRATOR -->
    @if(isset($myPendingCancellations) && $myPendingCancellations->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-950 shadow-sm space-y-1.5">
            <div class="flex items-center gap-2 font-black text-sm">
                <span class="animate-spin">⏳</span>
                <span>Tu comanda / plato está siendo analizado por el Administrador...</span>
            </div>
            <p class="text-xs text-amber-900">
                En cuanto el Administrador decida si es <strong>Aprobada</strong> o <strong>Rechazada</strong>, la cuenta se actualizará inmediatamente en tiempo real.
            </p>
        </div>
    @endif

    <!-- Main Grid: Consolidated items (7 cols) + Individual Comandas & Charge Box (5 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6 items-start">

        <!-- Left / Main: DETALLE UNIFICADO DE CONSUMOS -->
        <section aria-labelledby="detalle-unificado-heading" class="xl:col-span-7 bg-white rounded-2xl shadow-sm border-2 border-slate-200 overflow-hidden">
            <!-- High-Contrast Section Header -->
            <div class="bg-slate-900 text-white px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-lg shrink-0" aria-hidden="true">🍽️</span>
                    <div>
                        <h2 id="detalle-unificado-heading" class="text-sm sm:text-base font-black uppercase tracking-wide text-white">
                            Detalle Unificado de Consumos
                        </h2>
                        <p class="text-[11px] text-slate-300 font-medium">Resumen consolidado de toda la mesa</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 font-black text-xs tabular-nums">
                        {{ $totalUnitsCount }} {{ $totalUnitsCount === 1 ? 'unidad' : 'unidades' }}
                    </span>
                </div>
            </div>

            <div class="p-4 sm:p-6 space-y-4">
                <!-- Mobile & Narrow Tablet Card List (Zero Horizontal Scroll / Zero Hidden Columns) -->
                <div class="md:hidden space-y-2.5">
                    @foreach($consolidatedDishes as $dish)
                        <div class="contained-card p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span class="px-2.5 py-1 rounded-xl bg-amber-500 text-slate-950 font-black font-mono text-sm leading-none shrink-0 shadow-xs">
                                        {{ $dish['quantity'] }}x
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-black text-sm sm:text-base text-slate-900 leading-snug">
                                            {{ $dish['dish_name'] }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            @if(($dish['destination'] ?? 'kitchen') === 'bar')
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-cyan-100 text-cyan-900 border border-cyan-200">🍹 Bar</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-orange-100 text-orange-900 border border-orange-200">🍳 Cocina</span>
                                            @endif
                                            <span class="text-[11px] font-mono tabular-nums font-semibold text-slate-500">
                                                P. Unit: S/. {{ number_format($dish['price'], 2) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Subtotal</span>
                                    <span class="font-mono tabular-nums font-black text-base text-emerald-700">
                                        S/. {{ number_format($dish['subtotal'], 2) }}
                                    </span>
                                </div>
                            </div>

                            @if(!empty($dish['notes']))
                                <div class="px-2.5 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium italic">
                                    📝 Notas: {{ implode(' · ', $dish['notes']) }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Tablet (768px+) & Desktop High-Contrast Table -->
                <div class="hidden md:block responsive-table-wrapper rounded-xl border border-slate-200" role="region" aria-label="Detalle unificado de consumos" tabindex="0">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-200 text-[11px] font-black uppercase text-slate-600 tracking-wider">
                                <th class="py-3 px-4 w-20">Cant.</th>
                                <th class="py-3 px-4">Plato / Bebida</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Precio Unit.</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 text-sm">
                            @foreach($consolidatedDishes as $dish)
                                <tr class="odd:bg-white even:bg-slate-50/60 hover:bg-amber-50/40 transition">
                                    <td class="py-3.5 px-4 align-top">
                                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 border border-amber-300 font-black font-mono text-sm">
                                            {{ $dish['quantity'] }}x
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 align-top">
                                        <div class="font-black text-slate-900 flex flex-wrap items-center gap-2">
                                            <span>{{ $dish['dish_name'] }}</span>
                                            @if(($dish['destination'] ?? 'kitchen') === 'bar')
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-cyan-100 text-cyan-900 border border-cyan-200">🍹 Bar</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-orange-100 text-orange-900 border border-orange-200">🍳 Cocina</span>
                                            @endif
                                        </div>
                                        @if(!empty($dish['notes']))
                                            <div class="mt-1 inline-block px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-xs text-amber-900 italic">
                                                📝 {{ implode(' · ', $dish['notes']) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono tabular-nums font-semibold text-slate-600 whitespace-nowrap align-top">
                                        S/. {{ number_format($dish['price'], 2) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono tabular-nums font-black text-base text-emerald-700 whitespace-nowrap align-top">
                                        S/. {{ number_format($dish['subtotal'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Prominent Grand Total Banner -->
                <div class="p-4 sm:p-5 rounded-2xl bg-emerald-50 border-2 border-emerald-300 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-black text-sm sm:text-base text-emerald-950 block">Total General de la Mesa</span>
                        <span class="text-xs font-semibold text-emerald-700">{{ $activeOrders->count() }} comanda(s) &bull; {{ $totalUnitsCount }} unidad(es) consumidas</span>
                    </div>
                    <span class="font-black font-mono tabular-nums text-2xl sm:text-3xl text-emerald-700">
                        S/. {{ number_format($grandTotal, 2) }}
                    </span>
                </div>
            </div>
        </section>

        <!-- Right Column (5 cols): COMANDAS DE ESTA MESA + Charge CTA -->
        <div class="xl:col-span-5 space-y-5">

            <!-- COMANDAS DE ESTA MESA (High Visibility Card Container) -->
            <section aria-labelledby="comandas-mesa-heading" class="bg-white rounded-2xl shadow-sm border-2 border-slate-200 overflow-hidden">
                <div class="bg-slate-800 text-white px-4 sm:px-5 py-3.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-base shrink-0" aria-hidden="true">🧾</span>
                        <div>
                            <h2 id="comandas-mesa-heading" class="text-sm sm:text-base font-black uppercase tracking-wide text-white">
                                Comandas de esta Mesa
                            </h2>
                            <p class="text-[11px] text-slate-300">Desglose individual por pedido enviado</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 font-black text-xs tabular-nums shrink-0">
                        {{ $activeOrders->count() }}
                    </span>
                </div>

                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-3.5">
                    @foreach($activeOrders as $order)
                        @php
                            $orderIsReady = $order->status === 'ready';
                        @endphp
                        <article class="contained-card rounded-2xl border-2 {{ $orderIsReady ? 'border-emerald-300' : 'border-blue-200' }} bg-white overflow-hidden shadow-xs">
                            <!-- Comanda Card Header -->
                            <div class="px-3.5 py-3 {{ $orderIsReady ? 'bg-emerald-50/80 border-b border-emerald-200' : 'bg-blue-50/70 border-b border-blue-200' }} flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono font-black text-xs">
                                        {{ $order->order_number }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-600 font-mono tabular-nums">
                                        🕒 {{ $order->created_at->format('H:i') }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-lg text-[11px] font-black {{ $orderIsReady ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white' }}">
                                        {{ $orderIsReady ? '🔔 Para Servir' : '🍳 Cocina y Bar' }}
                                    </span>
                                </div>
                                <span class="text-emerald-800 font-black font-mono tabular-nums text-base sm:text-lg">
                                    S/. {{ number_format($order->total, 2) }}
                                </span>
                            </div>

                            <!-- Individual 1x items inside this comanda (read-only on Cuenta view) -->
                            <div class="divide-y divide-slate-100 px-3.5 py-1.5">
                                @foreach($order->items as $item)
                                    <div class="py-2 flex items-start justify-between gap-2.5">
                                        <div class="flex items-start gap-2 min-w-0">
                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 border border-amber-200 font-black font-mono text-[11px] shrink-0">
                                                {{ $item->quantity }}x
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-xs sm:text-sm text-slate-900 leading-snug">
                                                    {{ $item->dish_name }}
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                                    @if($item->destination === 'bar')
                                                        <span class="text-[10px] font-bold text-cyan-800 bg-cyan-50 px-1.5 py-0.2 rounded">🍹 Bar</span>
                                                    @else
                                                        <span class="text-[10px] font-bold text-orange-800 bg-orange-50 px-1.5 py-0.2 rounded">🍳 Cocina</span>
                                                    @endif
                                                    @if($item->notes)
                                                        <span class="text-[11px] text-amber-800 italic">"{{ $item->notes }}"</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <span class="font-mono tabular-nums text-slate-800 font-extrabold text-xs sm:text-sm whitespace-nowrap shrink-0">
                                            S/. {{ number_format($item->price * $item->quantity, 2) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            @if($order->notes)
                                <div class="px-3.5 py-2 bg-amber-50/70 border-t border-amber-200/80 text-xs text-amber-950">
                                    <strong class="font-extrabold">Nota comanda:</strong> {{ $order->notes }}
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>

            <!-- Pay & Free Table Action Box (with POS Selection; tips are recorded in Caja) -->
            <div id="cobrar-cuenta-box"
                 x-data="{
                     baseTotal: {{ (float) $grandTotal }},
                     paymentMethod: 'efectivo',
                     selectedPosId: '{{ $myAssignedPos['id'] ?? ($posTerminals->first()['id'] ?? '') }}'
                 }"
                 class="bg-gradient-to-br from-slate-900 to-slate-800 text-white p-5 sm:p-6 rounded-2xl shadow-xl space-y-4 scroll-mt-24">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Monto Final a Cobrar (Soles)</span>
                    <div class="text-3xl sm:text-4xl font-black font-mono tabular-nums text-amber-400 mt-1">
                        S/. {{ number_format($grandTotal, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-300 mt-1">
                        Las propinas (tips) se entregan y registran directamente en <strong>Caja</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('waiter.tables.pay', $table) }}" class="space-y-3.5" onsubmit="return confirm('¿Confirmas el cobro de la {{ $table->table_number }}? La mesa quedará libre y se enviará a Caja.')">
                    @csrf

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-300 mb-1">Método de Pago</label>
                        <select name="payment_method" x-model="paymentMethod" class="touch-target w-full px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-600 text-white text-xs font-bold focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <option value="efectivo">💵 Efectivo</option>
                            <option value="yape_plin">📱 Yape / Plin</option>
                            <option value="tarjeta">💳 Tarjeta (POS)</option>
                            <option value="mixto">🔀 Mixto</option>
                        </select>
                    </div>

                    <!-- POS Terminal selector (only when paying with card) -->
                    <div x-show="paymentMethod === 'tarjeta'" x-cloak class="space-y-1">
                        <label class="block text-[10px] font-extrabold uppercase tracking-wider text-cyan-300 mb-1">Terminal POS para Tarjeta</label>
                        <select name="pos_terminal_id" x-model="selectedPosId" class="touch-target w-full px-3 py-2.5 rounded-xl bg-slate-800 border border-cyan-500/60 text-white text-xs font-bold focus:ring-2 focus:ring-cyan-400 focus:outline-none">
                            @foreach($posTerminals ?? [] as $pos)
                                <option value="{{ $pos['id'] }}">
                                    {{ $pos['name'] }}{{ $pos['assigned_waiter_name'] ? ' - ' . $pos['assigned_waiter_name'] : '' }} (S/. {{ number_format($pos['total_charged'], 2) }} / {{ number_format($pos['limit_amount'], 0) }}){{ $pos['is_blocked'] ? ' 🚫 LÍMITE' : ($pos['is_warning'] ? ' ⚠️ CERCA' : '') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <p class="text-[11px] text-slate-300 leading-relaxed">
                        Al confirmar, todas las comandas pasarán a <strong>"Cobradas"</strong> y la <strong>{{ $table->table_number }} quedará libre</strong>.
                    </p>

                    <button type="submit" class="touch-target w-full py-4 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-black text-sm uppercase tracking-wider shadow-lg shadow-emerald-500/20 active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span>Cobrar Cuenta y Liberar Mesa</span>
                    </button>
                </form>

                <div class="text-center">
                    <a href="{{ route('waiter.dashboard') }}" class="text-xs text-slate-400 hover:text-white transition font-semibold">
                        Volver sin cobrar
                    </a>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
