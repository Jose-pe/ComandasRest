@extends('layouts.app', ['title' => 'Módulo de Caja y Reporte Diario'])

@section('content')
<div x-data="{
    currentSignature: @js($liveSignature ?? null),
    knownPendingCount: {{ (int) ($dailyStats['global_pending_count'] ?? 0) }},
    isSyncing: false,
    soundEnabled: true,

    init() {
        const poll = () => {
            if (!document.hidden) this.checkLive();
        };
        setInterval(poll, 4000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.checkLive();
        });
    },

    isUserTyping() {
        const el = document.activeElement;
        return el && (el.tagName === 'INPUT' || el.tagName === 'SELECT' || el.tagName === 'TEXTAREA');
    },

    async checkLive() {
        if (this.isSyncing || this.isUserTyping()) return;
        this.isSyncing = true;
        try {
            const res = await fetch('{{ route('cashier.api.live') }}', { cache: 'no-store' });
            const data = await res.json();
            if (data.success) {
                if (this.soundEnabled && data.pending_count > this.knownPendingCount && typeof window.playKitchenBell === 'function') {
                    window.playKitchenBell();
                }
                this.knownPendingCount = data.pending_count;
                if (this.currentSignature && data.signature !== this.currentSignature) {
                    this.currentSignature = data.signature;
                    window.location.reload();
                }
            }
        } catch (e) {
            console.error('Error syncing cashier panel:', e);
        } finally {
            this.isSyncing = false;
        }
    }
}" class="space-y-5 sm:space-y-6">

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">💰</span>
                <h1 class="fluid-heading font-black text-slate-900">Módulo de Caja & Reporte Diario</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Cajero en turno: <strong class="text-slate-800">{{ auth()->user()->name }}</strong> &bull;
                Recepción de cobros de mozos, registro de ingreso de dinero a caja y reporte diario consolidado en <strong>Soles (S/.)</strong>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    data-no-spinner="1"
                    @click="soundEnabled = !soundEnabled"
                    class="touch-target px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                    :class="soundEnabled ? 'bg-slate-900 text-amber-300 border-slate-900' : 'bg-slate-100 text-slate-500 border-slate-200'">
                <span x-text="soundEnabled ? '🔔 Sonido Activo' : '🔕 Sonido Silenciado'"></span>
            </button>
            <a href="{{ route('cashier.tips', ['date' => $selectedDate]) }}"
               class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-black text-xs sm:text-sm shadow-md transition">
                <span>🎁 Ver Propinas (10% / Pozo)</span>
            </a>
            <a href="{{ route('cashier.report.export', ['date' => $selectedDate, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'waiter_id' => $waiterFilter, 'cashier_id' => $cashierFilter]) }}"
               class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm shadow-md transition">
                <span>📥 Exportar Reporte Diario Excel</span>
            </a>
        </div>
    </div>

    @if(session('print_collection_id'))
        <!-- Auto-open 80mm thermal ticket print after Cashier accepts payment -->
        <div class="p-4 rounded-2xl bg-slate-900 text-white border-2 border-amber-400 shadow-lg flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="text-2xl">🖨️</span>
                <div>
                    <div class="font-black text-sm text-amber-300">Ticket térmico de 80 mm listo para imprimir</div>
                    <p class="text-xs text-slate-300">Si el navegador bloqueó la ventana emergente automática, haz clic en Imprimir Ticket 80mm.</p>
                </div>
            </div>
            <a href="{{ route('cashier.collections.print', ['collection' => session('print_collection_id'), 'autoprint' => 1]) }}"
               target="_blank"
               class="touch-target inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-sm transition">
                <span>🖨️ Imprimir Ticket 80mm</span>
            </a>
        </div>
        <script>
            window.addEventListener('load', function () {
                window.open(@json(route('cashier.collections.print', ['collection' => session('print_collection_id'), 'autoprint' => 1])), '_blank', 'width=420,height=720');
            });
        </script>
    @endif

    <!-- Real-time POS Card Limit Alert Banner (≥ S/. 6,900.00 / ≥ S/. 7,000.00) -->
    @if(isset($posAlerts) && $posAlerts->isNotEmpty())
        <div class="space-y-2.5">
            @foreach($posAlerts as $posAlert)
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
                                    <span class="text-xs font-bold text-slate-700">&bull; Mesero: {{ $posAlert['assigned_waiter_name'] }}</span>
                                @endif
                            </div>
                            <p class="text-xs font-bold mt-1">
                                Acumulado en tarjeta hoy: <span class="font-mono">S/. {{ number_format($posAlert['total_charged'], 2) }}</span> / S/. {{ number_format($posAlert['limit_amount'], 2) }}
                                (Disponible: <span class="font-mono">S/. {{ number_format($posAlert['remaining_amount'], 2) }}</span>).
                                <strong>Notificar al mesero para no realizar más cobros con tarjeta en este POS.</strong>
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- 4 Daily KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border-2 {{ $dailyStats['global_pending_count'] > 0 ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200' }} shadow-sm">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-700">Pendiente de Recibir</span>
                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-sm">⏳</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black font-mono tabular-nums text-amber-700">
                S/. {{ number_format($dailyStats['global_pending_amount'], 2) }}
            </div>
            <div class="text-[11px] font-bold text-slate-500 mt-0.5">
                {{ $dailyStats['global_pending_count'] }} cobro(s) en poder de mozos
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border-2 border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Ingresado a Caja</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-sm">✅</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black font-mono tabular-nums text-emerald-700">
                S/. {{ number_format($dailyStats['day_received_amount'], 2) }}
            </div>
            <div class="text-[11px] font-bold text-slate-500 mt-0.5">
                {{ $dailyStats['day_received_count'] }} cobro(s) aceptados ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Cobrado por Mozos</span>
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-sm">💵</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black font-mono tabular-nums text-slate-900">
                S/. {{ number_format($dailyStats['day_collected_amount'], 2) }}
            </div>
            <div class="text-[11px] font-bold text-slate-500 mt-0.5">
                {{ $dailyStats['day_collected_count'] }} atención(es) del día
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Comandas Consolidadas</span>
                <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-sm">🧾</span>
            </div>
            <div class="mt-2 text-xl sm:text-2xl font-black font-mono tabular-nums text-slate-900">
                {{ $dailyStats['day_orders_count'] }}
            </div>
            <div class="text-[11px] font-bold text-slate-500 mt-0.5">
                Comandas vinculadas en el día
            </div>
        </div>
    </div>

    <!-- SECTION 1: PENDING WAITER COLLECTIONS AWAITING CASHIER ACCEPTANCE -->
    <section aria-labelledby="pending-cash-heading" class="bg-white rounded-2xl shadow-sm border-2 {{ $pendingCollections->isNotEmpty() ? 'border-amber-400' : 'border-slate-200' }} overflow-hidden">
        <div class="px-4 sm:px-6 py-4 {{ $pendingCollections->isNotEmpty() ? 'bg-amber-50 border-b border-amber-200' : 'bg-slate-50 border-b border-slate-200' }} flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="pending-cash-heading" class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                    <span aria-hidden="true">⏳</span> Cobros de Mozos Pendientes de Ingreso a Caja
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Cuando el mozo entrega el dinero cobrado de la mesa, presiona <strong>"Aceptar Cobro e Ingresar a Caja"</strong> para registrar el ingreso y vincular cajero, mozo y comandas.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-black tabular-nums {{ $pendingCollections->isNotEmpty() ? 'bg-amber-500 text-slate-950' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $pendingCollections->count() }} pendiente(s)
            </span>
        </div>

        <div class="p-4 sm:p-6">
            @if($pendingCollections->isNotEmpty())
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($pendingCollections as $col)
                        <article class="contained-card rounded-2xl border-2 border-amber-300 bg-amber-50/30 overflow-hidden shadow-xs flex flex-col justify-between">
                            <div>
                                <!-- Top Banner -->
                                <div class="px-4 py-3 bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-amber-400 text-slate-950 font-mono font-black text-xs">
                                            {{ $col->collection_code }}
                                        </span>
                                        <span class="font-black text-sm sm:text-base">{{ $col->table_name }}</span>
                                        <span class="text-xs font-mono text-slate-300">
                                            🕒 {{ $col->collected_at->format('d/m/Y H:i') }}
                                        </span>
                                    </div>
                                    <span class="font-mono font-black text-lg sm:text-xl text-amber-400 tabular-nums">
                                        S/. {{ number_format($col->amount, 2) }}
                                    </span>
                                </div>

                                <!-- Waiter + Consolidated Orders Info -->
                                <div class="p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-900 font-extrabold border border-emerald-200">
                                                🍽️ Mozo: {{ $col->waiter?->name ?? $col->waiter_name }}
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="text-[11px] font-bold text-slate-500">Comandas ({{ $col->orders_count }}):</span>
                                            @foreach(explode(', ', $col->order_numbers) as $ordNum)
                                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-300 font-mono font-black text-[11px] text-slate-800">
                                                    {{ $ordNum }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Consolidated Dishes Preview -->
                                    @if(!empty($col->consolidated_items))
                                        <div class="bg-white rounded-xl border border-slate-200 p-3 space-y-1.5">
                                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">
                                                Detalle Consolidado de la Atención
                                            </div>
                                            <div class="divide-y divide-slate-100 max-h-40 overflow-y-auto pr-1">
                                                @foreach($col->consolidated_items as $it)
                                                    <div class="py-1.5 flex items-center justify-between gap-2 text-xs">
                                                        <div class="flex items-center gap-1.5 min-w-0">
                                                            <span class="px-1.5 py-0.2 rounded bg-amber-100 text-amber-900 font-black font-mono text-[10px] shrink-0">{{ $it['quantity'] ?? 1 }}x</span>
                                                            <span class="font-bold text-slate-800 truncate">{{ $it['dish_name'] ?? 'Plato' }}</span>
                                                        </div>
                                                        <span class="font-mono font-bold text-slate-700 tabular-nums shrink-0">
                                                            S/. {{ number_format((float) ($it['subtotal'] ?? 0), 2) }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Accept into Caja Action Form (with Tip / Propina input in Caja) -->
                            <form method="POST"
                                  action="{{ route('cashier.collections.accept', $col) }}"
                                  x-data="{ tipAmount: '{{ number_format((float) $col->tip_amount, 2, '.', '') }}', baseAmount: {{ (float) $col->amount }} }"
                                  class="p-4 pt-3 bg-white border-t border-amber-200 space-y-3">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Método de Pago</label>
                                        <select name="payment_method" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-slate-50 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                            <option value="efectivo" {{ $col->payment_method === 'efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
                                            <option value="yape_plin" {{ $col->payment_method === 'yape_plin' ? 'selected' : '' }}>📱 Yape / Plin</option>
                                            <option value="tarjeta" {{ $col->payment_method === 'tarjeta' ? 'selected' : '' }}>💳 Tarjeta (POS)</option>
                                            <option value="mixto" {{ $col->payment_method === 'mixto' ? 'selected' : '' }}>🔀 Mixto</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold uppercase text-emerald-700 mb-1">🎁 Propina / Tip en Caja (S/.)</label>
                                        <input type="number" name="tip_amount" x-model="tipAmount" step="0.50" min="0" placeholder="0.00" class="touch-target w-full px-3 py-2 rounded-xl border-2 border-emerald-400 text-xs font-mono font-bold bg-emerald-50/50 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                        <div class="grid grid-cols-4 gap-1 mt-1 text-[10px] font-black">
                                            <button type="button" data-no-spinner="1" @click="tipAmount = '0.00'" class="py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">0</button>
                                            <button type="button" data-no-spinner="1" @click="tipAmount = '5.00'" class="py-1 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 cursor-pointer">S/5</button>
                                            <button type="button" data-no-spinner="1" @click="tipAmount = '10.00'" class="py-1 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 cursor-pointer">S/10</button>
                                            <button type="button" data-no-spinner="1" @click="tipAmount = (baseAmount * 0.10).toFixed(2)" class="py-1 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 cursor-pointer">10%</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[10px] font-extrabold uppercase text-cyan-700 mb-1">POS (Si es Tarjeta)</label>
                                        <select name="pos_terminal_id" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-slate-50 focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                                            <option value="">-- Ninguno --</option>
                                            @foreach($posTerminals ?? [] as $pos)
                                                <option value="{{ $pos['id'] }}" {{ (int) $col->pos_terminal_id === (int) $pos['id'] ? 'selected' : '' }}>
                                                    {{ $pos['name'] }} (S/. {{ number_format($pos['total_charged'], 0) }} / {{ number_format($pos['limit_amount'], 0) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Nota de Caja (Opcional)</label>
                                        <input type="text" name="cashier_notes" maxlength="500" placeholder="Ej. Billete exacto, ref. Yape..." class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-slate-50 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    </div>
                                </div>

                                <button type="submit" class="touch-target w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2 cursor-pointer">
                                    <span>✅ Aceptar Cobro e Ingresar a Caja (S/. {{ number_format($col->amount, 2) }})</span>
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center bg-emerald-50/40 rounded-2xl border border-emerald-200/70">
                    <span class="text-4xl">✅</span>
                    <h3 class="font-black text-slate-800 text-base mt-2">¡Caja al día! No hay cobros pendientes de recepción</h3>
                    <p class="text-xs text-slate-500 mt-1">Cada vez que un mozo cobre una mesa, aparecerá aquí automáticamente en tiempo real para que el cajero acepte el ingreso.</p>
                </div>
            @endif
        </div>
    </section>

    <!-- SECTION 2: 4 POS TERMINALS MONITOR (LIMIT S/. 7,000.00) & DAILY TIPS DISTRIBUTION (30% / 70%) -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <!-- 4 POS Terminals Control -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-black flex items-center gap-2">
                        <span>💳</span> Control de 4 POS para Tarjetas ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})
                    </h2>
                    <p class="text-[11px] text-slate-300">Límite máximo: S/. 7,000.00 por POS &bull; Alerta automática desde S/. 6,900.00</p>
                </div>
            </div>
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($posTerminals ?? [] as $pos)
                    <div class="p-3.5 rounded-2xl border-2 space-y-2.5 {{ $pos['is_blocked'] ? 'bg-rose-50 border-rose-400' : ($pos['is_warning'] ? 'bg-amber-50 border-amber-400' : 'bg-slate-50 border-slate-200') }}">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-black text-sm text-slate-900">{{ $pos['name'] }}</span>
                                <span class="text-[10px] font-mono text-slate-500 ml-1">{{ $pos['code'] }}</span>
                            </div>
                            @if($pos['is_blocked'])
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-600 text-white">🚫 LÍMITE</span>
                            @elseif($pos['is_warning'])
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-500 text-slate-950">⚠️ CERCA</span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-100 text-emerald-800">✓ OK</span>
                            @endif
                        </div>

                        <div class="flex items-baseline justify-between font-mono tabular-nums text-xs">
                            <span class="font-black text-sm {{ $pos['is_blocked'] ? 'text-rose-700' : ($pos['is_warning'] ? 'text-amber-800' : 'text-slate-900') }}">
                                S/. {{ number_format($pos['total_charged'], 2) }}
                            </span>
                            <span class="text-slate-500">/ S/. {{ number_format($pos['limit_amount'], 2) }}</span>
                        </div>

                        <div class="w-full h-2.5 rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $pos['is_blocked'] ? 'bg-rose-600' : ($pos['is_warning'] ? 'bg-amber-500' : 'bg-cyan-600') }}"
                                 style="width: {{ $pos['percent'] }}%"></div>
                        </div>

                        <div class="text-[10px] font-bold text-slate-600 flex items-center justify-between">
                            <span>Disp.: S/. {{ number_format($pos['remaining_amount'], 2) }}</span>
                            <span>{{ $pos['tx_count'] }} cobro(s) tarjeta</span>
                        </div>

                        <!-- Assign POS to Waiter -->
                        <form method="POST" action="{{ route('cashier.pos.assign', $pos['id']) }}" class="pt-1 border-t border-slate-200/80">
                            @csrf
                            <label class="block text-[9px] font-extrabold uppercase text-slate-400 mb-1">Mesero asignado</label>
                            <select name="assigned_waiter_id" onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] font-bold bg-white">
                                <option value="">-- Sin asignar --</option>
                                @foreach($waiters as $w)
                                    <option value="{{ $w->id }}" {{ (int) $pos['assigned_waiter_id'] === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Daily Tips Distribution (10% Restaurant + S/. 30.00 Waiter Common Pool for Non-Waiters) -->
        <section class="bg-white rounded-2xl shadow-sm border border-emerald-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-emerald-700 text-white flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-black flex items-center gap-2">
                        <span>🎁</span> Propinas / Tips ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})
                    </h2>
                    <p class="text-[11px] text-emerald-100">10% Restaurante &bull; Cada mozo deja S/. 30.00 en pozo común para personal no mozo</p>
                </div>
                <a href="{{ route('cashier.tips', ['date' => $selectedDate]) }}" class="px-2.5 py-1 rounded-lg bg-white text-emerald-800 font-black text-[11px] hover:bg-emerald-50 transition">
                    Ver Detalle &rarr;
                </a>
            </div>
            <div class="p-4 space-y-3">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="block text-[10px] font-extrabold uppercase text-slate-500">Total Propinas</span>
                        <span class="block font-mono font-black text-base text-slate-900 tabular-nums mt-0.5">S/. {{ number_format($tipsSummary['total_tips'] ?? 0, 2) }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-purple-50 border border-purple-200">
                        <span class="block text-[10px] font-extrabold uppercase text-purple-700">10% Restaurante</span>
                        <span class="block font-mono font-black text-base text-purple-800 tabular-nums mt-0.5">S/. {{ number_format($tipsSummary['restaurant_share'] ?? 0, 2) }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-300">
                        <span class="block text-[10px] font-extrabold uppercase text-amber-800">Pozo Común (S/. 30)</span>
                        <span class="block font-mono font-black text-base text-amber-900 tabular-nums mt-0.5">S/. {{ number_format($tipsSummary['common_pool_total'] ?? 0, 2) }}</span>
                        <span class="block text-[9px] font-bold text-amber-700">{{ $tipsSummary['contributing_waiters_count'] ?? 0 }} mozo(s)</span>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                        <span class="block text-[10px] font-extrabold uppercase text-emerald-700">Por No-Mozo</span>
                        <span class="block font-mono font-black text-base text-emerald-800 tabular-nums mt-0.5">S/. {{ number_format($tipsSummary['per_non_waiter'] ?? 0, 2) }}</span>
                        <span class="block text-[9px] font-bold text-emerald-700">{{ $tipsSummary['non_waiter_count'] ?? 0 }} pers.</span>
                    </div>
                </div>

                <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 rounded-xl border border-slate-200 bg-slate-50/50">
                    @forelse($nonWaiterStaff ?? [] as $sm)
                        <div class="px-3 py-2 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-bold text-slate-900 truncate">{{ $sm->name }}</span>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-white border border-slate-200 text-slate-600">{{ $sm->role_label }}</span>
                            </div>
                            <span class="font-mono font-black text-emerald-700 tabular-nums shrink-0">
                                S/. {{ number_format($tipsSummary['per_non_waiter'] ?? 0, 2) }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">No hay cocineros, bartenders ni cajeros registrados.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    <!-- SECTION 3: DAILY RECONCILIATION SUMMARY BY WAITER & BY CASHIER -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Summary by Waiter -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <span>🍽️</span> Resumen Diario por Mozo ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})
                </h2>
                <span class="text-[11px] font-bold text-slate-500">{{ $byWaiter->count() }} mozo(s)</span>
            </div>
            <div class="p-4 space-y-2.5">
                @forelse($byWaiter as $wRow)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-black text-slate-900">{{ $wRow['waiter_name'] }}</div>
                            <div class="text-[11px] text-slate-500">
                                {{ $wRow['collections_count'] }} cobro(s) &bull; {{ $wRow['orders_count'] }} comanda(s)
                            </div>
                        </div>
                        <div class="text-right font-mono tabular-nums space-y-0.5">
                            <div class="font-black text-slate-900 text-sm">Total: S/. {{ number_format($wRow['total_collected'], 2) }}</div>
                            <div class="text-[11px] flex items-center justify-end gap-2">
                                <span class="text-emerald-700 font-bold">Caja: S/. {{ number_format($wRow['total_received'], 2) }}</span>
                                @if($wRow['total_pending'] > 0)
                                    <span class="text-amber-700 font-black">Pend: S/. {{ number_format($wRow['total_pending'], 2) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Sin cobros registrados de mozos en esta fecha.</p>
                @endforelse
            </div>
        </section>

        <!-- Summary by Cashier & Payment Method -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <span>💰</span> Ingresos Registrados por Cajero ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})
                </h2>
                <span class="text-[11px] font-bold text-slate-500">{{ $byCashier->count() }} cajero(s)</span>
            </div>
            <div class="p-4 space-y-3">
                <!-- Payment Method Pills -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach($byPaymentMethod as $pm)
                        <div class="p-2.5 rounded-xl bg-teal-50/70 border border-teal-200/80 text-center">
                            <span class="block text-[10px] font-extrabold uppercase text-teal-800">{{ $pm['label'] }}</span>
                            <span class="block font-mono font-black text-xs sm:text-sm text-slate-900 tabular-nums mt-0.5">S/. {{ number_format($pm['amount'], 2) }}</span>
                        </div>
                    @endforeach
                </div>

                @forelse($byCashier as $cRow)
                    <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-black text-slate-900">{{ $cRow['cashier_name'] }}</div>
                            <div class="text-[11px] text-slate-600">
                                {{ $cRow['collections_count'] }} ingreso(s) aceptado(s) &bull; {{ $cRow['orders_count'] }} comanda(s)
                            </div>
                        </div>
                        <div class="text-right font-mono tabular-nums">
                            <div class="font-black text-emerald-700 text-base">S/. {{ number_format($cRow['total_received'], 2) }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">Aún no hay ingresos aceptados por cajeros en esta fecha.</p>
                @endforelse
            </div>
        </section>
    </div>

    <!-- SECTION 3: DAILY CONSOLIDATED REPORT TABLE (WAITER COLLECTIONS + CASHIER ENTRIES + CONSOLIDATED ORDERS) -->
    <section aria-labelledby="daily-report-heading" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 id="daily-report-heading" class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                        <span>📊</span> Reporte Diario de Comandas Cobradas e Ingresos a Caja
                    </h2>
                    <p class="text-xs text-slate-500">
                        Registro relacional completo: código de cobro, mesa, mozo que cobró, comandas consolidadas, monto y cajero que registró el ingreso.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 self-start sm:self-center">
                    {{ $dailyCollections->count() }} registro(s)
                </span>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="{{ route('cashier.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-1">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Fecha del Reporte</label>
                    <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Mozo</label>
                    <select name="waiter_id" onchange="this.form.submit()" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-slate-50">
                        <option value="">Todos los mozos</option>
                        @foreach($waiters as $w)
                            <option value="{{ $w->id }}" {{ (int) $waiterFilter === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cajero</label>
                    <select name="cashier_id" onchange="this.form.submit()" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-slate-50">
                        <option value="">Todos los cajeros</option>
                        @foreach($cashiers as $c)
                            <option value="{{ $c->id }}" {{ (int) $cashierFilter === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Estado en Caja</label>
                    <select name="status" onchange="this.form.submit()" class="touch-target w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-slate-50">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Todos los estados</option>
                        <option value="received" {{ $statusFilter === 'received' ? 'selected' : '' }}>✅ Ingresado a Caja</option>
                        <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>⏳ Pendiente</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="touch-target flex-1 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition cursor-pointer">
                        Filtrar
                    </button>
                    <a href="{{ route('cashier.index') }}" class="touch-target px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition inline-flex items-center justify-center">
                        Hoy
                    </a>
                </div>
            </form>
        </div>

        <div class="responsive-table-wrapper" role="region" aria-label="Reporte diario de cobros e ingresos a caja" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Cobro / Hora</th>
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Mozo que Cobró</th>
                        <th class="py-3 px-4">Comandas Consolidadas</th>
                        <th class="py-3 px-4 text-right">Monto (S/.)</th>
                        <th class="py-3 px-4">Estado Caja</th>
                        <th class="py-3 px-4">Cajero / Ingreso</th>
                        <th class="py-3 px-4 text-right">Ticket 80mm</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($dailyCollections as $col)
                        <tr class="hover:bg-slate-50/80 transition {{ $col->isPending() ? 'row-highlight-pending bg-amber-50/40' : '' }}">
                            <td data-label="Cobro / Hora" class="py-3 px-4 whitespace-nowrap">
                                <div class="font-mono font-black text-slate-900">{{ $col->collection_code }}</div>
                                <div class="text-[11px] text-slate-500 font-mono tabular-nums">
                                    {{ $col->collected_at->format('d/m/Y H:i:s') }}
                                </div>
                            </td>
                            <td data-label="Mesa" class="py-3 px-4 font-black text-slate-900 whitespace-nowrap">
                                {{ $col->table_name }}
                            </td>
                            <td data-label="Mozo que Cobró" class="py-3 px-4 font-bold text-slate-800 whitespace-nowrap">
                                🍽️ {{ $col->waiter?->name ?? $col->waiter_name }}
                            </td>
                            <td data-label="Comandas" class="py-3 px-4">
                                <div class="flex flex-wrap gap-1 mb-1">
                                    @foreach(explode(', ', $col->order_numbers) as $ordNum)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono font-bold text-[10px] text-slate-800">
                                            {{ $ordNum }}
                                        </span>
                                    @endforeach
                                </div>
                                @if(!empty($col->consolidated_items))
                                    <div class="text-[11px] text-slate-500">
                                        {{ collect($col->consolidated_items)->map(fn ($it) => ($it['quantity'] ?? 1) . 'x ' . ($it['dish_name'] ?? ''))->implode(', ') }}
                                    </div>
                                @endif
                            </td>
                            <td data-label="Monto (S/.)" class="py-3 px-4 text-right font-mono font-black text-sm text-emerald-700 tabular-nums whitespace-nowrap">
                                S/. {{ number_format($col->amount, 2) }}
                            </td>
                            <td data-label="Estado Caja" class="py-3 px-4 whitespace-nowrap">
                                @if($col->isReceived())
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        ✅ Ingresado a Caja
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-amber-100 text-amber-900 border border-amber-300">
                                        ⏳ Pendiente
                                    </span>
                                @endif
                            </td>
                            <td data-label="Cajero / Ingreso" class="py-3 px-4">
                                @if($col->isReceived())
                                    <div class="font-bold text-slate-900">💰 {{ $col->cashier?->name ?? $col->cashier_name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono tabular-nums">
                                        {{ $col->payment_method_label }} &bull; {{ $col->received_at?->format('H:i:s') }}
                                    </div>
                                    @if($col->cashier_notes)
                                        <div class="text-[11px] text-slate-500 italic">"{{ $col->cashier_notes }}"</div>
                                    @endif
                                @else
                                    <span class="text-[11px] text-amber-700 font-semibold">Esperando aceptación</span>
                                @endif
                            </td>
                            <td data-label="Ticket 80mm" class="py-3 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('cashier.collections.print', $col) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] transition">
                                    🖨️ 80mm
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state-cell py-10 text-center text-slate-400">
                                No hay cobros registrados para la fecha y filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
