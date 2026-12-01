@extends('layouts.app', ['title' => 'Pantalla de Cocina (KDS) en Tiempo Real'])

@section('content')
<div x-data="{
    orders: [],
    cancellations: [],
    previousOrderIds: new Set(),
    previousCancellationIds: new Set(),
    soundEnabled: true,
    processingOrderId: null,
    lastUpdated: '',
    currentTime: '',
    showDispatchedDrawer: false,
    dispatchedOrders: {{ json_encode($dispatchedToday) }},
    yellowThreshold: {{ $settings->timer_yellow_minutes }},
    redThreshold: {{ $settings->timer_red_minutes }},

    init() {
        // Clock tick every second
        this.updateClock();
        setInterval(() => this.updateClock(), 1000);

        // Fetch initial orders
        this.fetchOrders();

        // Real-time polling every 3 seconds
        setInterval(() => this.fetchOrders(), 3000);

        // Local timer progression every second for live countdown
        setInterval(() => {
            this.orders.forEach(order => {
                order.elapsed_seconds++;
                order.elapsed_minutes = Math.floor(order.elapsed_seconds / 60);

                // Configurable dynamic rule
                if (order.elapsed_minutes < this.yellowThreshold) {
                    order.timer_status = 'white';
                } else if (order.elapsed_minutes <= this.redThreshold) {
                    order.timer_status = 'yellow';
                } else {
                    order.timer_status = 'red';
                }
            });
        }, 1000);
    },

    updateClock() {
        const now = new Date();
        this.currentTime = new Intl.DateTimeFormat('es-PE', {
            timeZone: 'America/Lima',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).format(now);
    },

    formatTime(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    },

    async fetchOrders() {
        try {
            const res = await fetch('{{ route('kitchen.api.orders') }}');
            const data = await res.json();
            if (data.success) {
                if (data.settings) {
                    this.yellowThreshold = data.settings.timer_yellow_minutes;
                    this.redThreshold = data.settings.timer_red_minutes;
                }
                // Check for new orders to trigger bell sound
                const currentIds = new Set(data.orders.map(o => o.id));
                if (this.previousOrderIds.size > 0) {
                    let hasNew = false;
                    for (let id of currentIds) {
                        if (!this.previousOrderIds.has(id)) {
                            hasNew = true;
                            break;
                        }
                    }
                    if (hasNew && this.soundEnabled && window.playKitchenBell) {
                        window.playKitchenBell();
                    }
                }
                this.previousOrderIds = currentIds;
                this.orders = data.orders;
                if (data.cancellations) {
                    const cancelIds = new Set(data.cancellations.map(c => c.id));
                    if (this.previousCancellationIds.size > 0) {
                        for (let cid of cancelIds) {
                            if (!this.previousCancellationIds.has(cid)) {
                                if (this.soundEnabled && window.playKitchenBell) window.playKitchenBell();
                                break;
                            }
                        }
                    }
                    this.previousCancellationIds = cancelIds;
                    this.cancellations = data.cancellations;
                }
                this.lastUpdated = new Date().toLocaleTimeString('es-ES');
            }
        } catch (e) {
            console.error('Error fetching kitchen orders:', e);
        }
    },

    async dispatchOrder(orderId) {
        if (this.processingOrderId === orderId) return;
        this.processingOrderId = orderId;
        try {
            const res = await fetch(`/cocina/orders/${orderId}/despachar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                // Remove from active list immediately
                const dispatched = this.orders.find(o => o.id === orderId);
                if (dispatched) {
                    this.dispatchedOrders.unshift({
                        id: dispatched.id,
                        order_number: dispatched.order_number,
                        table_name: dispatched.table_name,
                        user: { name: dispatched.waiter_name },
                        elapsed_minutes: dispatched.elapsed_minutes,
                        items: dispatched.items,
                        dispatched_at: new Date().toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })
                    });
                }
                this.orders = this.orders.filter(o => o.id !== orderId);
                this.previousOrderIds.delete(orderId);
            }
        } catch (e) {
            alert('Error al despachar comanda. Intenta nuevamente.');
        } finally {
            this.processingOrderId = null;
        }
    },

    async revertOrder(orderId) {
        if (this.processingOrderId === orderId) return;
        this.processingOrderId = orderId;
        try {
            const res = await fetch(`/cocina/orders/${orderId}/revertir`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                this.dispatchedOrders = this.dispatchedOrders.filter(o => o.id !== orderId);
                this.fetchOrders();
            }
        } catch (e) {
            alert('Error al revertir comanda.');
        } finally {
            this.processingOrderId = null;
        }
    }
}" class="space-y-6">

    <!-- Top KDS Control Bar -->
    <div class="bg-slate-900 text-white p-3.5 sm:p-5 rounded-2xl shadow-xl flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 sm:gap-4 border border-slate-800">
        <!-- Title & Clock -->
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center text-xl sm:text-2xl border border-orange-500/30 shrink-0">
                👨‍🍳
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="fluid-heading font-black tracking-tight text-white">Pantalla de Cocina (KDS)</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> Tiempo Real
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] sm:text-xs text-slate-400 mt-0.5">
                    <span class="font-mono tabular-nums text-amber-400 font-bold" x-text="'Reloj: ' + currentTime"></span>
                    <span>&bull;</span>
                    <span class="tabular-nums" x-text="'Última sinc.: ' + lastUpdated"></span>
                </div>
            </div>
        </div>

        <!-- Controls: Switch to Bar (Admin only), Sound toggle, Dispatched history drawer, Counter -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('bar.index') }}" class="touch-target px-3 py-2 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 border border-cyan-500/40 text-xs font-bold transition inline-flex items-center">
                    🍹 Ver Pantalla Bar
                </a>
            @endif

            <!-- Active Counter Pill -->
            <div class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl bg-slate-800 border border-slate-700 flex items-center gap-2">
                <span class="text-[11px] sm:text-xs text-slate-400 font-semibold uppercase tracking-wider">Por Cocinar:</span>
                <span class="text-base sm:text-lg font-black text-white tabular-nums" x-text="orders.length"></span>
            </div>

            <!-- Sound Bell Chime Toggle -->
            <button @click="soundEnabled = !soundEnabled; if(soundEnabled && window.playKitchenBell) window.playKitchenBell();"
                    type="button"
                    class="touch-target px-3 py-1.5 sm:py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 border cursor-pointer"
                    :class="soundEnabled ? 'bg-amber-500/20 text-amber-300 border-amber-500/40 hover:bg-amber-500/30' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'">
                <span x-text="soundEnabled ? '🔔 Timbre Activo' : '🔕 Silenciado'"></span>
            </button>

            <!-- Test sound button -->
            <button @click="if(window.playKitchenBell) window.playKitchenBell()"
                    type="button"
                    title="Probar sonido campana de cocina"
                    class="touch-target px-3 py-1.5 sm:py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-bold cursor-pointer">
                Ding! 🛎️
            </button>

            <!-- Toggle Dispatched Orders History -->
            <button @click="showDispatchedDrawer = !showDispatchedDrawer"
                    type="button"
                    class="touch-target px-3 py-1.5 sm:py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                <span>📋 Despachados</span>
                <span class="px-1.5 py-0.2 bg-slate-700 rounded-md text-[11px] tabular-nums" x-text="dispatchedOrders.length"></span>
            </button>
        </div>
    </div>

    <!-- Traffic Light Legend Banner (Explicit user requirement) -->
    <div class="bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="font-extrabold text-slate-800 flex items-center gap-2">
            <span>🚦</span> Código de Colores Semáforo por Tiempo:
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <!-- 1 to yellowThreshold min -->
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border-2 border-slate-300 text-slate-800 shadow-xs font-bold">
                <span class="w-3.5 h-3.5 rounded-full bg-white border-2 border-slate-400"></span>
                <span x-text="'1 a ' + yellowThreshold + ' min: Blanco (Normal)'"></span>
            </div>
            <!-- yellowThreshold to redThreshold min -->
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-100 border-2 border-amber-400 text-amber-950 shadow-xs font-bold">
                <span class="w-3.5 h-3.5 rounded-full bg-amber-400"></span>
                <span x-text="yellowThreshold + ' a ' + redThreshold + ' min: Amarillo (Alerta)'"></span>
            </div>
            <!-- > redThreshold min -->
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-100 border-2 border-rose-500 text-rose-950 shadow-xs font-black animate-pulse">
                <span class="w-3.5 h-3.5 rounded-full bg-rose-500"></span>
                <span x-text="'> ' + redThreshold + ' min: Rojo (¡Urgente!)'"></span>
            </div>
        </div>
    </div>

    <!-- Real-Time Cancelled Orders & Deleted Dishes Alert Panel (Auto-disappears after 30 minutes) -->
    <div x-show="cancellations.length > 0" x-cloak class="bg-rose-50 border-2 border-rose-300 rounded-2xl p-4 shadow-sm space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-black uppercase tracking-wider text-rose-800 flex items-center gap-2">
                <span>🚨</span> Avisos en Tiempo Real: Comandas Anuladas / Platillos Eliminados
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                ⏱️ Se ocultan automáticamente a los 30 minutos
            </span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <template x-for="cancel in cancellations.slice(0, 4)" :key="cancel.id">
                <div class="bg-white p-3 rounded-xl border border-rose-200 text-xs shadow-xs">
                    <div class="flex items-center justify-between font-bold text-slate-900">
                        <span x-text="cancel.table_name + ' (' + cancel.order_number + ')'"></span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-black uppercase"
                              :class="cancel.type === 'order' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900'"
                              x-text="cancel.type === 'order' ? 'Comanda Anulada' : 'Plato Eliminado'"></span>
                    </div>
                    <div class="font-extrabold text-rose-700 mt-1" x-text="cancel.description"></div>
                    <div class="mt-1 p-1.5 rounded-lg bg-rose-50 text-rose-900 text-[11px] italic">
                        <strong>Justificación:</strong> "<span x-text="cancel.reason"></span>"
                    </div>
                    <div class="mt-1 text-[10px] text-slate-400 flex items-center justify-between">
                        <span x-text="'Mozo: ' + cancel.waiter_name"></span>
                        <span x-text="cancel.time"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Empty Kitchen State -->
    <div x-show="orders.length === 0" class="bg-white rounded-3xl p-8 sm:p-16 text-center border-2 border-dashed border-slate-200 shadow-sm">
        <div class="inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-emerald-50 text-emerald-600 text-3xl sm:text-4xl mb-3">
            🎉
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900">¡Cocina al día! No hay pedidos pendientes</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto">
            Los platos de las comandas que tomen los mozos aparecerán aquí automáticamente en tiempo real con su semáforo de tiempo.
        </p>
    </div>

    <!-- Active Orders Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6" x-show="orders.length > 0">
        <template x-for="order in orders" :key="order.id">
            <!-- Order Card with dynamic Traffic Light styling -->
            <div class="rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-md transition-all flex flex-col justify-between"
                 :class="{
                     'bg-white border-4 border-slate-200 text-slate-800 shadow-slate-200': order.timer_status === 'white',
                     'bg-amber-100 border-4 border-amber-400 text-amber-950 shadow-amber-300/40 ring-4 ring-amber-200/50': order.timer_status === 'yellow',
                     'bg-rose-100 border-4 border-rose-500 text-rose-950 shadow-rose-300/50 ring-4 ring-rose-200/60 animate-pulse-slow': order.timer_status === 'red'
                 }">

                <div>
                    <!-- Card Top Header -->
                    <div class="flex items-start justify-between gap-3 border-b pb-4"
                         :class="{
                             'border-slate-200': order.timer_status === 'white',
                             'border-amber-300': order.timer_status === 'yellow',
                             'border-rose-300': order.timer_status === 'red'
                         }">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-2xl font-black" x-text="order.table_name"></span>
                                <span class="px-2 py-0.5 rounded-lg text-xs font-mono font-bold bg-slate-900 text-white" x-text="order.order_number"></span>
                            </div>
                            <div class="text-xs font-medium mt-1 flex items-center gap-1.5 opacity-80">
                                <span>Mozo: <strong x-text="order.waiter_name"></strong></span>
                                <span>&bull;</span>
                                <span x-text="'Hora: ' + order.created_time"></span>
                            </div>
                        </div>

                        <!-- Live Digital Chronometer & Traffic Light Badge -->
                        <div class="text-right">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-mono text-base font-black shadow-xs"
                                 :class="{
                                     'bg-slate-100 text-slate-800 border border-slate-300': order.timer_status === 'white',
                                     'bg-amber-400 text-slate-950 font-black border border-amber-500': order.timer_status === 'yellow',
                                     'bg-rose-600 text-white font-black border border-rose-700 animate-pulse': order.timer_status === 'red'
                                 }">
                                <span x-text="order.timer_status === 'white' ? '⚪' : (order.timer_status === 'yellow' ? '🟡' : '🔴')"></span>
                                <span x-text="formatTime(order.elapsed_seconds)"></span>
                            </div>
                            <div class="text-[10px] uppercase font-bold tracking-wider mt-1"
                                 :class="{
                                     'text-slate-500': order.timer_status === 'white',
                                     'text-amber-900 font-extrabold': order.timer_status === 'yellow',
                                     'text-rose-700 font-black': order.timer_status === 'red'
                                 }"
                                 x-text="order.timer_status === 'white' ? '1-' + yellowThreshold + ' min (Normal)' : (order.timer_status === 'yellow' ? yellowThreshold + '-' + redThreshold + ' min (Alerta)' : '>' + redThreshold + ' min (¡Urgente!)')">
                            </div>
                        </div>
                    </div>

                    <!-- General Table Notes Alert if exists -->
                    <template x-if="order.notes">
                        <div class="mt-3 p-3 rounded-xl text-xs font-semibold flex items-start gap-2"
                             :class="{
                                 'bg-slate-100 text-slate-800 border border-slate-200': order.timer_status === 'white',
                                 'bg-amber-200/70 text-amber-950 border border-amber-300': order.timer_status === 'yellow',
                                 'bg-rose-200/80 text-rose-950 border border-rose-300': order.timer_status === 'red'
                             }">
                            <span class="text-base">📝</span>
                            <div>
                                <span class="font-bold">Observación Mesa:</span>
                                <span x-text="order.notes"></span>
                            </div>
                        </div>
                    </template>

                    <!-- Order Dishes List -->
                    <div class="py-4 space-y-3">
                        <template x-for="item in order.items" :key="item.id">
                            <div class="p-3 rounded-2xl bg-white/80 border border-slate-200/80 shadow-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-7 h-7 rounded-lg bg-slate-900 text-amber-400 font-black text-sm flex items-center justify-center shrink-0" x-text="item.quantity + 'x'"></span>
                                        <div>
                                            <h4 class="font-black text-base text-slate-900 leading-snug" x-text="item.dish_name"></h4>
                                            <!-- Specific Kitchen Instructions -->
                                            <template x-if="item.notes">
                                                <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-rose-100 text-rose-800 text-xs font-bold border border-rose-200">
                                                    <span>⚠️</span>
                                                    <span x-text="item.notes"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Card Action: Cook Dispatches Order Button -->
                <div class="pt-4 border-t"
                     :class="{
                         'border-slate-200': order.timer_status === 'white',
                         'border-amber-300': order.timer_status === 'yellow',
                         'border-rose-300': order.timer_status === 'red'
                     }">
                    <button @click="dispatchOrder(order.id)"
                            type="button"
                            data-no-spinner="true"
                            :disabled="processingOrderId === order.id"
                            class="w-full py-4 px-4 rounded-2xl font-black text-sm uppercase tracking-wider text-white shadow-lg active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer bg-emerald-600 hover:bg-emerald-700 hover:shadow-emerald-600/30 disabled:opacity-75">
                        <template x-if="processingOrderId === order.id">
                            <svg class="w-5 h-5 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </template>
                        <template x-if="processingOrderId !== order.id">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                        </template>
                        <span x-text="processingOrderId === order.id ? 'Despachando...' : 'Dar por Despachado'"></span>
                    </button>
                </div>

            </div>
        </template>
    </div>

    <!-- Dispatched Orders Drawer / Modal -->
    <div x-show="showDispatchedDrawer" x-cloak class="fixed inset-0 z-50 flex items-center justify-end p-0 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showDispatchedDrawer = false" class="bg-white h-[100dvh] w-full max-w-md p-5 sm:p-6 shadow-2xl flex flex-col justify-between overflow-y-auto">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">✅</span>
                        <h2 class="text-lg font-black text-slate-900">Comandas Despachadas Hoy</h2>
                    </div>
                    <button @click="showDispatchedDrawer = false" class="text-slate-400 hover:text-slate-700 text-2xl font-bold">&times;</button>
                </div>

                <div class="py-4 space-y-4">
                    <template x-for="item in dispatchedOrders" :key="item.id">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 font-bold text-slate-800">
                                    <span class="text-base" x-text="item.table_name"></span>
                                    <span class="font-mono text-slate-500" x-text="item.order_number"></span>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-extrabold text-[11px]">
                                    Despachado
                                </span>
                            </div>

                            <div class="text-slate-600 space-y-0.5">
                                <template x-for="dish in item.items" :key="dish.id">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-slate-800" x-text="dish.quantity + 'x'"></span>
                                        <span x-text="dish.dish_name"></span>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-slate-200/60 text-[11px] text-slate-400">
                                <span x-text="'Mozo: ' + (item.user ? item.user.name : 'Mozo')"></span>
                                <button @click="revertOrder(item.id)" type="button" class="text-amber-700 hover:underline font-bold">
                                    ↩️ Devolver a Cocina
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <button @click="showDispatchedDrawer = false" type="button" class="w-full py-2.5 rounded-xl bg-slate-900 text-white font-bold text-xs">
                    Cerrar Panel
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
