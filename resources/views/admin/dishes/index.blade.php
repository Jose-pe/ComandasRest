@extends('layouts.app', ['title' => 'Gestión de Carta y Menú'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    currentSignature: null,
    editDish: { id: null, name: '', category_id: '', price: '', description: '', estimated_minutes: 15, is_available: true },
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
    openEdit(dish) {
        this.editDish = {
            id: dish.id,
            name: dish.name,
            category_id: dish.category_id,
            price: dish.price,
            description: dish.description || '',
            estimated_minutes: dish.estimated_minutes,
            is_available: !!dish.is_available
        };
        this.showEditModal = true;
    }
}" class="space-y-6">

    <!-- Header & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">📋</span>
                <h1 class="fluid-heading font-black text-slate-900">Carta y Menú del Restaurante</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Ingresa nuevos platos a la carta, modifica precios en Soles (S/.) y administra la disponibilidad</p>
        </div>
        <div class="shrink-0">
            <button @click="showCreateModal = true" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs sm:text-sm shadow-md shadow-amber-500/20 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Ingresar Nuevo Plato</span>
            </button>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Category Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0 text-xs font-semibold">
            <a href="{{ route('admin.dishes.index') }}" class="touch-target inline-flex items-center px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ !request('category_id') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Todos ({{ $dishes->total() }})
            </a>
            @foreach($categories as $category)
                <a href="{{ route('admin.dishes.index', ['category_id' => $category->id]) }}" class="touch-target inline-flex items-center gap-1 px-3 py-1.5 rounded-lg transition whitespace-nowrap {{ request('category_id') == $category->id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>{{ $category->icon }}</span> {{ $category->name }} ({{ $category->dishes_count }})
                </a>
            @endforeach
        </div>

        <!-- Search input -->
        <form method="GET" action="{{ route('admin.dishes.index') }}" class="flex items-center gap-2 w-full lg:w-auto shrink-0">
            @if(request('category_id'))
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            @endif
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar plato..." class="touch-target flex-1 lg:w-64 px-3 py-2 rounded-lg border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
            <button type="submit" class="touch-target px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shrink-0">
                Buscar
            </button>
        </form>
    </div>

    <!-- Dishes Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($dishes as $dish)
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between transition hover:border-slate-300">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 mb-1.5">
                                {{ $dish->category->icon ?? '🍽️' }} {{ $dish->category->name ?? 'General' }}
                            </span>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug">{{ $dish->name }}</h3>
                        </div>
                        <div class="text-right">
                            <span class="text-lg font-black text-slate-900 font-mono">S/. {{ number_format($dish->price, 2) }}</span>
                        </div>
                    </div>

                    <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                        {{ $dish->description ?: 'Sin descripción detallada.' }}
                    </p>

                    <div class="mt-3 flex items-center gap-3 text-xs text-slate-400">
                        <span class="flex items-center gap-1">
                            ⏱️ ~{{ $dish->estimated_minutes }} min cocción
                        </span>
                        <span>&bull;</span>
                        @if($dish->is_available)
                            <span class="text-emerald-600 font-bold flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Disponible
                            </span>
                        @else
                            <span class="text-rose-500 font-bold flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span> Agotado
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Card Actions -->
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <!-- Toggle Availability -->
                    <form method="POST" action="{{ route('admin.dishes.toggle', $dish) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-2.5 py-1 rounded-lg font-semibold transition {{ $dish->is_available ? 'bg-amber-50 hover:bg-amber-100 text-amber-800' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800' }}">
                            {{ $dish->is_available ? 'Pausar (Agotado)' : 'Activar Plato' }}
                        </button>
                    </form>

                    <div class="flex items-center gap-1.5">
                        <button @click="openEdit({{ json_encode($dish) }})" type="button" class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition" title="Editar Plato">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </button>

                        <form method="POST" action="{{ route('admin.dishes.delete', $dish) }}" onsubmit="return confirm('¿Seguro que deseas eliminar este plato de la carta?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Eliminar Plato">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <span class="text-4xl">🍽️</span>
                <h3 class="font-bold text-slate-800 text-base mt-2">No se encontraron platos</h3>
                <p class="text-xs text-slate-500 mt-1">Intenta con otro filtro o agrega un nuevo plato a la carta.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $dishes->links() }}
    </div>

    <!-- CREATE DISH MODAL -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>➕</span> Ingresar Nuevo Plato a la Carta
                </h2>
                <button @click="showCreateModal = false" aria-label="Cerrar modal" class="touch-target text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.dishes.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre del Plato *</label>
                    <input type="text" name="name" required placeholder="Ej. Lomo Saltado Criollo" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Categoría *</label>
                        <select name="category_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->icon }} {{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Precio (S/.) *</label>
                        <input type="number" step="0.50" min="0" name="price" required placeholder="35.00" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Tiempo Est. (Minutos)</label>
                        <input type="number" name="estimated_minutes" value="15" min="1" max="180" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                    <div class="flex items-center sm:pt-5">
                        <label class="touch-target flex items-center gap-2 cursor-pointer text-sm font-semibold text-slate-700">
                            <input type="checkbox" name="is_available" value="1" checked class="rounded text-amber-500 focus:ring-amber-400 w-4 h-4">
                            <span>Disponible ahora</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Descripción / Ingredientes</label>
                    <textarea name="description" rows="3" placeholder="Detalle de preparación, ingredientes principales o alérgenos..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="touch-target px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs">Cancelar</button>
                    <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-md transition">Guardar en la Carta</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT DISH MODAL -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>✏️</span> Editar Plato de la Carta
                </h2>
                <button @click="showEditModal = false" aria-label="Cerrar modal" class="touch-target text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'/admin/platos/' + editDish.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre del Plato *</label>
                    <input type="text" name="name" x-model="editDish.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Categoría *</label>
                        <select name="category_id" x-model="editDish.category_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->icon }} {{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Precio (S/.) *</label>
                        <input type="number" step="0.50" min="0" name="price" x-model="editDish.price" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Tiempo Est. (Minutos)</label>
                        <input type="number" name="estimated_minutes" x-model="editDish.estimated_minutes" min="1" max="180" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                    <div class="flex items-center sm:pt-5">
                        <label class="touch-target flex items-center gap-2 cursor-pointer text-sm font-semibold text-slate-700">
                            <input type="checkbox" name="is_available" value="1" :checked="editDish.is_available" class="rounded text-amber-500 focus:ring-amber-400 w-4 h-4">
                            <span>Disponible en Carta</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Descripción / Ingredientes</label>
                    <textarea name="description" x-model="editDish.description" rows="3" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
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
