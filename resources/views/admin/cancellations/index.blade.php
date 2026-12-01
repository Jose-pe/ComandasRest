@extends('layouts.app', ['title' => 'Autorización y Reporte de Eliminaciones en Tiempo Real'])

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
            console.error('Error syncing cancellations report:', e);
        }
    }
}" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🚨</span>
                <h1 class="fluid-heading font-black text-slate-900">Autorización de Eliminaciones y Anulaciones</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Aprueba o rechaza en tiempo real las solicitudes de los mozos para eliminar platos o anular comandas. El mozo es notificado al instante.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
            <!-- EXCEL EXPORT BUTTON FOR CANCELLATIONS -->
            <a href="{{ route('admin.cancellations.export', request()->all()) }}" class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/20 transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>📥 Descargar Excel (.csv)</span>
            </a>
            @if(($pendingCount ?? 0) > 0)
                <div class="px-3.5 py-2 rounded-xl bg-amber-100 border-2 border-amber-400 text-right animate-pulse">
                    <span class="block text-[10px] font-black uppercase text-amber-900">Pendientes</span>
                    <span class="text-base sm:text-lg font-black font-mono tabular-nums text-amber-950">{{ $pendingCount }} solicitud(es)</span>
                </div>
            @endif
            <div class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-right">
                <span class="block text-[10px] font-bold uppercase text-rose-600">Total Descontado</span>
                <span class="text-base sm:text-lg font-black font-mono tabular-nums text-rose-700">-S/. {{ number_format($totalDeductedAmount, 2) }}</span>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('admin.cancellations.index') }}" class="flex flex-col xl:flex-row xl:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:flex xl:flex-wrap xl:items-end gap-3 w-full xl:w-auto">
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Estado</label>
                    <select name="status" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Estados</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>⏳ En análisis (Pendientes)</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>✅ Aprobadas (Eliminadas)</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>❌ Rechazadas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Tipo</label>
                    <select name="type" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Tipos</option>
                        <option value="item" {{ request('type') === 'item' ? 'selected' : '' }}>Plato Individual</option>
                        <option value="order" {{ request('type') === 'order' ? 'selected' : '' }}>Comanda Entera</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Mozo Solicitante</label>
                    <select name="waiter_id" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Mozos</option>
                        @foreach($waiters as $waiter)
                            <option value="{{ $waiter->id }}" {{ request('waiter_id') == $waiter->id ? 'selected' : '' }}>
                                {{ $waiter->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Desde Fecha</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Hasta Fecha</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Buscar en Historial</label>
                    <div class="flex items-center gap-1">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Comanda, mesa, plato, motivo..." class="touch-target flex-1 xl:w-44 px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">
                        <button type="submit" aria-label="Buscar eliminaciones" class="touch-target px-3 py-2 rounded-lg bg-slate-800 text-white font-bold text-xs cursor-pointer shrink-0">🔍</button>
                    </div>
                </div>

                @if(request('type') || request('waiter_id') || request('status') || request('date_from') || request('date_to') || request('search'))
                    <div class="flex items-center">
                        <a href="{{ route('admin.cancellations.index') }}" class="text-xs text-rose-600 font-semibold hover:underline py-2">
                            Limpiar filtros
                        </a>
                    </div>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium tabular-nums shrink-0">
                Total solicitudes: <strong>{{ $cancellations->total() }}</strong>
            </div>
        </form>
    </div>

    <!-- Cancellations Table (Responsive Stacked Cards on Mobile / Full Table on Desktop) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="responsive-table-wrapper" role="region" aria-label="Tabla de eliminaciones y anulaciones" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Fecha y Hora</th>
                        <th class="py-3 px-4">Tipo</th>
                        <th class="py-3 px-4">Comanda / Mesa</th>
                        <th class="py-3 px-4">Mozo Solicitante</th>
                        <th class="py-3 px-4">Detalle a Eliminar</th>
                        <th class="py-3 px-4">Justificación del Mozo</th>
                        <th class="py-3 px-4">Monto</th>
                        <th class="py-3 px-4">Estado</th>
                        <th class="py-3 px-4 text-right">Decisión del Administrador</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($cancellations as $log)
                        <tr class="transition {{ $log->status === 'pending' ? 'row-highlight-pending bg-amber-50/70 hover:bg-amber-100/60' : 'hover:bg-slate-50/70' }}">
                            <td data-label="Fecha y Hora" class="py-3.5 px-4 text-slate-500 font-mono tabular-nums">
                                <div>{{ $log->created_at->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->created_at->format('H:i:s') }}</div>
                            </td>
                            <td data-label="Tipo" class="py-3.5 px-4">
                                @if($log->type === 'order')
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-300">
                                        🗑️ Comanda Entera
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-amber-100 text-amber-900 border border-amber-300">
                                        🍽️ Plato Individual
                                    </span>
                                @endif
                            </td>
                            <td data-label="Comanda / Mesa" class="py-3.5 px-4">
                                <div class="font-mono font-black text-slate-900">{{ $log->order_number }}</div>
                                <div class="font-bold text-slate-600 text-[11px]">{{ $log->table_name }}</div>
                            </td>
                            <td data-label="Mozo" class="py-3.5 px-4 font-semibold text-slate-700">{{ $log->waiter_name }}</td>
                            <td data-label="Detalle" class="py-3.5 px-4 font-bold text-slate-900">
                                {{ $log->description }}
                            </td>
                            <td data-label="Justificación" class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-900 font-semibold italic">
                                    "{{ $log->reason ?: 'Sin justificación registrada' }}"
                                </span>
                            </td>
                            <td data-label="Monto" class="py-3.5 px-4 font-mono tabular-nums font-black text-rose-600">
                                -S/. {{ number_format($log->amount, 2) }}
                            </td>
                            <td data-label="Estado" class="py-3.5 px-4">
                                @if($log->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-amber-400 text-slate-950 animate-pulse">
                                        ⏳ En Análisis
                                    </span>
                                @elseif($log->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        ✅ Aprobada
                                    </span>
                                @elseif($log->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-300">
                                        ❌ Rechazada
                                    </span>
                                @endif
                            </td>
                            <td data-label="Decisión" class="py-3.5 px-4 text-right">
                                @if($log->status === 'pending')
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <!-- Approve Button -->
                                        <form method="POST" action="{{ route('admin.cancellations.approve', $log) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="touch-target px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] shadow-sm transition cursor-pointer">
                                                ✅ Aprobar
                                            </button>
                                        </form>

                                        <!-- Reject Button -->
                                        <form method="POST" action="{{ route('admin.cancellations.reject', $log) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="touch-target px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-[11px] shadow-sm transition cursor-pointer">
                                                ❌ Rechazar
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 font-mono tabular-nums">
                                        Resuelto {{ $log->resolved_at ? $log->resolved_at->format('H:i:s') : '' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty-state-cell py-10 text-center text-slate-400">
                                No se han registrado solicitudes de eliminación de platos ni comandas hasta el momento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $cancellations->links() }}
        </div>
    </div>
</div>
@endsection
