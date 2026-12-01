@extends('layouts.app', ['title' => 'Gestión de Mesas y Reservas'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    showReserveModal: false,
    currentSignature: null,
    editTable: { id: null, table_number: '', capacity: 4, status: 'available' },
    reserveData: { dining_table_id: '', table_name: '', customer_name: '', customer_phone: '', reservation_date: '{{ now()->toDateString() }}', reservation_time: '{{ now()->addMinutes(15)->format('H:i') }}', guests_count: 2, notes: '' },

    init() {
        this.checkLive(true);
        setInterval(() => this.checkLive(false), 3000);
    },

    async checkLive(isFirst) {
        if (this.showCreateModal || this.showEditModal || this.showReserveModal) return;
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
            console.error('Error syncing tables:', e);
        }
    },

    openEdit(t) {
        this.editTable = { id: t.id, table_number: t.table_number, capacity: t.capacity, status: t.status };
        this.showEditModal = true;
    },

    openReserve(t) {
        this.reserveData = {
            dining_table_id: t ? t.id : '',
            table_name: t ? t.table_number : '',
            customer_name: '',
            customer_phone: '',
            reservation_date: '{{ now()->toDateString() }}',
            reservation_time: '{{ now()->addMinutes(15)->format('H:i') }}',
            guests_count: t ? t.capacity : 2,
            notes: ''
        };
        this.showReserveModal = true;
    }
}" class="space-y-8">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🪑</span>
                <h1 class="fluid-heading font-black text-slate-900">Gestión de Mesas y Reservas</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Administra la capacidad de las mesas, asigna reservas con datos del cliente y controla asistencias (Sentados / No Show / Canceladas)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button @click="openReserve(null)" class="touch-target flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer">
                <span>📅 Reservar una Mesa</span>
            </button>
            <button @click="showCreateModal = true" class="touch-target flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-md transition cursor-pointer">
                <span>➕ Añadir Nueva Mesa</span>
            </button>
        </div>
    </div>

    <!-- Tables Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @forelse($tables as $table)
            @php
                $isOccupied = $table->status === 'occupied';
                $isReserved = $table->status === 'reserved';
                $activeOrder = $table->activeOrder;
                $activeRes = $table->activeReservation;
                $seatedRes = $table->current_seated_reservation;
            @endphp
            <div class="bg-white rounded-2xl p-5 border-2 {{ $isOccupied ? 'border-amber-300 shadow-amber-500/10' : ($isReserved ? 'border-indigo-400 ring-4 ring-indigo-50 shadow-md' : ($seatedRes ? 'border-emerald-400 ring-2 ring-emerald-100 shadow-sm' : 'border-slate-200 hover:border-slate-300')) }} shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <span class="text-3xl">{{ $isOccupied ? '🍽️' : ($isReserved ? '📅' : ($seatedRes ? '✅' : '✨')) }}</span>
                        @if($isOccupied)
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300">
                                Ocupada
                            </span>
                        @elseif($isReserved)
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black uppercase tracking-wider bg-indigo-600 text-white shadow-xs">
                                📅 Reservada
                            </span>
                        @elseif($seatedRes)
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black uppercase tracking-wider bg-emerald-600 text-white shadow-xs">
                                ✅ Recibido (Sentados)
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Disponible
                            </span>
                        @endif
                    </div>

                    <h3 class="text-lg font-black text-slate-900">{{ $table->table_number }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">
                        Capacidad máxima: <strong>{{ $table->capacity }} personas</strong>
                    </p>

                    <!-- Active Order Box (if Occupied) -->
                    @if($isOccupied && $activeOrder)
                        <div class="mt-3 p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-slate-800">
                                <span>{{ $activeOrder->order_number }}</span>
                                <span class="text-emerald-700 font-mono">S/. {{ number_format($table->active_orders_total, 2) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600 mt-1">
                                Mozo: <strong>{{ $activeOrder->user->name ?? 'Mozo' }}</strong>
                            </div>
                            <div class="text-[10px] text-amber-700 font-semibold mt-0.5">
                                ⏱️ Hace {{ $activeOrder->elapsed_minutes }} min
                            </div>
                        </div>
                    @endif

                    <!-- Active Reservation Box on Table Card: ONLY shown on the reservation date and 20 minutes before the reservation time ($isReserved) -->
                    @if($isReserved && $activeRes)
                        <div class="mt-3 p-3.5 rounded-xl bg-indigo-50/90 border-2 border-indigo-300 text-xs space-y-2">
                            <div class="border-b border-indigo-200/70 pb-1.5 flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 block">
                                    🔒 Reservada (Faltan ≤ 20m)
                                </span>
                                <span class="text-[10px] font-mono font-bold text-indigo-800">
                                    {{ $activeRes->reservation_date }}
                                </span>
                            </div>

                            <div class="font-black text-sm text-indigo-950 flex items-center gap-1.5">
                                <span>👤</span>
                                <span>{{ $activeRes->customer_name }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-1.5 text-[11px] text-indigo-900">
                                <div class="flex items-center gap-1">
                                    <span>📱</span>
                                    <span class="font-mono font-bold">{{ $activeRes->customer_phone }}</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span>🕒</span>
                                    <span class="font-mono font-bold">{{ $activeRes->reservation_time }}</span>
                                </div>
                                <div class="col-span-2 flex items-center gap-1">
                                    <span>👥</span>
                                    <span><strong>{{ $activeRes->guests_count }}</strong> comensales reservados</span>
                                </div>
                            </div>

                            @if($activeRes->notes)
                                <div class="text-[11px] text-indigo-800 italic bg-white/70 px-2 py-1 rounded border border-indigo-100">
                                    "{{ $activeRes->notes }}"
                                </div>
                            @endif

                            <!-- Reservation Status Resolution Actions -->
                            <div class="pt-2 border-t border-indigo-200/80 space-y-1.5">
                                <span class="block text-[10px] font-extrabold uppercase text-indigo-600">Marcar Estado de Reserva:</span>

                                <!-- 1. Recibido (Sentados) -->
                                <form method="POST" action="{{ route('admin.reservations.status', $activeRes) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="seated">
                                    <button type="submit" class="w-full py-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] shadow-xs transition flex items-center justify-center gap-1 cursor-pointer">
                                        <span>✅ Recibido (Sentados)</span>
                                    </button>
                                </form>

                                <div class="grid grid-cols-2 gap-1.5">
                                    <!-- 2. No Llegaron (No Show) -->
                                    <form method="POST" action="{{ route('admin.reservations.status', $activeRes) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="no_show">
                                        <button type="submit" class="w-full py-1.5 px-2 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-bold text-[10px] transition cursor-pointer" title="El cliente no se presentó">
                                            🚫 No Llegaron
                                        </button>
                                    </form>

                                    <!-- 3. Cancelar Reserva -->
                                    <form method="POST" action="{{ route('admin.reservations.status', $activeRes) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="w-full py-1.5 px-2 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 border border-rose-300 font-bold text-[10px] transition cursor-pointer" title="Cancelar la reserva y liberar mesa">
                                            ❌ Cancelar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @elseif($seatedRes)
                        <!-- Ficha de la Reserva: Visible when marked as Recibido (Sentados) until the table is charged (cobrada) -->
                        <div class="mt-3 p-3.5 rounded-xl bg-emerald-50/90 border-2 border-emerald-300 text-xs space-y-2">
                            <div class="border-b border-emerald-200/80 pb-1.5 flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700 block">
                                    📋 Ficha de Reserva (Sentados)
                                </span>
                                <span class="text-[10px] font-mono tabular-nums font-bold text-emerald-800">
                                    {{ $seatedRes->reservation_date }}
                                </span>
                            </div>

                            <div class="font-black text-sm text-emerald-950 flex items-center gap-1.5">
                                <span>👤</span>
                                <span>{{ $seatedRes->customer_name }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-1.5 text-[11px] text-emerald-900">
                                <div class="flex items-center gap-1">
                                    <span>📱</span>
                                    <span class="font-mono tabular-nums font-bold">{{ $seatedRes->customer_phone }}</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span>🕒</span>
                                    <span class="font-mono tabular-nums font-bold">{{ $seatedRes->reservation_time }}</span>
                                </div>
                                <div class="col-span-2 flex items-center gap-1">
                                    <span>👥</span>
                                    <span><strong>{{ $seatedRes->guests_count }}</strong> comensales en mesa</span>
                                </div>
                            </div>

                            @if($seatedRes->notes)
                                <div class="text-[11px] text-emerald-800 italic bg-white/80 px-2 py-1 rounded border border-emerald-200">
                                    "{{ $seatedRes->notes }}"
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Card Footer Actions: Tomar Pedido (when seated), Reserve, Edit and Delete -->
                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2 text-xs">
                    @if($seatedRes)
                        <a href="{{ route('waiter.orders.create', $table) }}" class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <span>➕ Tomar Pedido</span>
                        </a>
                        @if($isOccupied && $table->can_be_charged)
                            <a href="{{ route('waiter.tables.bill', $table) }}" class="w-full py-2 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>💳 Cobrar Mesa (S/. {{ number_format($table->active_orders_total, 2) }})</span>
                            </a>
                        @endif
                    @elseif(!$isOccupied && !$isReserved)
                        <button @click="openReserve({{ json_encode($table) }})" type="button" class="w-full py-2 px-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-extrabold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <span>📅 Poner en Estado Reservado</span>
                        </button>
                    @endif

                    <div class="flex items-center justify-between">
                        <button @click="openEdit({{ json_encode($table) }})" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Modificar Mesa</span>
                        </button>

                        <form method="POST" action="{{ route('admin.tables.delete', $table) }}" onsubmit="return confirm('¿Seguro que deseas eliminar la {{ $table->table_number }}?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="Eliminar Mesa" {{ $isOccupied ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <span class="text-4xl">🪑</span>
                <h3 class="font-bold text-slate-800 text-base mt-2">No hay mesas registradas</h3>
                <p class="text-xs text-slate-500 mt-1">Agrega tu primera mesa para comenzar a tomar comandas.</p>
            </div>
        @endforelse
    </div>

    <!-- Reservations History & Control Table (Responsive Stacked Cards on Mobile / Full Table on Desktop) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                    <span aria-hidden="true">📅</span> Registro y Control de Reservas de Mesas
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Seguimiento de reservas activas, clientes recibidos (sentados), inasistencias (no show) y cancelaciones</p>
            </div>
            <button @click="openReserve(null)" type="button" class="touch-target px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition cursor-pointer self-start sm:self-center">
                + Nueva Reserva
            </button>
        </div>

        <div class="responsive-table-wrapper" role="region" aria-label="Tabla de registro y control de reservas" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Mesa</th>
                        <th class="py-3 px-4">Nombre del Cliente</th>
                        <th class="py-3 px-4">Celular</th>
                        <th class="py-3 px-4">Fecha y Hora Reserva</th>
                        <th class="py-3 px-4">Comensales</th>
                        <th class="py-3 px-4">Estado de Reserva</th>
                        <th class="py-3 px-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($reservationsHistory as $res)
                        <tr class="hover:bg-slate-50/70 transition {{ $res->status === 'seated' ? 'row-highlight-seated' : '' }}">
                            <td data-label="Mesa" class="py-3 px-4 font-black text-slate-900">{{ $res->table->table_number ?? 'Mesa' }}</td>
                            <td data-label="Cliente" class="py-3 px-4 font-bold text-slate-800">
                                <div>{{ $res->customer_name }}</div>
                                @if($res->notes)
                                    <div class="text-[11px] text-slate-400 italic font-normal">"{{ $res->notes }}"</div>
                                @endif
                            </td>
                            <td data-label="Celular" class="py-3 px-4 font-mono tabular-nums text-slate-600">{{ $res->customer_phone }}</td>
                            <td data-label="Fecha y Hora" class="py-3 px-4 font-mono tabular-nums font-bold text-indigo-700">
                                <div>{{ $res->reservation_date ?: $res->created_at->toDateString() }}</div>
                                <div class="text-[11px] text-indigo-500">{{ $res->reservation_time }}</div>
                            </td>
                            <td data-label="Comensales" class="py-3 px-4 font-semibold text-slate-700">{{ $res->guests_count }} personas</td>
                            <td data-label="Estado" class="py-3 px-4">
                                @if($res->status === 'reserved')
                                    @if($res->isWithinBlockingWindow())
                                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-indigo-600 text-white shadow-xs">
                                            🔔 Reservada Activa (Faltan ≤ 20m)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                            🕒 Programada (Se activa el {{ $res->reservation_date }} a las {{ $res->block_starts_at->format('H:i') }})
                                        </span>
                                    @endif
                                @elseif($res->status === 'seated')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        ✅ Recibido (Sentados)
                                    </span>
                                @elseif($res->status === 'no_show')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        🚫 No llegaron (No Show)
                                    </span>
                                @elseif($res->status === 'cancelled')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                        ❌ Cancelada
                                    </span>
                                @endif
                            </td>
                            <td data-label="Acciones" class="py-3 px-4 text-right">
                                @if($res->status === 'reserved')
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.reservations.status', $res) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="seated">
                                            <button type="submit" class="touch-target px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] cursor-pointer">
                                                ✅ Recibido
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.reservations.status', $res) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="no_show">
                                            <button type="submit" class="touch-target px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-[10px] cursor-pointer">
                                                🚫 No Show
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.reservations.status', $res) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="touch-target px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[10px] cursor-pointer">
                                                ❌ Cancelar
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 font-mono tabular-nums">
                                        {{ $res->resolved_at ? $res->resolved_at->format('H:i') : $res->updated_at->format('H:i') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state-cell py-8 text-center text-slate-400">
                                No hay reservas registradas todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- RESERVE TABLE MODAL -->
    <div x-show="showReserveModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showReserveModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-5 sm:p-6 space-y-4 border-2 border-indigo-200 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-indigo-950 flex items-center gap-2">
                    <span>📅</span> Reservar Mesa
                </h2>
                <button @click="showReserveModal = false" type="button" aria-label="Cerrar modal" class="touch-target text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.reservations.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Seleccionar Mesa a Reservar *</label>
                    <select name="dining_table_id" x-model="reserveData.dining_table_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none bg-white font-semibold">
                        <option value="">-- Elige una mesa disponible --</option>
                        @foreach($tables as $t)
                            @if($t->status !== 'occupied')
                                <option value="{{ $t->id }}">{{ $t->table_number }} (Capacidad: {{ $t->capacity }} personas)</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre de la Persona que Reserva *</label>
                    <input type="text" name="customer_name" x-model="reserveData.customer_name" required placeholder="Ej. Familia Rodríguez / Sr. Alberto Gómez" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Número de Celular *</label>
                        <input type="text" name="customer_phone" x-model="reserveData.customer_phone" required placeholder="Ej. 987 654 321" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Número de Comensales *</label>
                        <input type="number" name="guests_count" x-model="reserveData.guests_count" min="1" max="50" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Fecha de la Reserva (Perú) *</label>
                        <input type="date" name="reservation_date" x-model="reserveData.reservation_date" min="{{ now()->toDateString() }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono tabular-nums focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Hora de la Reserva (Perú) *</label>
                        <input type="time" name="reservation_time" x-model="reserveData.reservation_time" :min="reserveData.reservation_date === '{{ now()->toDateString() }}' ? '{{ now()->format('H:i') }}' : '00:00'" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-mono tabular-nums focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-[11px] text-indigo-800">
                    ℹ️ <strong>Regla de bloqueo:</strong> La mesa quedará bloqueada únicamente <strong>20 minutos antes</strong> de la fecha y hora programada.
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Observaciones (Opcional)</label>
                    <input type="text" name="notes" x-model="reserveData.notes" placeholder="Ej. Aniversario, silla de bebé, terraza..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showReserveModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer">
                        Confirmar Reserva
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CREATE TABLE MODAL -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>➕</span> Añadir Nueva Mesa
                </h2>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.tables.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre o Número de Mesa *</label>
                    <input type="text" name="table_number" required placeholder="Ej. Mesa 7, Terraza 3, Barra 4" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Capacidad de Personas *</label>
                    <input type="number" name="capacity" value="4" min="1" max="50" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-md transition">Guardar Mesa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT TABLE MODAL -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>✏️</span> Modificar Mesa
                </h2>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'/admin/mesas/' + editTable.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre o Número de Mesa *</label>
                    <input type="text" name="table_number" x-model="editTable.table_number" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Capacidad de Personas *</label>
                    <input type="number" name="capacity" x-model="editTable.capacity" min="1" max="50" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Estado de la Mesa *</label>
                    <select name="status" x-model="editTable.status" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                        <option value="available">Disponible (Libre)</option>
                        <option value="reserved">Reservada</option>
                        <option value="occupied">Ocupada</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md transition">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
