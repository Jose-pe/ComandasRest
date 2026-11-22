@extends('layouts.app', ['title' => 'Gestión de Mesas'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    editTable: { id: null, table_number: '', capacity: 4, status: 'available' },
    openEdit(t) {
        this.editTable = { id: t.id, table_number: t.table_number, capacity: t.capacity, status: t.status };
        this.showEditModal = true;
    }
}" class="space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-2xl">🪑</span>
                <h1 class="text-2xl font-black text-slate-900">Gestión de Mesas del Restaurante</h1>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Añade nuevas mesas, modifica su capacidad o estado, y elimina mesas fuera de servicio</p>
        </div>
        <div>
            <button @click="showCreateModal = true" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm shadow-md transition cursor-pointer">
                <span>➕ Añadir Nueva Mesa</span>
            </button>
        </div>
    </div>

    <!-- Tables Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @forelse($tables as $table)
            @php
                $isOccupied = $table->status === 'occupied';
                $activeOrder = $table->activeOrder;
            @endphp
            <div class="bg-white rounded-2xl p-5 border-2 {{ $isOccupied ? 'border-amber-300 shadow-amber-500/10' : 'border-slate-200 hover:border-slate-300' }} shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <span class="text-3xl">{{ $isOccupied ? '🍽️' : '✨' }}</span>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider {{ $isOccupied ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                            {{ $isOccupied ? 'Ocupada' : 'Disponible' }}
                        </span>
                    </div>

                    <h3 class="text-lg font-black text-slate-900">{{ $table->table_number }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">
                        Capacidad: <strong>{{ $table->capacity }} personas</strong>
                    </p>

                    @if($isOccupied && $activeOrder)
                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-slate-800">
                                <span>{{ $activeOrder->order_number }}</span>
                                <span class="text-emerald-700">${{ number_format($activeOrder->total, 2) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">
                                Mozo: {{ $activeOrder->user->name ?? 'Mozo' }}
                            </div>
                            <div class="text-[10px] text-amber-600 font-semibold mt-0.5">
                                ⏱️ Tiempo: {{ $activeOrder->elapsed_minutes }} min
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Actions: Edit and Delete -->
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <button @click="openEdit({{ json_encode($table) }})" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        <span>Modificar</span>
                    </button>

                    <form method="POST" action="{{ route('admin.tables.delete', $table) }}" onsubmit="return confirm('¿Seguro que deseas eliminar la {{ $table->table_number }}?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Eliminar Mesa" {{ $isOccupied ? 'disabled' : '' }}>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </form>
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
