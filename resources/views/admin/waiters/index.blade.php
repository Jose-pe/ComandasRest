@extends('layouts.app', ['title' => 'Gestión de Mozos'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    currentSignature: null,
    editWaiter: { id: null, name: '', email: '' },
    init() {
        this.checkLive(true);
        setInterval(() => this.checkLive(false), 3000);
    },
    async checkLive(isFirst) {
        if (this.showCreateModal || this.showEditModal) return;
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
        } catch (e) {}
    },
    openEdit(w) {
        this.editWaiter = { id: w.id, name: w.name, email: w.email };
        this.showEditModal = true;
    }
}" class="space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">👥</span>
                <h1 class="fluid-heading font-black text-slate-900">Gestión del Personal de Mozos</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Registra nuevos mozos, actualiza sus credenciales y monitorea sus comandas y ventas en vivo</p>
        </div>
        <div class="shrink-0">
            <button @click="showCreateModal = true" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs sm:text-sm shadow-md transition cursor-pointer">
                <span>➕ Registrar Nuevo Mozo</span>
            </button>
        </div>
    </div>

    <!-- Waiters Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($waiters as $waiter)
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-slate-300 transition">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-lg">
                                {{ strtoupper(substr($waiter->name, 0, 2)) }}
                            </div>
                            <div>
                                <h3 class="font-black text-slate-900 text-base leading-snug">{{ $waiter->name }}</h3>
                                <p class="text-xs text-slate-500 font-mono">{{ $waiter->email }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Mozo
                        </span>
                    </div>

                    <!-- Performance Stats -->
                    <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-100 my-3 text-center">
                        <div class="bg-slate-50 p-2 rounded-xl">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Total Comandas</span>
                            <span class="text-base font-black text-slate-800">{{ $waiter->orders_count }}</span>
                        </div>
                        <div class="bg-amber-50 p-2 rounded-xl">
                            <span class="block text-[10px] uppercase font-bold text-amber-600">En Curso</span>
                            <span class="text-base font-black text-amber-700">{{ $waiter->active_orders_count }}</span>
                        </div>
                        <div class="bg-emerald-50 p-2 rounded-xl">
                            <span class="block text-[10px] uppercase font-bold text-emerald-600">Ventas</span>
                            <span class="text-sm font-black text-emerald-700 font-mono">S/. {{ number_format($waiter->total_sales ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Card Actions -->
                <div class="pt-2 flex items-center justify-between text-xs">
                    <span class="text-xs text-emerald-700 font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Personal Activo
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button @click="openEdit({{ json_encode($waiter) }})" type="button" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Modificar</span>
                        </button>

                        <form method="POST" action="{{ route('admin.waiters.delete', $waiter) }}" onsubmit="return confirm('¿Seguro que deseas eliminar a {{ $waiter->name }}?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Eliminar Mozo" {{ $waiter->active_orders_count > 0 ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <span class="text-4xl">👥</span>
                <h3 class="font-bold text-slate-800 text-base mt-2">No hay mozos registrados</h3>
                <p class="text-xs text-slate-500 mt-1">Registra al personal para que puedan ingresar al salón a tomar pedidos.</p>
            </div>
        @endforelse
    </div>

    <!-- CREATE WAITER MODAL -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>➕</span> Registrar Nuevo Mozo
                </h2>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.waiters.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Completo *</label>
                    <input type="text" name="name" required placeholder="Ej. Juan Pérez" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo Electrónico (Login) *</label>
                    <input type="email" name="email" required placeholder="juan@restaurante.com" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Contraseña Inicial *</label>
                    <input type="password" name="password" required placeholder="Mínimo 6 caracteres" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-md transition">Registrar Mozo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT WAITER MODAL -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>✏️</span> Modificar Mozo
                </h2>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'/admin/mozos/' + editWaiter.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Completo *</label>
                    <input type="text" name="name" x-model="editWaiter.name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo Electrónico (Login) *</label>
                    <input type="email" name="email" x-model="editWaiter.email" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nueva Contraseña (Opcional)</label>
                    <input type="password" name="password" placeholder="Dejar en blanco si no deseas cambiarla" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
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
