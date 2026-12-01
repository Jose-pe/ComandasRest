@extends('layouts.app', ['title' => 'Mis Comandas en Tiempo Real'])

@section('content')
<div x-data="{
    showCancelModal: false,
    cancelActionUrl: '',
    cancelTitle: '',
    cancelTargetDescription: '',
    cancelReason: '',
    currentSignature: null,
    lastSyncTime: '',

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
        if (this.showCancelModal) return; // Don't reload while waiter is typing a justification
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
            console.error('Error checking live waiter status:', e);
        }
    }
}" class="space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">📋</span>
                <h1 class="fluid-heading font-black text-slate-900">Mis Comandas</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Comandas de <strong class="text-slate-800">{{ auth()->user()->name }}</strong> &bull; Cada plato se lista por separado (1x) &bull; Moneda: <strong>Soles (S/.)</strong>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('waiter.dashboard') }}" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs sm:text-sm shadow-md transition">
                <span>➕ Nueva Comanda</span>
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
                            <p class="text-[11px] opacity-85">
                                @if($isApproved)
                                    El plato/comanda fue eliminado y el total a pagar de la mesa se ha recalculado automáticamente.
                                @else
                                    No se autorizó la eliminación. El plato/comanda continúa activo en la cuenta de la mesa.
                                @endif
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
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-950 shadow-sm space-y-2">
            <div class="flex items-center gap-2 font-black text-sm">
                <span class="animate-spin">⏳</span>
                <span>Tu comanda / plato está siendo analizado por el Administrador...</span>
            </div>
            <p class="text-xs text-amber-900">
                El Administrador ha recibido tu solicitud en tiempo real. En cuanto decida si es <strong>Aprobada</strong> o <strong>Rechazada</strong>, se actualizará esta pantalla inmediatamente:
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                @foreach($myPendingCancellations as $pend)
                    <div class="p-2.5 rounded-xl bg-white border border-amber-300 text-xs flex items-center justify-between">
                        <div>
                            <span class="font-black">{{ $pend->table_name }} ({{ $pend->order_number }})</span>: {{ $pend->description }}
                            <div class="text-[11px] text-amber-800 italic">Motivo: "{{ $pend->reason }}"</div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-amber-200 text-amber-950 font-black text-[10px] uppercase">
                            En Análisis
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Active Tables with Unified Bill Quick Action -->
    @if(isset($myActiveTables) && $myActiveTables->isNotEmpty())
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                    <span>💳</span> Mis Mesas con Cuentas Activas por Cobrar (Total Recalculado en Vivo)
                </h2>
                <span class="text-xs text-slate-500" x-text="lastSyncTime ? 'Sinc.: ' + lastSyncTime : 'Unificación de pedidos'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($myActiveTables as $actTable)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-extrabold text-sm text-slate-900">{{ $actTable->table_number }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $actTable->active_orders_count }} comanda(s) &bull; <strong class="text-emerald-700 font-mono">S/. {{ number_format($actTable->active_orders_total, 2) }}</strong>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('waiter.orders.create', $actTable) }}" aria-label="Añadir más platos" class="touch-target px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition inline-flex items-center justify-center" title="Añadir más platos">
                                ➕
                            </a>
                            @if($actTable->can_be_charged)
                                <a href="{{ route('waiter.tables.bill', $actTable) }}" class="touch-target px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-xs transition whitespace-nowrap inline-flex items-center justify-center">
                                    Cobrar Mesa &rarr;
                                </a>
                            @else
                                <span class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[10px] whitespace-nowrap">
                                    🍳 En preparación
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Status Filter Tabs (3 Official States) -->
    <div class="flex items-center gap-2 bg-white p-2 rounded-2xl shadow-sm border border-slate-200 overflow-x-auto text-xs font-bold">
        <a href="{{ route('waiter.my-orders', ['status' => 'active']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ $status === 'active' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            🔥 Todas las Activas
        </a>
        <a href="{{ route('waiter.my-orders', ['status' => 'cooking']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap flex items-center gap-1.5 {{ $status === 'cooking' ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-700 bg-blue-50 hover:bg-blue-100' }}">
            <span>🍳</span> 1. En curso / En Cocina y Bar
        </a>
        <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap flex items-center gap-1.5 {{ $status === 'ready' ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">
            <span>🔔</span> 2. Listas para servir
        </a>
        <a href="{{ route('waiter.my-orders', ['status' => 'paid']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap flex items-center gap-1.5 {{ $status === 'paid' ? 'bg-purple-600 text-white shadow-sm' : 'text-purple-700 bg-purple-50 hover:bg-purple-100' }}">
            <span>✅</span> 3. Cobradas
        </a>
    </div>

    <!-- Orders Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($orders as $order)
            @php
                $isCooking = $order->status === 'cooking' || $order->status === 'pending';
                $isReady = $order->status === 'ready';
                $isPaid = $order->status === 'paid';
            @endphp
            <div class="bg-white rounded-2xl p-5 border-2 {{ $isReady ? 'border-emerald-400 ring-4 ring-emerald-50 shadow-lg' : ($isCooking ? 'border-blue-200' : 'border-slate-200 opacity-90') }} shadow-sm flex flex-col justify-between transition">
                <div>
                    <!-- Order Header -->
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-black text-lg text-slate-900">{{ $order->table_name }}</span>
                                <span class="font-mono text-xs font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">{{ $order->order_number }}</span>
                            </div>
                            <span class="text-[11px] text-slate-400">Tomado a las {{ $order->created_at->format('H:i') }} (hace {{ $order->elapsed_minutes }}m)</span>
                        </div>

                        <!-- Status badge (3 Official States) -->
                        <div>
                            @if($isCooking)
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping"></span> En curso / En Cocina
                                </span>
                            @elseif($isReady)
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500 text-white shadow-sm animate-pulse-slow">
                                    ¡LISTA PARA SERVIR!
                                </span>
                            @elseif($isPaid)
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                    ✅ Cobrada
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($order->pendingCancellation)
                        <div class="mt-2 p-2.5 rounded-xl bg-amber-100 border border-amber-300 text-xs text-amber-950 font-bold flex items-center gap-2">
                            <span class="animate-spin">⏳</span>
                            <span>Tu solicitud de anulación de esta comanda está siendo analizada por el Administrador.</span>
                        </div>
                    @endif

                    <!-- Items List: Each dish unit is listed separately (1x) with its own Delete 1x Dish Button -->
                    <div class="py-3 space-y-2">
                        @foreach($order->items as $item)
                            <div class="flex items-start justify-between gap-2 text-xs p-2.5 rounded-xl {{ $item->pendingCancellation ? 'bg-amber-50 border-2 border-amber-300' : 'bg-slate-50 border border-slate-200/80' }}">
                                <div class="flex-1">
                                    <div class="font-extrabold text-slate-800 flex flex-wrap items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-black text-[11px]">1x</span>
                                        <span>{{ $item->dish_name }}</span>
                                        @if($item->destination === 'bar')
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800">🍹 Bar</span>
                                        @else
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-orange-100 text-orange-800">🍳 Cocina</span>
                                        @endif

                                        @if($item->status === 'ready')
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">✓ Listo</span>
                                        @endif

                                        @if($item->pendingCancellation)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-300 text-amber-950 animate-pulse">
                                                ⏳ En análisis por Admin
                                            </span>
                                        @endif
                                    </div>
                                    @if($item->notes)
                                        <p class="text-[11px] text-amber-700 bg-amber-50 rounded px-1.5 py-0.5 mt-0.5 italic">
                                            "{{ $item->notes }}"
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-mono text-slate-700 font-bold">S/. {{ number_format($item->price, 2) }}</span>

                                    @if(!$isPaid)
                                        <!-- Individual 1x Dish Deletion Button -> Opens Justification Modal -->
                                        <button type="button"
                                                @click="openCancelModal('{{ route('waiter.orders.items.delete', [$order, $item]) }}', 'Eliminar 1x Plato Individual', '1x {{ addslashes($item->dish_name) }} ({{ $order->order_number }} - {{ $order->table_name }})')"
                                                title="Eliminar este 1x plato con justificación"
                                                aria-label="Eliminar 1x {{ $item->dish_name }}"
                                                class="touch-target inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold text-[10px] transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            <span>1x</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- General Order Notes -->
                    @if($order->notes)
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-600 mb-3">
                            <span class="font-bold text-slate-700">Nota mesa:</span> {{ $order->notes }}
                        </div>
                    @endif
                </div>

                <!-- Footer with total and Actions -->
                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 font-semibold">Subtotal de esta Comanda:</span>
                        <span class="font-black text-slate-900 text-base font-mono">S/. {{ number_format($order->total, 2) }}</span>
                    </div>

                    @if($order->table && !$isPaid)
                        <div class="flex items-center justify-between text-[11px] bg-emerald-50/70 px-2.5 py-1.5 rounded-lg border border-emerald-200 text-emerald-900">
                            <span>Total acumulado {{ $order->table_name }}:</span>
                            <span class="font-black font-mono">S/. {{ number_format($order->table->active_orders_total, 2) }}</span>
                        </div>
                    @endif

                    <!-- Actions: "los botones de ver y cobrar cuenta de mesa solo aparezca cuando las comandas esten listas para servir" -->
                    @if(!$isPaid)
                        <div class="grid grid-cols-1 gap-2 pt-1">
                            @if($isReady && (!$order->table || $order->table->can_be_charged))
                                @if($order->table)
                                    <a href="{{ route('waiter.tables.bill', $order->table) }}" class="touch-target w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-500/20 active:scale-98 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <span>💳 Ver y Cobrar Cuenta de la Mesa</span>
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('waiter.orders.pay', $order) }}">
                                        @csrf
                                        <button type="submit" class="touch-target w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md active:scale-98 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span>💳 Cobrar Comanda</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <div class="w-full py-2 px-3 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[11px] text-center">
                                    🍳 En preparación (Cobro disponible cuando esté Lista para servir)
                                </div>
                            @endif

                            <!-- Delete Entire Comanda Button -> Opens Justification Modal -->
                            <button type="button"
                                    @click="openCancelModal('{{ route('waiter.orders.delete', $order) }}', 'Anular Comanda Entera', 'Comanda {{ $order->order_number }} de {{ $order->table_name }} (S/. ' + '{{ number_format($order->total, 2) }}' + ')')"
                                    class="touch-target w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>🗑️ Anular / Eliminar Comanda Entera</span>
                            </button>
                        </div>
                    @else
                        <div class="text-center text-xs text-purple-700 font-bold bg-purple-50 p-2 rounded-xl border border-purple-200">
                            Comanda cobrada &bull; Mesa liberada
                        </div>
                    @endif
                </div>

            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <span class="text-4xl">📋</span>
                <h3 class="font-bold text-slate-800 text-base mt-2">No hay comandas en este estado</h3>
                <p class="text-xs text-slate-500 mt-1">Toma un nuevo pedido en el salón para comenzar.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $orders->links() }}
    </div>

    <!-- MANDATORY JUSTIFICATION MODAL FOR DELETING A DISH OR CANCELLING AN ORDER -->
    <div x-show="showCancelModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCancelModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-5 sm:p-6 space-y-4 border-2 border-rose-200 max-h-[90dvh] overflow-y-auto">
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

                    <!-- Quick Reason Chips -->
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
