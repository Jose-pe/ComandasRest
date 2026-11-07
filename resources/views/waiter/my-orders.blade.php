@extends('layouts.app', ['title' => 'Mis Comandas'])

@section('content')
<div class="space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">📋</span>
                <h1 class="text-2xl font-black text-slate-900">Mis Comandas</h1>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Comandas tomadas por <strong class="text-slate-800">{{ auth()->user()->name }}</strong>. (Privacidad por Mozo activa).
            </p>
        </div>
        <div>
            <a href="{{ route('waiter.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm shadow-md transition">
                <span>➕ Nueva Comanda</span>
            </a>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 bg-white p-2 rounded-2xl shadow-sm border border-slate-200 overflow-x-auto text-xs font-bold">
        <a href="{{ route('waiter.my-orders', ['status' => 'active']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ $status === 'active' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            🔥 En Curso / En Cocina
        </a>
        <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap flex items-center gap-1.5 {{ $status === 'ready' ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100' }}">
            <span>🔔</span> Listas para Servir
        </a>
        <a href="{{ route('waiter.my-orders', ['status' => 'delivered']) }}" class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ $status === 'delivered' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
            ✅ Historial de Entregadas
        </a>
    </div>

    <!-- Orders Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($orders as $order)
            @php
                $isReady = $order->status === 'ready';
                $isDelivered = $order->status === 'delivered';
            @endphp
            <div class="bg-white rounded-2xl p-5 border-2 {{ $isReady ? 'border-emerald-400 ring-4 ring-emerald-50 shadow-lg' : 'border-slate-200' }} shadow-sm flex flex-col justify-between transition">
                <div>
                    <!-- Order Header -->
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-black text-lg text-slate-900">{{ $order->table_name }}</span>
                                <span class="font-mono text-xs font-bold text-slate-400">{{ $order->order_number }}</span>
                            </div>
                            <span class="text-[11px] text-slate-400">Tomado a las {{ $order->created_at->format('H:i') }} (hace {{ $order->elapsed_minutes }}m)</span>
                        </div>

                        <!-- Status badge -->
                        <div>
                            @if($order->status === 'pending')
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    En Espera
                                </span>
                            @elseif($order->status === 'cooking')
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping"></span> En Cocina
                                </span>
                            @elseif($order->status === 'ready')
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500 text-white shadow-sm animate-pulse-slow">
                                    ¡LISTO EN COCINA!
                                </span>
                            @elseif($order->status === 'delivered')
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-600">
                                    Entregado
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Items List -->
                    <div class="py-3 space-y-2">
                        @foreach($order->items as $item)
                            <div class="flex items-start justify-between text-xs">
                                <div>
                                    <div class="font-extrabold text-slate-800 flex items-center gap-1.5">
                                        <span class="text-amber-600">{{ $item->quantity }}x</span>
                                        <span>{{ $item->dish_name }}</span>
                                    </div>
                                    @if($item->notes)
                                        <p class="text-[11px] text-amber-700 bg-amber-50 rounded px-1.5 py-0.5 mt-0.5 italic">
                                            "{{ $item->notes }}"
                                        </p>
                                    @endif
                                </div>
                                <span class="font-mono text-slate-500 font-bold">${{ number_format($item->subtotal, 2) }}</span>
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

                <!-- Footer with total and Action -->
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500 font-semibold">Total a pagar:</span>
                        <span class="font-black text-slate-900 text-base">${{ number_format($order->total, 2) }}</span>
                    </div>

                    <!-- Deliver Action Button -->
                    @if($order->status === 'ready')
                        <form method="POST" action="{{ route('waiter.orders.deliver', $order) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-500/20 active:scale-98 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>🍽️ Entregado a los Comensales</span>
                            </button>
                        </form>
                    @elseif($order->status === 'delivered')
                        <div class="text-center text-xs text-emerald-600 font-bold">
                            Comanda completada y servida
                        </div>
                    @else
                        <div class="text-center text-xs text-slate-400 font-medium py-1">
                            Cocina preparando pedido...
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

</div>
@endsection
