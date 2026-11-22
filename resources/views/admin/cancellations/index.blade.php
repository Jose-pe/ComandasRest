@extends('layouts.app', ['title' => 'Reporte de Eliminaciones y Anulaciones en Tiempo Real'])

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
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="text-2xl">🚨</span>
                <h1 class="text-2xl font-black text-slate-900">Reporte de Platos y Comandas Eliminadas</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Bitácora de auditoría en tiempo real de cada plato individual o comanda entera anulada por los mozos con su justificación obligatoria.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <div class="px-4 py-2 rounded-xl bg-rose-50 border border-rose-200 text-right">
                <span class="block text-[10px] font-bold uppercase text-rose-600">Monto Total Descontado</span>
                <span class="text-lg font-black font-mono text-rose-700">-${{ number_format($totalDeductedAmount, 2) }}</span>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('admin.cancellations.index') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Tipo de Eliminación</label>
                    <select name="type" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Tipos</option>
                        <option value="item" {{ request('type') === 'item' ? 'selected' : '' }}>Plato Individual Eliminado</option>
                        <option value="order" {{ request('type') === 'order' ? 'selected' : '' }}>Comanda Entera Anulada</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Mozo Responsable</label>
                    <select name="waiter_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Mozos</option>
                        @foreach($waiters as $waiter)
                            <option value="{{ $waiter->id }}" {{ request('waiter_id') == $waiter->id ? 'selected' : '' }}>
                                {{ $waiter->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(request('type') || request('waiter_id'))
                    <div class="pt-4">
                        <a href="{{ route('admin.cancellations.index') }}" class="text-xs text-rose-600 font-semibold hover:underline">
                            Limpiar filtros
                        </a>
                    </div>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium">
                Total registros reportados: <strong>{{ $cancellations->total() }}</strong>
            </div>
        </form>
    </div>

    <!-- Cancellations Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Fecha y Hora</th>
                        <th class="py-3 px-4">Tipo</th>
                        <th class="py-3 px-4">Comanda</th>
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Mozo Responsable</th>
                        <th class="py-3 px-4">Detalle Eliminado</th>
                        <th class="py-3 px-4">Justificación del Mozo</th>
                        <th class="py-3 px-4 text-right">Monto Descontado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($cancellations as $log)
                        <tr class="hover:bg-rose-50/30 transition">
                            <td class="py-3.5 px-4 text-slate-500 font-mono">
                                <div>{{ $log->created_at->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->created_at->format('H:i:s') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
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
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">{{ $log->order_number }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ $log->table_name }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ $log->waiter_name }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                {{ $log->description }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 font-semibold italic">
                                    "{{ $log->reason ?: 'Sin justificación registrada' }}"
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-rose-600">
                                -${{ number_format($log->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400">
                                No se han registrado eliminaciones de platos ni comandas hasta el momento.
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
