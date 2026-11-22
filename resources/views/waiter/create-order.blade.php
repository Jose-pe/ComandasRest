@extends('layouts.app', ['title' => 'Tomar Pedido - ' . $table->table_number])

@section('content')
<div x-data="{
    selectedCategory: null,
    search: '',
    notes: '',
    cart: [],
    categories: {{ json_encode($categories) }},
    accumulatedTotal: {{ (float) ($accumulatedTotal ?? 0) }},

    addToCart(dish) {
        let existing = this.cart.find(i => i.dish_id === dish.id);
        if (existing) {
            existing.quantity++;
        } else {
            this.cart.push({
                dish_id: dish.id,
                name: dish.name,
                price: parseFloat(dish.price),
                quantity: 1,
                notes: ''
            });
        }
    },

    decreaseQuantity(index) {
        if (this.cart[index].quantity > 1) {
            this.cart[index].quantity--;
        } else {
            this.cart.splice(index, 1);
        }
    },

    increaseQuantity(index) {
        this.cart[index].quantity++;
    },

    removeItem(index) {
        this.cart.splice(index, 1);
    },

    get total() {
        return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },

    get totalItemsCount() {
        return this.cart.reduce((sum, item) => sum + item.quantity, 0);
    },

    matchesCategory(dishCatId) {
        return this.selectedCategory === null || this.selectedCategory === dishCatId;
    },

    matchesSearch(dishName) {
        if (!this.search) return true;
        return dishName.toLowerCase().includes(this.search.toLowerCase());
    }
}" class="space-y-6">

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('waiter.dashboard') }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="Volver a mesas">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xl">🪑</span>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900">
                        {{ $existingOrders->isNotEmpty() ? 'Aumentar Comanda' : 'Nueva Comanda' }} - {{ $table->table_number }}
                    </h1>
                </div>
                <p class="text-xs text-slate-500">Mozo: <strong class="text-slate-800">{{ auth()->user()->name }}</strong> &bull; Capacidad: {{ $table->capacity }} personas</p>
            </div>
        </div>

        <!-- Search input -->
        <div class="w-full sm:w-72">
            <input type="text" x-model="search" placeholder="🔍 Buscar plato en la carta..." class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
        </div>
    </div>

    @if($existingOrders->isNotEmpty())
        <!-- Existing Orders Alert & Accumulated Total -->
        <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="text-2xl">ℹ️</span>
                <div class="text-xs">
                    <h4 class="font-extrabold text-sm text-amber-900">Esta mesa ya cuenta con {{ $existingOrders->count() }} comanda(s) activas</h4>
                    <p class="text-amber-800 mt-0.5">
                        Los platos que selecciones se enviarán a cocina como una nueva comanda independiente y sumarán a la cuenta unificada de la mesa.
                    </p>
                </div>
            </div>
            <div class="text-right whitespace-nowrap bg-white/80 px-3 py-1.5 rounded-xl border border-amber-200">
                <span class="text-[10px] uppercase font-bold text-amber-700 block">Subtotal Acumulado</span>
                <span class="font-black font-mono text-base text-amber-950">${{ number_format($accumulatedTotal, 2) }}</span>
            </div>
        </div>
    @endif

    <!-- Main Layout: 2 Columns (Dishes Catalog + Live Cart) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Left 2 Columns: Categories & Dishes Catalog -->
        <div class="lg:col-span-2 space-y-4">

            <!-- Category Pills Tabs -->
            <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-2 overflow-x-auto">
                <button @click="selectedCategory = null" type="button" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap" :class="selectedCategory === null ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                    🌟 Todo el Menú
                </button>
                <template x-for="cat in categories" :key="cat.id">
                    <button @click="selectedCategory = cat.id" type="button" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap flex items-center gap-1.5" :class="selectedCategory === cat.id ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                        <span x-text="cat.icon || '🍽️'"></span>
                        <span x-text="cat.name"></span>
                    </button>
                </template>
            </div>

            <!-- Dishes Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($categories as $category)
                    @foreach($category->dishes as $dish)
                        <div x-show="matchesCategory({{ $category->id }}) && matchesSearch('{{ addslashes($dish->name) }}')"
                             class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm hover:border-amber-400 hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                            {{ $category->icon }} {{ $category->name }}
                                        </span>
                                        <h3 class="font-extrabold text-sm text-slate-900 leading-snug mt-0.5">
                                            {{ $dish->name }}
                                        </h3>
                                    </div>
                                    <span class="text-base font-black text-slate-900 whitespace-nowrap">
                                        ${{ number_format($dish->price, 2) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ $dish->description ?: 'Especialidad de la casa.' }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                                <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                    ⏱️ ~{{ $dish->estimated_minutes }}m
                                </span>
                                <button type="button" @click="addToCart({{ json_encode($dish) }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition active:scale-95 cursor-pointer">
                                    <span>➕ Agregar</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>

        <!-- Right Column: Live Cart & Kitchen Submission -->
        <div class="bg-white rounded-2xl p-5 border-2 border-slate-300 shadow-lg sticky top-20 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xl">🧾</span>
                    <h2 class="font-black text-slate-900 text-base">Comanda Actual</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800" x-text="totalItemsCount + ' ítems'"></span>
            </div>

            <!-- Empty Cart Notice -->
            <div x-show="cart.length === 0" class="py-12 text-center text-slate-400">
                <span class="text-4xl">🛒</span>
                <p class="text-xs font-semibold mt-2">La comanda está vacía</p>
                <p class="text-[11px] text-slate-400">Selecciona platos de la izquierda para agregarlos al pedido.</p>
            </div>

            <!-- Cart Items List -->
            <div x-show="cart.length > 0" class="space-y-3 max-h-[380px] overflow-y-auto pr-1">
                <template x-for="(item, index) in cart" :key="item.dish_id">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-extrabold text-slate-900" x-text="item.name"></h4>
                                <div class="text-[11px] text-slate-500 font-mono" x-text="'$' + item.price.toFixed(2) + ' c/u'"></div>
                            </div>
                            <div class="text-right font-black text-slate-900" x-text="'$' + (item.price * item.quantity).toFixed(2)"></div>
                        </div>

                        <!-- Quantity control -->
                        <div class="flex items-center justify-between pt-1">
                            <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-lg p-0.5">
                                <button type="button" @click="decreaseQuantity(index)" class="w-6 h-6 rounded flex items-center justify-center font-black text-slate-600 hover:bg-slate-100">-</button>
                                <span class="font-bold text-xs px-2 text-slate-900" x-text="item.quantity"></span>
                                <button type="button" @click="increaseQuantity(index)" class="w-6 h-6 rounded flex items-center justify-center font-black text-slate-600 hover:bg-slate-100">+</button>
                            </div>
                            <button type="button" @click="removeItem(index)" class="text-rose-500 hover:text-rose-700 text-[11px] font-semibold">Eliminar</button>
                        </div>

                        <!-- Item Specific Kitchen Notes -->
                        <div>
                            <input type="text" x-model="item.notes" placeholder="Nota de cocina (ej: sin sal, término medio...)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] bg-white focus:outline-none focus:ring-1 focus:ring-amber-500">
                        </div>
                    </div>
                </template>
            </div>

            <!-- General Order Notes -->
            <div x-show="cart.length > 0" class="pt-2 border-t border-slate-100">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Notas generales de la comanda</label>
                <textarea x-model="notes" rows="2" placeholder="Ej. Traer entradas juntas, cliente con prisa..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none"></textarea>
            </div>

            <!-- Total Breakdown -->
            <div x-show="cart.length > 0" class="pt-2 border-t border-slate-200 space-y-1.5">
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Subtotal de esta comanda</span>
                    <span class="font-mono font-bold" x-text="'$' + total.toFixed(2)"></span>
                </div>
                <template x-if="accumulatedTotal > 0">
                    <div class="space-y-1 pt-1 border-t border-dashed border-slate-200">
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span>Subtotal anterior acumulado</span>
                            <span class="font-mono">${{ number_format($accumulatedTotal, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                            <span>Total sumado de la mesa</span>
                            <span class="font-mono" x-text="'$' + (total + accumulatedTotal).toFixed(2)"></span>
                        </div>
                    </div>
                </template>
                <div class="flex items-center justify-between text-base font-black text-slate-900 pt-1">
                    <span>Total a Enviar a Cocina</span>
                    <span class="font-mono text-xl text-amber-600" x-text="'$' + total.toFixed(2)"></span>
                </div>
            </div>

            <!-- Submit to Kitchen Form -->
            <form x-show="cart.length > 0" method="POST" action="{{ route('waiter.orders.store') }}" @submit="if(cart.length === 0) { event.preventDefault(); alert('Agrega al menos un plato a la comanda'); }">
                @csrf
                <input type="hidden" name="table_id" value="{{ $table->id }}">
                <input type="hidden" name="notes" :value="notes">

                <template x-for="(item, idx) in cart" :key="idx">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][dish_id]'" :value="item.dish_id">
                        <input type="hidden" :name="'items[' + idx + '][quantity]'" :value="item.quantity">
                        <input type="hidden" :name="'items[' + idx + '][notes]'" :value="item.notes">
                    </div>
                </template>

                <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-sm shadow-lg shadow-orange-500/20 active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>🚀 Enviar Comanda a Cocina</span>
                </button>
            </form>
        </div>

    </div>
</div>
@endsection
