@extends('layouts.app', ['title' => 'Ingresos por Propinas (Tips)'])

@section('content')
<div class="space-y-5 sm:space-y-6">

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🎁</span>
                <h1 class="fluid-heading font-black text-slate-900">Ingresos por Propinas (Tips) y Pozo Común</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                    10% Restaurante &bull; S/. 30 Pozo Común
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                De cada propina ingresada en caja, el <strong>10% queda para el restaurante</strong> y cada mozo aporta <strong>S/. 30.00</strong> al pozo común para repartir entre cocineros, bartenders y cajeros.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('cashier.tips') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="touch-target px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-slate-50">
            </form>
            <a href="{{ route('cashier.index', ['date' => $selectedDate]) }}" class="touch-target inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition">
                <span>&larr; Volver a Caja</span>
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Total Propinas del Día</span>
            <div class="mt-1.5 text-2xl font-black font-mono tabular-nums text-slate-900">
                S/. {{ number_format($tipsSummary['total_tips'], 2) }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $tipEntries->count() }} ingreso(s) con propina</div>
        </div>

        <div class="bg-purple-50/70 p-4 rounded-2xl border-2 border-purple-300 shadow-sm">
            <span class="text-[10px] font-black uppercase tracking-wider text-purple-800">10% Ingreso Restaurante</span>
            <div class="mt-1.5 text-2xl font-black font-mono tabular-nums text-purple-900">
                S/. {{ number_format($tipsSummary['restaurant_share'], 2) }}
            </div>
            <div class="text-[11px] text-purple-700 font-semibold mt-0.5">Retención directa de cada propina</div>
        </div>

        <div class="bg-amber-50/70 p-4 rounded-2xl border-2 border-amber-300 shadow-sm">
            <span class="text-[10px] font-black uppercase tracking-wider text-amber-800">Pozo Común (S/. 30 / Mozo)</span>
            <div class="mt-1.5 text-2xl font-black font-mono tabular-nums text-amber-900">
                S/. {{ number_format($tipsSummary['common_pool_total'], 2) }}
            </div>
            <div class="text-[11px] text-amber-800 font-semibold mt-0.5">{{ $tipsSummary['contributing_waiters_count'] }} mozo(s) aportando</div>
        </div>

        <div class="bg-emerald-50/70 p-4 rounded-2xl border-2 border-emerald-300 shadow-sm">
            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800">Por Personal (No Mozo)</span>
            <div class="mt-1.5 text-2xl font-black font-mono tabular-nums text-emerald-900">
                S/. {{ number_format($tipsSummary['per_non_waiter'], 2) }}
            </div>
            <div class="text-[11px] text-emerald-700 font-semibold mt-0.5">{{ $tipsSummary['non_waiter_count'] }} colaborador(es) (Cocina/Bar/Caja)</div>
        </div>
    </div>

    <!-- Breakdown Grid: Waiters vs Non-Waiters -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <!-- Waiters Tips & Pool Deduction -->
        <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-black">🍽️ Propinas por Mozo (Descuento 10% + S/. 30 Pozo)</h2>
                    <p class="text-[11px] text-slate-300">Detalle de propinas generadas y saldo final para cada mozo</p>
                </div>
            </div>
            <div class="responsive-table-wrapper" role="region" aria-label="Propinas por mozo" tabindex="0">
                <table class="responsive-stack-table w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-extrabold uppercase text-slate-500">
                            <th class="py-2.5 px-3.5">Mozo</th>
                            <th class="py-2.5 px-3.5 text-right">Bruto</th>
                            <th class="py-2.5 px-3.5 text-right">10% Rest.</th>
                            <th class="py-2.5 px-3.5 text-right">Pozo S/.30</th>
                            <th class="py-2.5 px-3.5 text-right">Neto Mozo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($waiterTipsBreakdown as $w)
                            <tr>
                                <td data-label="Mozo" class="py-2.5 px-3.5 font-bold text-slate-900">{{ $w['waiter_name'] }}</td>
                                <td data-label="Bruto" class="py-2.5 px-3.5 text-right font-mono">S/. {{ number_format($w['gross_tips'], 2) }}</td>
                                <td data-label="10% Rest." class="py-2.5 px-3.5 text-right font-mono text-purple-700">-S/. {{ number_format($w['restaurant_10'], 2) }}</td>
                                <td data-label="Pozo S/.30" class="py-2.5 px-3.5 text-right font-mono text-amber-700">-S/. {{ number_format($w['pool_contribution'], 2) }}</td>
                                <td data-label="Neto Mozo" class="py-2.5 px-3.5 text-right font-mono font-black text-emerald-700">S/. {{ number_format($w['waiter_final'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state-cell py-8 text-center text-slate-400">No hay propinas registradas por mozos en esta fecha.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Non-Waiter Staff Pool Distribution -->
        <section class="bg-white rounded-2xl shadow-sm border border-emerald-200 overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 bg-emerald-700 text-white flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-black">👨‍🍳🍹💰 Reparto del Pozo Común (Personal No Mozo)</h2>
                    <p class="text-[11px] text-emerald-100">Cocineros, Bartenders y Cajeros reciben partes iguales del pozo de S/. {{ number_format($tipsSummary['common_pool_total'], 2) }}</p>
                </div>
            </div>
            <div class="p-4 divide-y divide-slate-100">
                @forelse($nonWaiterStaff as $staff)
                    <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-slate-900 truncate">{{ $staff->name }}</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 border border-slate-200 text-slate-700">{{ $staff->role_label }}</span>
                        </div>
                        <span class="font-mono font-black text-sm text-emerald-700 tabular-nums shrink-0">
                            S/. {{ number_format($tipsSummary['per_non_waiter'], 2) }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">No hay cocineros, bartenders ni cajeros registrados.</p>
                @endforelse
            </div>
        </section>
    </div>

    <!-- Detailed Tips Ledger -->
    <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm sm:text-base font-black text-slate-900">📋 Detalle de Ingresos por Propina ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})</h2>
            <span class="text-xs font-bold text-slate-500">{{ $tipEntries->count() }} registro(s)</span>
        </div>
        <div class="responsive-table-wrapper" role="region" aria-label="Detalle de ingresos por propina" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase text-slate-500">
                        <th class="py-3 px-4">Ticket / Hora</th>
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Mozo</th>
                        <th class="py-3 px-4">Cajero</th>
                        <th class="py-3 px-4 text-right">Propina</th>
                        <th class="py-3 px-4 text-right">10% Restaurante</th>
                        <th class="py-3 px-4 text-right">Ticket 80mm</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($tipEntries as $entry)
                        <tr>
                            <td data-label="Ticket / Hora" class="py-3 px-4">
                                <div class="font-mono font-black text-slate-900">{{ $entry->collection_code }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">{{ $entry->collected_at->format('H:i:s') }}</div>
                            </td>
                            <td data-label="Mesa" class="py-3 px-4 font-black text-slate-900">{{ $entry->table_name }}</td>
                            <td data-label="Mozo" class="py-3 px-4 font-bold text-slate-800">{{ $entry->waiter?->name ?? $entry->waiter_name }}</td>
                            <td data-label="Cajero" class="py-3 px-4 text-slate-700">{{ $entry->cashier?->name ?? ($entry->cashier_name ?: 'Pendiente') }}</td>
                            <td data-label="Propina" class="py-3 px-4 text-right font-mono font-black text-emerald-700">S/. {{ number_format($entry->tip_amount, 2) }}</td>
                            <td data-label="10% Restaurante" class="py-3 px-4 text-right font-mono font-bold text-purple-700">S/. {{ number_format(round((float) $entry->tip_amount * 0.10, 2), 2) }}</td>
                            <td data-label="Ticket 80mm" class="py-3 px-4 text-right">
                                <a href="{{ route('cashier.collections.print', $entry) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px]">
                                    🖨️ 80mm
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state-cell py-8 text-center text-slate-400">No se registraron propinas en esta fecha.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
