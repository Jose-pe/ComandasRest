@extends('layouts.app', ['title' => 'Categorías del Menú'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    currentSignature: null,
    editCategory: { id: null, name: '', icon: '🍽️', destination: 'kitchen', sort_order: 0 },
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
    openEdit(cat) {
        this.editCategory = {
            id: cat.id,
            name: cat.name,
            icon: cat.icon || '',
            destination: cat.destination || 'kitchen',
            sort_order: cat.sort_order
        };
        this.showEditModal = true;
    }
}" class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🏷️</span>
                <h1 class="fluid-heading font-black text-slate-900">Categorías de la Carta (Cocina y Bar)</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Define si los productos de cada categoría se envían a la pantalla de <strong>Cocina (🍳)</strong> o a la pantalla de <strong>Bar (🍹)</strong></p>
        </div>
        <div class="shrink-0">
            <button @click="showCreateModal = true" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs sm:text-sm shadow-md transition cursor-pointer">
                <span>➕ Nueva Categoría</span>
            </button>
        </div>
    </div>

    <!-- Category Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($categories as $category)
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-2xl shadow-inner">
                        {{ $category->icon ?: '🍽️' }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-extrabold text-slate-900 text-sm">{{ $category->name }}</h3>
                            @if($category->destination === 'bar')
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-cyan-100 text-cyan-800 border border-cyan-200">
                                    🍹 Bar
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-orange-100 text-orange-800 border border-orange-200">
                                    🍳 Cocina
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $category->dishes_count }} platos asignados &bull; Orden: {{ $category->sort_order }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1">
                    <button @click="openEdit({{ json_encode($category) }})" class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition" title="Editar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                    </button>
                    <form method="POST" action="{{ route('admin.categories.delete', $category) }}" onsubmit="return confirm('¿Seguro de eliminar esta categoría y sus platos asociados?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Eliminar">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- CREATE MODAL -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <h2 class="text-lg font-black text-slate-900">Crear Nueva Categoría</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre *</label>
                    <input type="text" name="name" required placeholder="Ej. Bebidas, Cócteles y Limonadas" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Pantalla de Destino *</label>
                    <select name="destination" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white font-semibold">
                        <option value="kitchen">🍳 Pantalla de Cocina (Platos, Entradas, Postres)</option>
                        <option value="bar">🍹 Pantalla de Bar (Bebidas, Cócteles, Limonadas)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Ícono / Emoji</label>
                        <input type="text" name="icon" placeholder="🍹" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-center focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Orden de visualización</label>
                        <input type="number" name="sort_order" value="1" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-slate-600 text-xs font-semibold">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-md">Crear Categoría</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
            <h2 class="text-lg font-black text-slate-900">Editar Categoría</h2>
            <form :action="'/admin/categorias/' + editCategory.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre *</label>
                    <input type="text" name="name" x-model="editCategory.name" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Pantalla de Destino *</label>
                    <select name="destination" x-model="editCategory.destination" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white font-semibold">
                        <option value="kitchen">🍳 Pantalla de Cocina (Platos, Entradas, Postres)</option>
                        <option value="bar">🍹 Pantalla de Bar (Bebidas, Cócteles, Limonadas)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Ícono / Emoji</label>
                        <input type="text" name="icon" x-model="editCategory.icon" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm text-center focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Orden de visualización</label>
                        <input type="number" name="sort_order" x-model="editCategory.sort_order" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl text-slate-600 text-xs font-semibold">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
