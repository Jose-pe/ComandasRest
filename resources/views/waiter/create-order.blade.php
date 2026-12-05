@extends('layouts.app', ['title' => 'Tomar Pedido - ' . $table->table_number])

@section('content')
@php
    $categoryTabs = $categories->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'icon' => $c->icon ?: '🍽️',
        'destination' => $c->destination ?: \App\Models\Category::detectDestinationFromName($c->name),
        'dish_count' => $c->dishes->count(),
    ])->values();
    $totalAvailableDishes = $categories->sum(fn ($c) => $c->dishes->count());
@endphp

<div x-data="{
    selectedCategory: null,
    showCategorySheet: false,
    search: '',
    notes: '',
    cart: [],
    dishCounts: {},
    categoryCartCounts: {},
    showMobileCartModal: false,
    isSyncing: false,
    categories: @js($categoryTabs),
    totalAvailableDishes: {{ (int) $totalAvailableDishes }},
    accumulatedTotal: {{ (float) ($accumulatedTotal ?? 0) }},

    init() {
        const poll = () => {
            if (!document.hidden) this.syncRealtime();
        };
        setInterval(poll, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.syncRealtime();
        });

        this.$nextTick(() => this.initCategoryScrollFades());
    },

    initCategoryScrollFades() {
        const scroller = this.$refs.categoryScroller;
        if (!scroller) return;
        if (typeof CSS !== 'undefined' && CSS.supports && CSS.supports('animation-timeline', 'scroll()')) {
            return;
        }
        const first = scroller.firstElementChild;
        const last = scroller.lastElementChild;
        if (!first || !last || first === last) return;

        const observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                const isOverflowing = entry.intersectionRatio < 1;
                if (entry.target === first) {
                    scroller.classList.toggle('more-start', isOverflowing);
                }
                if (entry.target === last) {
                    scroller.classList.toggle('more-end', isOverflowing);
                }
            }
        }, { root: scroller, threshold: 1, rootMargin: '2px' });

        observer.observe(first);
        observer.observe(last);
    },

    selectCategory(catId, fromSheet = false) {
        this.selectedCategory = catId;
        this.showCategorySheet = false;

        this.$nextTick(() => {
            const scroller = this.$refs.categoryScroller;
            if (scroller) {
                const targetKey = catId === null ? 'all' : String(catId);
                const btn = scroller.querySelector('[data-cat-tab=&quot;' + targetKey + '&quot;]');
                if (btn) {
                    try {
                        btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center', container: 'nearest' });
                    } catch (e) {
                        btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    }
                }
            }
            if (fromSheet && this.$refs.dishesAnchor) {
                this.$refs.dishesAnchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    },

    get activeCategoryObj() {
        if (this.selectedCategory === null) return null;
        return this.categories.find(c => c.id === this.selectedCategory) || null;
    },

    getCategoryCartCount(catId) {
        return this.categoryCartCounts[catId] || 0;
    },

    async syncRealtime() {
        if (this.isSyncing) return;
        this.isSyncing = true;
        try {
            const res = await fetch('{{ route('waiter.api.live', ['compact' => 1, 'table_id' => $table->id]) }}', { cache: 'no-store' });
            const data = await res.json();
            if (data.success && typeof data.table_total !== 'undefined') {
                this.accumulatedTotal = parseFloat(data.table_total || 0);
            }
        } catch (e) {
        } finally {
            this.isSyncing = false;
        }
    },

    addToCart(id, name, price, categoryId = null) {
        // Each dish unit is listed separately as 1x so each unit can have its own note and be managed/deleted as 1x plato
        this.cart.push({
            uid: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
            dish_id: id,
            category_id: categoryId,
            name: name,
            price: parseFloat(price),
            quantity: 1,
            notes: ''
        });
        this.dishCounts[id] = (this.dishCounts[id] || 0) + 1;
        if (categoryId !== null) {
            this.categoryCartCounts[categoryId] = (this.categoryCartCounts[categoryId] || 0) + 1;
        }
    },

    getDishCountInCart(dishId) {
        return this.dishCounts[dishId] || 0;
    },

    duplicateItem(index) {
        const src = this.cart[index];
        this.cart.splice(index + 1, 0, {
            uid: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
            dish_id: src.dish_id,
            category_id: src.category_id,
            name: src.name,
            price: src.price,
            quantity: 1,
            notes: src.notes
        });
        this.dishCounts[src.dish_id] = (this.dishCounts[src.dish_id] || 0) + 1;
        if (src.category_id !== null && typeof src.category_id !== 'undefined') {
            this.categoryCartCounts[src.category_id] = (this.categoryCartCounts[src.category_id] || 0) + 1;
        }
    },

    removeItem(index) {
        const removed = this.cart[index];
        this.cart.splice(index, 1);
        if (removed && this.dishCounts[removed.dish_id]) {
            this.dishCounts[removed.dish_id] = Math.max(0, this.dishCounts[removed.dish_id] - 1);
        }
        if (removed && removed.category_id !== null && typeof removed.category_id !== 'undefined' && this.categoryCartCounts[removed.category_id]) {
            this.categoryCartCounts[removed.category_id] = Math.max(0, this.categoryCartCounts[removed.category_id] - 1);
        }
        if (this.cart.length === 0) {
            this.showMobileCartModal = false;
        }
    },

    get total() {
        return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },

    get totalItemsCount() {
        return this.cart.length;
    },

    get normalizedSearch() {
        return this.search.trim().toLowerCase();
    },

    matchesCategory(dishCatId) {
        return this.selectedCategory === null || this.selectedCategory === dishCatId;
    },

    matchesSearch(lowerDishName) {
        const q = this.normalizedSearch;
        return !q || lowerDishName.includes(q);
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

            <!-- Enhanced Sticky Category Selector (Horizontal Snap Strip + 1-Tap Visual Grid Sheet for Mobile & Tablets) -->
            <div class="sticky top-16 z-20 bg-white p-2 sm:p-2.5 rounded-2xl shadow-sm border border-slate-200 space-y-2">
                <div class="flex items-center gap-2">
                    <!-- Horizontal Smooth-Snapping Category Tabs with Dynamic Edge Fades -->
                    <div x-ref="categoryScroller"
                         role="group"
                         aria-label="Categorías de platos"
                         class="category-tabs-scroller flex-1 min-w-0 py-0.5">
                        <button data-no-spinner="1"
                                data-cat-tab="all"
                                @click="selectCategory(null)"
                                :aria-pressed="(selectedCategory === null).toString()"
                                type="button"
                                class="category-tab-pill touch-target inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition whitespace-nowrap cursor-pointer border"
                                :class="selectedCategory === null ? 'bg-slate-900 text-amber-300 border-slate-900 shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                            <span class="text-base leading-none" aria-hidden="true">🌟</span>
                            <span>Todo</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black tabular-nums"
                                  :class="selectedCategory === null ? 'bg-amber-400/20 text-amber-200' : 'bg-slate-200/80 text-slate-600'"
                                  x-text="totalAvailableDishes"></span>
                        </button>

                        <template x-for="cat in categories" :key="cat.id">
                            <button data-no-spinner="1"
                                    :data-cat-tab="String(cat.id)"
                                    @click="selectCategory(cat.id)"
                                    :aria-pressed="(selectedCategory === cat.id).toString()"
                                    type="button"
                                    class="category-tab-pill touch-target inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition whitespace-nowrap cursor-pointer border"
                                    :class="selectedCategory === cat.id ? (cat.destination === 'bar' ? 'bg-cyan-950 text-cyan-200 border-cyan-900 shadow-sm' : 'bg-slate-900 text-amber-300 border-slate-900 shadow-sm') : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                                <span class="text-base sm:text-lg leading-none" x-text="cat.icon || '🍽️'" aria-hidden="true"></span>
                                <span x-text="cat.name"></span>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black tabular-nums"
                                      :class="selectedCategory === cat.id ? 'bg-white/15 text-white' : 'bg-slate-200/80 text-slate-600'"
                                      x-text="cat.dish_count"></span>
                                <template x-if="getCategoryCartCount(cat.id) > 0">
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-slate-950 tabular-nums"
                                          x-text="'+' + getCategoryCartCount(cat.id)"></span>
                                </template>
                            </button>
                        </template>
                    </div>

                    <!-- 1-Tap Visual Category Grid Button (Fast jump on Phones & Tablets) -->
                    <button type="button"
                            data-no-spinner="1"
                            @click="showCategorySheet = true"
                            aria-label="Ver todas las categorías en cuadrícula"
                            :aria-expanded="showCategorySheet.toString()"
                            class="touch-target shrink-0 inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-black text-xs transition cursor-pointer shadow-xs"
                            title="Ver todas las categorías">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                        </svg>
                        <span class="hidden min-[380px]:inline">Categorías</span>
                    </button>
                </div>

                <!-- Compact Active Category Context Bar -->
                <div class="flex items-center justify-between gap-2 px-1 pt-1 border-t border-slate-100 text-[11px] sm:text-xs">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="font-bold text-slate-400">Viendo:</span>
                        <template x-if="activeCategoryObj">
                            <span class="inline-flex items-center gap-1.5 font-black text-slate-900 truncate">
                                <span x-text="activeCategoryObj.icon" aria-hidden="true"></span>
                                <span class="truncate" x-text="activeCategoryObj.name"></span>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold shrink-0"
                                      :class="activeCategoryObj.destination === 'bar' ? 'bg-cyan-100 text-cyan-800' : 'bg-orange-100 text-orange-800'"
                                      x-text="activeCategoryObj.destination === 'bar' ? '🍹 Bar' : '🍳 Cocina'"></span>
                                <span class="text-slate-500 font-semibold shrink-0" x-text="'(' + activeCategoryObj.dish_count + ')'"></span>
                            </span>
                        </template>
                        <template x-if="!activeCategoryObj">
                            <span class="font-black text-slate-800 truncate">
                                🌟 Todo el Menú (<span x-text="categories.length"></span> categorías &bull; <span x-text="totalAvailableDishes"></span> platos)
                            </span>
                        </template>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button x-show="selectedCategory !== null || search.trim() !== ''"
                                x-cloak
                                type="button"
                                data-no-spinner="1"
                                @click="selectCategory(null); search = '';"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                            ✕ Ver todo
                        </button>
                    </div>
                </div>
            </div>

            <!-- Dishes Catalog Grouped by Category for Clear Mobile & Tablet Browsing -->
            <div x-ref="dishesAnchor" class="space-y-5 scroll-mt-36">
                @php $dishRenderIndex = 0; @endphp
                @foreach($categories as $category)
                    @if($category->dishes->isNotEmpty())
                        @php
                            $catDest = $category->destination ?: \App\Models\Category::detectDestinationFromName($category->name);
                            $catDishesLower = $category->dishes->map(fn ($d) => mb_strtolower($d->name, 'UTF-8'))->values();
                        @endphp
                        <section x-show="matchesCategory({{ $category->id }}) && (!normalizedSearch || @js($catDishesLower).some(n => n.includes(normalizedSearch)))"
                                 class="space-y-3">
                            <!-- Category Section Banner (Shown when browsing 'Todo el Menú' so waiters never lose orientation) -->
                            <div x-show="selectedCategory === null"
                                 class="flex items-center justify-between gap-2 px-3.5 py-2 rounded-xl border {{ $catDest === 'bar' ? 'bg-cyan-50/70 border-cyan-200/80' : 'bg-slate-50 border-slate-200/90' }}">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-lg sm:text-xl leading-none" aria-hidden="true">{{ $category->icon ?: '🍽️' }}</span>
                                    <h2 class="font-black text-sm sm:text-base text-slate-900 truncate">{{ $category->name }}</h2>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $catDest === 'bar' ? 'bg-cyan-100 text-cyan-800' : 'bg-orange-100 text-orange-800' }}">
                                        {{ $catDest === 'bar' ? '🍹 Bar' : '🍳 Cocina' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="text-[11px] font-bold text-slate-500 tabular-nums">{{ $category->dishes->count() }} {{ $category->dishes->count() === 1 ? 'plato' : 'platos' }}</span>
                                    <button type="button"
                                            data-no-spinner="1"
                                            @click="selectCategory({{ $category->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-extrabold transition cursor-pointer">
                                        Solo esta &rarr;
                                    </button>
                                </div>
                            </div>

                            <!-- Dishes Grid (1 col small phone, 2 cols tablet & desktop) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                @foreach($category->dishes as $dish)
                                    @php
                                        $isBelowFoldDish = $dishRenderIndex >= 6;
                                        $dishRenderIndex++;
                                        $dishLowerName = mb_strtolower($dish->name, 'UTF-8');
                                    @endphp
                                    <div x-show="matchesSearch(@js($dishLowerName))"
                                         class="contained-card {{ $isBelowFoldDish ? 'deferred-dish-card' : '' }} bg-white rounded-2xl p-4 border-2 transition flex flex-col justify-between shadow-sm"
                                         :class="getDishCountInCart({{ $dish->id }}) > 0 ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200 hover:border-amber-400'">
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                        {{ $category->icon }} {{ $category->name }}
                                                    </span>
                                                    <h3 class="font-extrabold text-sm sm:text-base text-slate-900 leading-snug mt-0.5">
                                                        {{ $dish->name }}
                                                    </h3>
                                                </div>
                                                <span class="text-sm sm:text-base font-black text-emerald-700 font-mono whitespace-nowrap bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200 shrink-0">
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
                                            <button type="button" data-no-spinner="1" @click="addToCart({{ $dish->id }}, @js($dish->name), {{ (float) $dish->price }}, {{ $category->id }})" class="touch-target inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-sm transition active:scale-95 cursor-pointer">
                                                <span>➕ Agregar 1x</span>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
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
                            <button type="button" data-no-spinner="1" @click="duplicateItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-amber-50 hover:border-amber-300 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                                + Agregar otro 1x igual
                            </button>
                            <button type="button" data-no-spinner="1" @click="removeItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-bold transition cursor-pointer">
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
            <button type="button" data-no-spinner="1" @click="showMobileCartModal = true" class="flex-1 text-left flex items-center gap-2.5 cursor-pointer">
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
    <div x-show="showMobileCartModal" x-cloak class="lg:hidden fixed inset-0 z-50 flex items-end justify-center bg-slate-900/70">
        <div @click.outside="showMobileCartModal = false" class="bg-white w-full max-h-[85dvh] rounded-t-3xl p-5 shadow-2xl flex flex-col justify-between overflow-y-auto space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>🧾</span> Comanda Actual ({{ $table->table_number }})
                    </h3>
                    <p class="text-[11px] text-slate-500">Cada plato se lista por separado (1x)</p>
                </div>
                <button type="button" data-no-spinner="1" @click="showMobileCartModal = false" class="touch-target px-3 py-1 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs">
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
                            <button type="button" data-no-spinner="1" @click="duplicateItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">
                                + Otro 1x igual
                            </button>
                            <button type="button" data-no-spinner="1" @click="removeItem(index)" class="touch-target px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 font-bold text-[11px]">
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

    <!-- 1-TAP VISUAL CATEGORY GRID SHEET (Ergonomic Category Selector for Mobile & Tablets) -->
    <div x-show="showCategorySheet"
         x-cloak
         @keydown.escape.window="showCategorySheet = false"
         role="dialog"
         aria-modal="true"
         aria-label="Seleccionar categoría de platos"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-900/70">
        <div @click.outside="showCategorySheet = false"
             class="bg-white w-full sm:max-w-2xl max-h-[82dvh] rounded-t-3xl sm:rounded-3xl p-4 sm:p-6 shadow-2xl flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3 shrink-0">
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                        <span aria-hidden="true">📋</span> Categorías de la Carta
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-500">
                        Toca una categoría para filtrar los platos al instante
                    </p>
                </div>
                <button type="button"
                        data-no-spinner="1"
                        @click="showCategorySheet = false"
                        aria-label="Cerrar selector de categorías"
                        class="touch-target px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">
                    Cerrar ✕
                </button>
            </div>

            <div class="overflow-y-auto pr-0.5 pb-2">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 sm:gap-3">
                    <!-- All Menu Card -->
                    <button type="button"
                            data-no-spinner="1"
                            @click="selectCategory(null, true)"
                            class="touch-target relative text-left p-3.5 rounded-2xl border-2 transition flex flex-col justify-between gap-2 cursor-pointer"
                            :class="selectedCategory === null ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-amber-400/50 shadow-md' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200'">
                        <div class="flex items-start justify-between gap-1">
                            <span class="text-2xl sm:text-3xl leading-none" aria-hidden="true">🌟</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black tabular-nums"
                                  :class="selectedCategory === null ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'"
                                  x-text="totalAvailableDishes + ' platos'"></span>
                        </div>
                        <div>
                            <div class="font-black text-xs sm:text-sm leading-tight">Todo el Menú</div>
                            <div class="text-[10px] mt-0.5 font-semibold"
                                 :class="selectedCategory === null ? 'text-slate-300' : 'text-slate-500'"
                                 x-text="categories.length + ' categorías'"></div>
                        </div>
                    </button>

                    <!-- Individual Category Cards -->
                    <template x-for="cat in categories" :key="'sheet-' + cat.id">
                        <button type="button"
                                data-no-spinner="1"
                                @click="selectCategory(cat.id, true)"
                                class="touch-target relative text-left p-3.5 rounded-2xl border-2 transition flex flex-col justify-between gap-2 cursor-pointer"
                                :class="selectedCategory === cat.id
                                    ? (cat.destination === 'bar' ? 'bg-cyan-950 text-white border-cyan-500 ring-2 ring-cyan-300/50 shadow-md' : 'bg-slate-900 text-white border-amber-400 ring-2 ring-amber-300/50 shadow-md')
                                    : 'bg-white hover:bg-amber-50/50 text-slate-800 border-slate-200 hover:border-amber-300'">
                            <div class="flex items-start justify-between gap-1">
                                <span class="text-2xl sm:text-3xl leading-none" x-text="cat.icon || '🍽️'" aria-hidden="true"></span>
                                <div class="flex flex-col items-end gap-1">
                                    <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase tracking-wide"
                                          :class="selectedCategory === cat.id
                                              ? 'bg-white/15 text-white'
                                              : (cat.destination === 'bar' ? 'bg-cyan-100 text-cyan-800' : 'bg-orange-100 text-orange-800')"
                                          x-text="cat.destination === 'bar' ? '🍹 Bar' : '🍳 Cocina'"></span>
                                    <template x-if="getCategoryCartCount(cat.id) > 0">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-slate-950 tabular-nums"
                                              x-text="'+' + getCategoryCartCount(cat.id) + ' pedido'"></span>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <div class="font-black text-xs sm:text-sm leading-tight" x-text="cat.name"></div>
                                <div class="text-[10px] mt-0.5 font-semibold tabular-nums"
                                     :class="selectedCategory === cat.id ? 'text-slate-300' : 'text-slate-500'"
                                     x-text="cat.dish_count + (cat.dish_count === 1 ? ' plato' : ' platos')"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
