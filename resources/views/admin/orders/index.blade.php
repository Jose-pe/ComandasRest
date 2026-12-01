@extends('layouts.app', ['title' => 'Auditoría de Comandas en Tiempo Real'])

@section('content')
<div x-data="{
    currentSignature: null,
    init() {
        this.checkLive(true);
        setInterval(() => this.checkLive(false), 3000);
    },
    async checkLive(isFirst) {
        try {
            const res = await fetch('{{ route('admin.api.live') }}');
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
            console.error('Error syncing admin orders:', e);
        }
    }
}" class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🧾</span>
                <h1 class="fluid-heading font-black text-slate-900">Historial Global de Comandas & Reportes</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Monitoreo integral en vivo de pedidos de Cocina y Bar, mozos responsables, tiempos de preparación y exportación a Excel</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- EXCEL EXPORT BUTTON -->
            <a href="{{ route('admin.orders.export', request()->all()) }}" class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/20 transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Descargar Excel (.csv)</span>
            </a>
            <a href="{{ route('kitchen.index') }}" class="touch-target inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm transition">
                👨‍🍳 Cocina KDS
            </a>
            <a href="{{ route('bar.index') }}" class="touch-target inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-sm transition">
                🍹 Bar KDS
            </a>
        </div>
    </div>

    <!-- Filters Bar (Status, Waiter, Date From, Date To) -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:flex lg:flex-wrap lg:items-end gap-3 w-full lg:w-auto">
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Estado (3 Estados)</label>
                    <select name="status" onchange="this.form.submit()" class="touch-target w-full lg:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Estados</option>
                        <option value="cooking" {{ request('status') === 'cooking' ? 'selected' : '' }}>1. En curso / En Cocina</option>
                        <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>2. Listas para servir</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>3. Cobradas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Mozo</label>
                    <select name="waiter_id" onchange="this.form.submit()" class="touch-target w-full lg:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Mozos</option>
                        @foreach($waiters as $waiter)
                            <option value="{{ $waiter->id }}" {{ request('waiter_id') == $waiter->id ? 'selected' : '' }}>
                                {{ $waiter->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Desde</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" onchange="this.form.submit()" class="touch-target w-full lg:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Hasta</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" onchange="this.form.submit()" class="touch-target w-full lg:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                @if(request('status') || request('waiter_id') || request('date_from') || request('date_to'))
                    <div class="flex items-center sm:col-span-2 md:col-span-4 lg:col-span-1">
                        <a href="{{ route('admin.orders.index') }}" class="text-xs text-rose-600 font-semibold hover:underline py-2">
                            Limpiar filtros
                        </a>
                    </div>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium tabular-nums shrink-0">
                Total atenciones: <strong>{{ $orders->total() }}</strong>
            </div>
        </form>
    </div>

    <!-- Orders Table (Responsive Container Stacked Cards on Mobile / Full Table on Tablet & Desktop) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="responsive-table-wrapper" role="region" aria-label="Tabla de comandas y reportes" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Comanda</th>
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Mozo</th>
                        <th class="py-3 px-4">Platos y Bebidas Solicitados</th>
                        <th class="py-3 px-4">Fecha y Hora</th>
                        <th class="py-3 px-4">Semáforo</th>
                        <th class="py-3 px-4">Estado</th>
                        <th class="py-3 px-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($orders as $order)
                        @php
                            $timerBadge = match($order->timer_status) {
                                'white' => 'bg-slate-100 text-slate-700 border-slate-200',
                                'yellow' => 'bg-amber-100 text-amber-900 border-amber-300 font-bold',
                                'red' => 'bg-rose-100 text-rose-900 border-rose-300 font-black animate-pulse',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td data-label="Comanda" class="py-3.5 px-4 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                            <td data-label="Mesa" class="py-3.5 px-4 font-bold text-slate-800">{{ $order->table_name }}</td>
                            <td data-label="Mozo" class="py-3.5 px-4 text-slate-600">{{ $order->user->name ?? 'Mozo' }}</td>
                            <td data-label="Platos" class="py-3.5 px-4">
                                <div class="space-y-1 text-left sm:text-left">
                                    @foreach($order->items as $item)
                                        <div class="flex flex-wrap items-center justify-end sm:justify-start gap-1.5 text-slate-700">
                                            <span class="font-bold text-amber-600">{{ $item->quantity }}x</span>
                                            <span>{{ $item->dish_name }}</span>
                                            @if($item->destination === 'bar')
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800">🍹 Bar</span>
                                            @else
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-orange-100 text-orange-800">🍳 Cocina</span>
                                            @endif
                                            @if($item->notes)
                                                <span class="text-[10px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-500 font-mono italic">"{{ $item->notes }}"</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td data-label="Fecha y Hora" class="py-3.5 px-4 text-slate-500 font-mono tabular-nums">
                                <div>{{ $order->created_at->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $order->created_at->format('H:i') }} ({{ $order->elapsed_minutes }} min)</div>
                            </td>
                            <td data-label="Semáforo" class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-lg border text-[11px] {{ $timerBadge }}">
                                    @if($order->timer_status === 'white')
                                        ⚪ Normal
                                    @elseif($order->timer_status === 'yellow')
                                        🟡 Alerta
                                    @else
                                        🔴 ¡Urgente!
                                    @endif
                                </span>
                            </td>
                            <td data-label="Estado" class="py-3.5 px-4">
                                @if($order->status === 'cooking' || $order->status === 'pending')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">En curso / En Cocina</span>
                                @elseif($order->status === 'ready')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Lista para servir</span>
                                @elseif($order->status === 'paid')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">✅ Cobrada</span>
                                @endif
                            </td>
                            <td data-label="Total" class="py-3.5 px-4 text-right font-black text-slate-900 font-mono tabular-nums">S/. {{ number_format($order->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state-cell py-8 text-center text-slate-400">
                                No se encontraron comandas con los filtros aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $orders->links() }}
        </div>
    </div>
</div>
@endsection
