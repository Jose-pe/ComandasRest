@extends('layouts.app', ['title' => 'Tomar Pedido - ' . $table->table_number])

@section('content')
<div x-data="{
    selectedCategory: null,
    search: '',
    notes: '',
    cart: [],
    showMobileCartModal: false,
    lastSyncTime: '',
    categories: {{ json_encode($categories) }},
    accumulatedTotal: {{ (float) ($accumulatedTotal ?? 0) }},

    init() {
        this.syncRealtime();
        setInterval(() => this.syncRealtime(), 3000);
    },

    async syncRealtime() {
        try {
            const res = await fetch('{{ route('waiter.api.live') }}');
            const data = await res.json();
            if (data.success) {
                this.lastSyncTime = new Date().toLocaleTimeString('es-ES');
                const currentTable = (data.tables || []).find(t => t.id === {{ $table->id }});
                if (currentTable) {
                    this.accumulatedTotal = parseFloat(currentTable.active_orders_total || 0);
                }
            }
        } catch (e) {}
    },

    addToCart(dish) {
        // Each dish unit is listed separately as 1x so each unit can have its own note and be managed/deleted as 1x plato
        this.cart.push({
            uid: Date.now() + '-' + Math.random().toString(36).substr(2, 5),
            dish_id: dish.id,
            name: dish.name,
            price: parseFloat(dish.price),
            quantity: 1,
            notes: ''
        });
    },

    getDishCountInCart(dishId) {
        return this.cart.filter(i => i.dish_id === dishId).length;
    },

    duplicateItem(index) {
        const src = this.cart[index];
        this.cart.splice(index + 1, 0, {
            uid: Date.now() + '-' + Math.random().toString(36).substr(2, 5),
            dish_id: src.dish_id,
            name: src.name,
            price: src.price,
            quantity: 1,
            notes: src.notes
        });
    },

    removeItem(index) {
        this.cart.splice(index, 1);
        if (this.cart.length === 0) {
            this.showMobileCartModal = false;
        }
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
}" class="space-y-4 sm:space-y-6 pb-20 lg:pb-0">

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('waiter.dashboard') }}" aria-label="Volver a mesas" class="touch-target p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition inline-flex items-center justify-center" title="Volver a mesas">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xl" aria-hidden="true">🪑</span>
                    <h1 class="fluid-heading font-black text-slate-900">
                        {{ $existingOrders->isNotEmpty() ? 'Aumentar Comanda' : 'Nueva Comanda' }} - {{ $table->table_number }}
                    </h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                    </span>
                </div>
                <p class="text-xs text-slate-500">Mozo: <strong class="text-slate-800">{{ auth()->user()->name }}</strong> &bull; Capacidad: {{ $table->capacity }} pers. &bull; Moneda: <strong>Soles (S/.)</strong></p>
            </div>
        </div>

        <!-- Search input -->
        <div class="w-full sm:w-72">
            <input type="search" x-model="search" placeholder="🔍 Buscar plato o bebida en la carta..." class="touch-target w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
        </div>
    </div>

    @if($existingOrders->isNotEmpty())
        <!-- Existing Orders Alert & Accumulated Total -->
        <div class="p-3.5 sm:p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="text-xl sm:text-2xl" aria-hidden="true">ℹ️</span>
                <div class="text-xs">
                    <h4 class="font-extrabold text-xs sm:text-sm text-amber-900">Mesa con {{ $existingOrders->count() }} comanda(s) activas</h4>
                    <p class="text-amber-800 mt-0.5 text-[11px] sm:text-xs">
                        Los platos seleccionados se enviarán como nueva comanda y sumarán a la cuenta unificada.
                    </p>
                </div>
            </div>
            <div class="text-right whitespace-nowrap bg-white/80 px-3 py-1.5 rounded-xl border border-amber-200 flex sm:block items-center justify-between">
                <span class="text-[10px] uppercase font-bold text-amber-700 block">Subtotal Acumulado</span>
                <span class="font-black font-mono text-sm sm:text-base text-amber-950" x-text="'S/. ' + accumulatedTotal.toFixed(2)">S/. {{ number_format($accumulatedTotal, 2) }}</span>
            </div>
        </div>
    @endif

    <!-- Main Layout: 2 Columns (Dishes Catalog + Live Cart) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Left 2 Columns: Categories & Dishes Catalog -->
        <div class="lg:col-span-2 space-y-4">

            <!-- Category Pills Tabs (Sticky on mobile for fast thumb switching) -->
            <div class="sticky top-16 z-20 bg-white/95 backdrop-blur-md p-2.5 sm:p-3 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-2 overflow-x-auto">
                <button @click="selectedCategory = null" type="button" class="touch-target px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap cursor-pointer" :class="selectedCategory === null ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                    🌟 Todo el Menú
                </button>
                <template x-for="cat in categories" :key="cat.id">
                    <button @click="selectedCategory = cat.id" type="button" class="touch-target px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap flex items-center gap-1.5 cursor-pointer" :class="selectedCategory === cat.id ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                        <span x-text="cat.icon || '🍽️'" aria-hidden="true"></span>
                        <span x-text="cat.name"></span>
                    </button>
                </template>
            </div>

            <!-- Dishes Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                @foreach($categories as $category)
                    @foreach($category->dishes as $dish)
                        <div x-show="matchesCategory({{ $category->id }}) && matchesSearch('{{ addslashes($dish->name) }}')"
                             class="bg-white rounded-2xl p-4 border-2 transition flex flex-col justify-between shadow-sm"
                             :class="getDishCountInCart({{ $dish->id }}) > 0 ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200 hover:border-amber-400'">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                            {{ $category->icon }} {{ $category->name }}
                                        </span>
                                        <h3 class="font-extrabold text-sm sm:text-base text-slate-900 leading-snug mt-0.5">
                                            {{ $dish->name }}
                                        </h3>
                                    </div>
                                    <span class="text-sm sm:text-base font-black text-emerald-700 font-mono whitespace-nowrap bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200">
                                        S/. {{ number_format($dish->price, 2) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ $dish->description ?: 'Especialidad de la casa.' }}
                                </p>
                            </div>

                            <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                        ⏱️ ~{{ $dish->estimated_minutes }}m
                                    </span>
                                    <template x-if="getDishCountInCart({{ $dish->id }}) > 0">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 font-black text-[10px]" x-text="getDishCountInCart({{ $dish->id }}) + ' en comanda'"></span>
                                    </template>
                                </div>
                                <button type="button" @click="addToCart({{ json_encode($dish) }})" class="touch-target inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-sm transition active:scale-95 cursor-pointer">
                                    <span>➕ Agregar 1x</span>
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

            <!-- Cart Items List (Each dish unit listed separately as 1x) -->
            <div x-show="cart.length > 0" class="space-y-2.5 max-h-[380px] overflow-y-auto pr-1">
                <template x-for="(item, index) in cart" :key="item.uid || index">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-amber-500 text-slate-950 font-black text-[11px]">1x</span>
                                <h4 class="font-extrabold text-slate-900" x-text="item.name"></h4>
                            </div>
                            <div class="text-right font-black text-slate-900 font-mono" x-text="'S/. ' + item.price.toFixed(2)"></div>
                        </div>

                        <!-- Actions per 1x dish unit -->
                        <div class="flex items-center justify-between pt-0.5">
                            <button type="button" @click="duplicateItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-amber-50 hover:border-amber-300 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                                + Agregar otro 1x igual
                            </button>
                            <button type="button" @click="removeItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-bold transition cursor-pointer">
                                🗑️ Quitar 1x
                            </button>
                        </div>

                        <!-- Item Specific Kitchen Notes -->
                        <div>
                            <input type="text" x-model="item.notes" placeholder="Nota individual para este 1x plato (ej: sin sal, término medio...)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] bg-white focus:outline-none focus:ring-1 focus:ring-amber-500">
                        </div>
                    </div>
                </template>
            </div>

            <!-- General Order Notes -->
            <div x-show="cart.length > 0" class="pt-2 border-t border-slate-100">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Notas generales de la comanda</label>
                <textarea x-model="notes" rows="2" placeholder="Ej. Traer entradas juntas, cliente con prisa..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none"></textarea>
            </div>

            <!-- Total Breakdown in Soles Peruanos (S/.) -->
            <div x-show="cart.length > 0" class="pt-2 border-t border-slate-200 space-y-1.5">
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Subtotal de esta comanda</span>
                    <span class="font-mono font-bold" x-text="'S/. ' + total.toFixed(2)"></span>
                </div>
                <template x-if="accumulatedTotal > 0">
                    <div class="space-y-1 pt-1 border-t border-dashed border-slate-200">
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span>Subtotal anterior acumulado</span>
                            <span class="font-mono" x-text="'S/. ' + accumulatedTotal.toFixed(2)">S/. {{ number_format($accumulatedTotal, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs font-bold text-amber-800">
                            <span>Total sumado de la mesa</span>
                            <span class="font-mono" x-text="'S/. ' + (total + accumulatedTotal).toFixed(2)"></span>
                        </div>
                    </div>
                </template>
                <div class="flex items-center justify-between text-base font-black text-slate-900 pt-1">
                    <span>Total a Enviar</span>
                    <span class="font-mono text-xl text-amber-600" x-text="'S/. ' + total.toFixed(2)"></span>
                </div>
            </div>

            <!-- Submit to Kitchen Form -->
            <form id="waiterOrderForm" x-show="cart.length > 0" method="POST" action="{{ route('waiter.orders.store') }}" @submit="if(cart.length === 0) { event.preventDefault(); alert('Agrega al menos un plato a la comanda'); }">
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

                <button type="submit" class="touch-target w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-sm shadow-lg shadow-orange-500/20 active:scale-98 transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>🚀 Enviar Comanda a Cocina / Bar</span>
                </button>
            </form>
        </div>

    </div>

    <!-- MOBILE FLOATING COMANDA BAR (Appears on smartphones when cart has dishes so waiter doesn't need to scroll down) -->
    <div x-show="cart.length > 0" x-cloak class="lg:hidden fixed bottom-16 inset-x-3 z-30">
        <div class="bg-slate-900 text-white p-3 rounded-2xl shadow-2xl border-2 border-amber-400 flex items-center justify-between gap-2">
            <button type="button" @click="showMobileCartModal = true" class="flex-1 text-left flex items-center gap-2.5 cursor-pointer">
                <span class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 font-black text-sm flex items-center justify-center shrink-0" x-text="totalItemsCount"></span>
                <div>
                    <div class="text-xs font-black text-amber-300 flex items-center gap-1">
                        <span>Ver / Notas de Platos</span>
                        <span>🔼</span>
                    </div>
                    <div class="text-sm font-black font-mono text-white" x-text="'Total: S/. ' + total.toFixed(2)"></div>
                </div>
            </button>
            <button type="button" @click="document.getElementById('waiterOrderForm').requestSubmit()" class="touch-target px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-xs shadow-md shrink-0 cursor-pointer">
                🚀 Enviar
            </button>
        </div>
    </div>

    <!-- MOBILE SLIDE-UP SHEET FOR EDITING 1X DISHES & NOTES ON SMARTPHONES -->
    <div x-show="showMobileCartModal" x-cloak class="lg:hidden fixed inset-0 z-50 flex items-end justify-center bg-slate-900/70 backdrop-blur-xs">
        <div @click.outside="showMobileCartModal = false" class="bg-white w-full max-h-[85dvh] rounded-t-3xl p-5 shadow-2xl flex flex-col justify-between overflow-y-auto space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>🧾</span> Comanda Actual ({{ $table->table_number }})
                    </h3>
                    <p class="text-[11px] text-slate-500">Cada plato se lista por separado (1x)</p>
                </div>
                <button type="button" @click="showMobileCartModal = false" class="touch-target px-3 py-1 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs">
                    Cerrar ✕
                </button>
            </div>

            <div class="space-y-2.5 overflow-y-auto max-h-[50dvh] pr-1">
                <template x-for="(item, index) in cart" :key="'mob-' + (item.uid || index)">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="font-extrabold text-slate-900 flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-amber-500 text-slate-950 font-black text-[10px]">1x</span>
                                <span x-text="item.name"></span>
                            </div>
                            <span class="font-mono font-black text-slate-900" x-text="'S/. ' + item.price.toFixed(2)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" @click="duplicateItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">
                                + Otro 1x igual
                            </button>
                            <button type="button" @click="removeItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 font-bold text-[11px]">
                                🗑️ Quitar 1x
                            </button>
                        </div>
                        <input type="text" x-model="item.notes" placeholder="Nota para este 1x plato (ej: sin ají, helada...)" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-slate-200 space-y-3">
                <input type="text" x-model="notes" placeholder="Nota general de la comanda..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs">
                <div class="flex items-center justify-between font-black text-base text-slate-900">
                    <span>Total Comanda:</span>
                    <span class="font-mono text-amber-600 text-xl" x-text="'S/. ' + total.toFixed(2)"></span>
                </div>
                <button type="button" @click="showMobileCartModal = false; document.getElementById('waiterOrderForm').requestSubmit()" class="touch-target w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-sm shadow-lg flex items-center justify-center gap-2">
                    <span>🚀 Confirmar y Enviar a Cocina / Bar</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
