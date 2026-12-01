@extends('layouts.app', ['title' => 'Cuenta Unificada - ' . $table->table_number])

@section('content')
<div x-data="{
    showCancelModal: false,
    cancelActionUrl: '',
    cancelTitle: '',
    cancelTargetDescription: '',
    cancelReason: '',
    currentSignature: null,

    init() {
        this.checkLiveStatus(true);
        setInterval(() => this.checkLiveStatus(false), 3000);
    },

    openCancelModal(url, title, description) {
        this.cancelActionUrl = url;
        this.cancelTitle = title;
        this.cancelTargetDescription = description;
        this.cancelReason = '';
        this.showCancelModal = true;
    },

    async checkLiveStatus(isFirst) {
        if (this.showCancelModal) return;
        try {
            const res = await fetch('{{ route('waiter.api.live') }}');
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
            console.error('Error checking live table bill:', e);
        }
    }
}" class="max-w-4xl mx-auto space-y-6">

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
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-amber-100 text-amber-800 border border-amber-300">
                        {{ $activeOrders->count() }} Comanda(s)
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Suma total en tiempo real en Soles (S/.). Al cobrar, la mesa quedará libre automáticamente.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('waiter.orders.create', $table) }}" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition">
                <span>➕ Añadir Más Platos</span>
            </a>
        </div>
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

    <!-- Main Grid: Consolidated items + Individual Comandas breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Consolidated Items Table -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span aria-hidden="true">🍽️</span> Detalle Unificado de Consumos
                </h2>
                <span class="text-xs text-slate-400 font-medium">Consolidado de la mesa</span>
            </div>

            <div class="responsive-table-wrapper" role="region" aria-label="Detalle unificado de consumos" tabindex="0">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[11px] font-extrabold uppercase text-slate-400 tracking-wider">
                            <th class="py-2.5 px-3">Cant.</th>
                            <th class="py-2.5 px-3">Plato / Bebida</th>
                            <th class="py-2.5 px-3 text-right">Precio Unit.</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($consolidatedDishes as $dish)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-3 font-black text-amber-600 text-sm">{{ $dish['quantity'] }}x</td>
                                <td class="py-3 px-3">
                                    <div class="font-extrabold text-slate-900 flex items-center gap-1.5">
                                        <span>{{ $dish['dish_name'] }}</span>
                                        @if(($dish['destination'] ?? 'kitchen') === 'bar')
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800">🍹 Bar</span>
                                        @else
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-orange-100 text-orange-800">🍳 Cocina</span>
                                        @endif
                                    </div>
                                    @if(!empty($dish['notes']))
                                        <div class="text-[11px] text-slate-400 italic">
                                            Notas: {{ implode(', ', $dish['notes']) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-500">S/. {{ number_format($dish['price'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-black text-slate-900">S/. {{ number_format($dish['subtotal'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Grand Total Bar -->
            <div class="pt-4 border-t-2 border-slate-200 flex items-center justify-between text-base">
                <span class="font-black text-slate-700">Total General de la Mesa:</span>
                <span class="font-black font-mono text-2xl text-emerald-600">S/. {{ number_format($grandTotal, 2) }}</span>
            </div>
        </div>

        <!-- Right 1 Col: Individual Comandas List + Charge CTA -->
        <div class="space-y-4">

            <!-- Comandas Individuales que componen esta cuenta -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                    <span>🧾</span> Comandas de esta Mesa ({{ $activeOrders->count() }})
                </h3>

                <div class="space-y-2.5">
                    @foreach($activeOrders as $order)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                            <div class="flex items-center justify-between font-bold text-slate-800">
                                <span class="font-mono text-slate-900">{{ $order->order_number }}</span>
                                <span class="text-emerald-700 font-black font-mono">S/. {{ number_format($order->total, 2) }}</span>
                            </div>

                            <!-- Individual 1x items inside this comanda (read-only on Cuenta view: no delete dish or cancel order buttons) -->
                            <div class="space-y-1.5 pt-1 border-t border-slate-200/70">
                                @foreach($order->items as $item)
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-700 p-1 rounded">
                                        <div>
                                            <span class="px-1 py-0.2 rounded bg-amber-100 text-amber-800 font-black text-[10px]">1x</span>
                                            <span class="font-semibold">{{ $item->dish_name }}</span>
                                        </div>
                                        <span class="font-mono tabular-nums text-slate-600 font-bold">S/. {{ number_format($item->price, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-200/70 flex items-center justify-between">
                                <span>Hora: {{ $order->created_at->format('H:i') }}</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                    {{ $order->status === 'ready' ? '✓ Lista para servir' : 'En curso' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Pay & Free Table Action Box -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-xl space-y-4">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Monto Final a Cobrar (Soles)</span>
                    <div class="text-3xl font-black font-mono text-amber-400 mt-1">
                        S/. {{ number_format($grandTotal, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-300 mt-1">
                        Al confirmar el cobro, todas las comandas de esta mesa pasarán a estado <strong>"Cobradas"</strong> y la <strong>{{ $table->table_number }} quedará libre</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('waiter.tables.pay', $table) }}" onsubmit="return confirm('¿Confirmas el cobro total de S/. {{ number_format($grandTotal, 2) }} para la {{ $table->table_number }}? La mesa quedará libre.')">
                    @csrf
                    <button type="submit" class="touch-target w-full py-4 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-black text-sm uppercase tracking-wider shadow-lg shadow-emerald-500/20 active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span>Cobrar Cuenta y Liberar Mesa</span>
                    </button>
                </form>

                <div class="text-center">
                    <a href="{{ route('waiter.dashboard') }}" class="text-xs text-slate-400 hover:text-white transition">
                        Volver sin cobrar
                    </a>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
