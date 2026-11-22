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
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('waiter.dashboard') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Volver a mesas">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl">🧾</span>
                    <h1 class="text-2xl font-black text-slate-900">Cuenta Unificada: {{ $table->table_number }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-amber-100 text-amber-800 border border-amber-300">
                        {{ $activeOrders->count() }} Comanda(s) Activas
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Suma total en tiempo real de todas las comandas de esta mesa. Al cobrar, la mesa quedará libre automáticamente.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('waiter.orders.create', $table) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition">
                <span>➕ Añadir Más Platos</span>
            </a>
        </div>
    </div>

    <!-- Main Grid: Consolidated items + Individual Comandas breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Consolidated Items Table -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span>🍽️</span> Detalle Unificado de Consumos
                </h2>
                <span class="text-xs text-slate-400 font-medium">Consolidado de toda la mesa</span>
            </div>

            <div class="overflow-x-auto">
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
                                <td class="py-3 px-3 text-right font-mono text-slate-500">${{ number_format($dish['price'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-black text-slate-900">${{ number_format($dish['subtotal'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Grand Total Bar -->
            <div class="pt-4 border-t-2 border-slate-200 flex items-center justify-between text-base">
                <span class="font-black text-slate-700">Total General de la Mesa:</span>
                <span class="font-black font-mono text-2xl text-emerald-600">${{ number_format($grandTotal, 2) }}</span>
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
                                <span class="text-emerald-700 font-black">${{ number_format($order->total, 2) }}</span>
                            </div>

                            <!-- Individual items inside this comanda with delete button (opens Justification Modal) -->
                            <div class="space-y-1 pt-1 border-t border-slate-200/70">
                                @foreach($order->items as $item)
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-700">
                                        <span><strong>{{ $item->quantity }}x</strong> {{ $item->dish_name }} (${{ number_format($item->subtotal, 2) }})</span>
                                        <button type="button"
                                                @click="openCancelModal('{{ route('waiter.orders.items.delete', [$order, $item]) }}', 'Eliminar Plato de la Cuenta', '{{ $item->quantity }}x {{ addslashes($item->dish_name) }} ({{ $order->order_number }})')"
                                                class="text-rose-500 hover:text-rose-700 font-bold px-1 cursor-pointer"
                                                title="Eliminar plato individual con justificación">
                                            🗑️
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-200/70 flex items-center justify-between">
                                <span>Hora: {{ $order->created_at->format('H:i') }}</span>
                                <button type="button"
                                        @click="openCancelModal('{{ route('waiter.orders.delete', $order) }}', 'Anular Comanda Entera', 'Comanda {{ $order->order_number }} ($' + '{{ number_format($order->total, 2) }}' + ')')"
                                        class="text-rose-600 hover:underline font-bold text-[10px] cursor-pointer">
                                    🗑️ Anular Comanda
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Pay & Free Table Action Box -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white p-5 rounded-2xl shadow-xl space-y-4">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Monto Final a Cobrar</span>
                    <div class="text-3xl font-black font-mono text-amber-400 mt-1">
                        ${{ number_format($grandTotal, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-300 mt-1">
                        Al confirmar el cobro, todas las comandas de esta mesa pasarán a estado <strong>"Cobradas"</strong> y la <strong>{{ $table->table_number }} quedará libre</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('waiter.tables.pay', $table) }}" onsubmit="return confirm('¿Confirmas el cobro total de ${{ number_format($grandTotal, 2) }} para la {{ $table->table_number }}? La mesa quedará libre.')">
                    @csrf
                    <button type="submit" class="w-full py-4 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-black text-sm uppercase tracking-wider shadow-lg shadow-emerald-500/20 active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer">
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

    <!-- MANDATORY JUSTIFICATION MODAL FOR DELETING A DISH OR CANCELLING AN ORDER -->
    <div x-show="showCancelModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCancelModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 border-2 border-rose-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-rose-700 flex items-center gap-2">
                    <span>🚨</span> <span x-text="cancelTitle"></span>
                </h2>
                <button @click="showCancelModal = false" type="button" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900">
                <span class="font-bold block text-rose-700 uppercase text-[10px]">Elemento a eliminar / anular:</span>
                <span class="font-black text-sm" x-text="cancelTargetDescription"></span>
            </div>

            <form method="POST" :action="cancelActionUrl" class="space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1">
                        Justificación Obligatoria *
                    </label>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Indica por qué estás eliminando este plato o anulando la comanda. Se notificará en tiempo real a Administración, Cocina y Bar.
                    </p>

                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <button type="button" @click="cancelReason = 'Cliente cambió de opinión'" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition">
                            Cliente cambió de opinión
                        </button>
                        <button type="button" @click="cancelReason = 'Error al digitar el pedido'" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition">
                            Error al digitar el pedido
                        </button>
                        <button type="button" @click="cancelReason = 'Demora en preparación'" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition">
                            Demora en preparación
                        </button>
                        <button type="button" @click="cancelReason = 'Producto agotado en cocina/bar'" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition">
                            Producto agotado
                        </button>
                    </div>

                    <textarea name="reason"
                              x-model="cancelReason"
                              required
                              minlength="3"
                              rows="3"
                              placeholder="Escribe aquí el motivo detallado de la eliminación o anulación..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCancelModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow-md transition cursor-pointer">
                        Confirmar y Reportar
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
