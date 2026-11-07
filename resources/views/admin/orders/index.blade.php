@extends('layouts.app', ['title' => 'Auditoría de Comandas'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">🧾</span>
                <h1 class="text-2xl font-black text-slate-900">Historial Global de Comandas</h1>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Monitoreo integral de pedidos, mozos responsables, tiempos de preparación y estado</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('kitchen.index') }}" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-sm transition">
                👨‍🍳 Ver en Pantalla Cocina KDS
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
            <div>
                <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                    <option value="">Todos los Estados</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>En Espera</option>
                    <option value="cooking" {{ request('status') === 'cooking' ? 'selected' : '' }}>En Preparación</option>
                    <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>Despachados</option>
                    <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Entregados</option>
                </select>
            </div>
            <div>
                <select name="waiter_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                    <option value="">Todos los Mozos</option>
                    @foreach($waiters as $waiter)
                        <option value="{{ $waiter->id }}" {{ request('waiter_id') == $waiter->id ? 'selected' : '' }}>
                            {{ $waiter->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if(request('status') || request('waiter_id'))
                <a href="{{ route('admin.orders.index') }}" class="text-xs text-rose-600 font-semibold hover:underline">
                    Limpiar filtros
                </a>
            @endif
        </form>
        <div class="text-xs text-slate-500 font-medium">
            Total encontradas: <strong>{{ $orders->total() }}</strong> comandas
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Comanda</th>
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Mozo</th>
                        <th class="py-3 px-4">Platos Solicitados</th>
                        <th class="py-3 px-4">Tiempo</th>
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
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ $order->table_name }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $order->user->name ?? 'Mozo' }}</td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    @foreach($order->items as $item)
                                        <div class="flex items-center gap-1.5 text-slate-700">
                                            <span class="font-bold text-amber-600">{{ $item->quantity }}x</span>
                                            <span>{{ $item->dish_name }}</span>
                                            @if($item->notes)
                                                <span class="text-[10px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-500 font-mono italic">"{{ $item->notes }}"</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $order->created_at->format('H:i') }}
                                <div class="text-[10px] text-slate-400 font-mono">{{ $order->elapsed_minutes }} min transcurridos</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-lg border text-[11px] {{ $timerBadge }}">
                                    @if($order->timer_status === 'white')
                                        ⚪ 1-10 min (Normal)
                                    @elseif($order->timer_status === 'yellow')
                                        🟡 10-15 min (Alerta)
                                    @else
                                        🔴 &gt;15 min (Urgente)
                                    @endif
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($order->status === 'pending')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">En Espera</span>
                                @elseif($order->status === 'cooking')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">En Cocina</span>
                                @elseif($order->status === 'ready')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Despachado</span>
                                @elseif($order->status === 'delivered')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Entregado</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-black text-slate-900">${{ number_format($order->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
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
