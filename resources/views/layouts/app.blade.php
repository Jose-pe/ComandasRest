<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ComandasRest' }} - Sistema de Comandas y Gestión de Restaurante</title>

    <!-- Non-blocking Google Fonts (renders immediately with system-ui, swaps when ready) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet"></noscript>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @auth
        @if(auth()->user()->isWaiter())
            <script type="speculationrules">
            {
                "prefetch": [{
                    "tag": "waiter-nav-prefetch",
                    "where": {
                        "and": [
                            { "or": [
                                { "href_matches": "/mozo" },
                                { "href_matches": "/mozo/*" }
                            ]},
                            { "not": { "href_matches": "/logout" } },
                            { "not": { "href_matches": "/logout/*" } },
                            { "not": { "href_matches": "/mozo/api/*" } }
                        ]
                    },
                    "eagerness": "conservative"
                }]
            }
            </script>
        @endif
    @endauth

    <style>
        :root {
            --target-size: 24px;
        }
        @media (pointer: coarse) {
            :root {
                --target-size: 44px;
            }
        }
        html {
            scroll-padding-top: 4.5rem;
            scroll-padding-bottom: calc(5rem + env(safe-area-inset-bottom, 0px));
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-block-size: 100dvh;
            overflow-wrap: break-word;
        }
        h1, h2, h3 {
            text-wrap: balance;
        }
        p, li {
            text-wrap: pretty;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        .touch-target {
            min-block-size: var(--target-size);
            min-inline-size: var(--target-size);
        }
        .mobile-bottom-nav {
            padding-bottom: max(0.5rem, env(safe-area-inset-bottom, 0px));
            padding-left: max(0.75rem, env(safe-area-inset-left, 0px));
            padding-right: max(0.75rem, env(safe-area-inset-right, 0px));
        }
        .waiter-cards-container {
            container: waiter-cards / inline-size;
        }
        .fluid-heading {
            font-size: clamp(1.1rem, 0.9rem + 1.15vw, 1.65rem);
            line-height: 1.25;
        }
        img, video {
            max-inline-size: 100%;
            block-size: auto;
        }
        :where(a, code) {
            overflow-wrap: anywhere;
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800 antialiased selection:bg-amber-500 selection:text-white"
      x-data="{
          mobileMenuOpen: false,
          peruTime: '{{ now()->format('H:i:s') }}',
          peruDate: '{{ now()->format('d/m/Y') }}',
          initPeruClock() {
              const timeFmt = new Intl.DateTimeFormat('es-PE', {
                  timeZone: 'America/Lima',
                  hour: '2-digit',
                  minute: '2-digit',
                  second: '2-digit',
                  hour12: false
              });
              const dateFmt = new Intl.DateTimeFormat('es-PE', {
                  timeZone: 'America/Lima',
                  day: '2-digit',
                  month: '2-digit',
                  year: 'numeric'
              });
              const update = () => {
                  if (document.hidden) return;
                  const now = new Date();
                  this.peruTime = timeFmt.format(now);
                  this.peruDate = dateFmt.format(now);
              };
              update();
              setInterval(update, 1000);
              document.addEventListener('visibilitychange', () => {
                  if (!document.hidden) update();
              });
          }
      }"
      x-init="initPeruClock()">

    @php
        $isWideLayout = auth()->check() && (
            auth()->user()->isAdmin() ||
            auth()->user()->isCook() ||
            auth()->user()->isBartender() ||
            auth()->user()->isCashier() ||
            request()->routeIs('kitchen.*') ||
            request()->routeIs('bar.*') ||
            request()->routeIs('cashier.*')
        );
        $containerWidthClass = $isWideLayout
            ? 'w-[95%] sm:w-[92%] lg:w-[90%] max-w-[95%] sm:max-w-[92%] lg:max-w-[90%] mx-auto'
            : 'max-w-7xl mx-auto px-3 sm:px-6 lg:px-8';
    @endphp

    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 text-white shadow-lg border-b border-slate-800 sticky top-0 z-40">
        <div class="{{ $containerWidthClass }}">
            <div class="flex items-center justify-between gap-2 min-h-16 py-2">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <a href="/" class="flex items-center gap-2 sm:gap-2.5 group shrink-0">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-400 flex items-center justify-center text-white shadow-md group-hover:scale-105 transition-transform">
                            <span class="text-lg sm:text-xl" aria-hidden="true">🍽️</span>
                        </div>
                        <div class="min-w-0">
                            <span class="font-extrabold text-base sm:text-lg tracking-tight bg-gradient-to-r from-white via-slate-100 to-amber-300 bg-clip-text text-transparent block leading-tight">
                                Comandas<span class="text-amber-400">Rest</span>
                            </span>
                            <span class="hidden min-[360px]:block text-[9px] sm:text-[10px] uppercase tracking-wider text-slate-400 font-semibold">
                                Gestión Gastronómica
                            </span>
                        </div>
                    </a>

                    <!-- Main Navigation Links based on Role (Desktop) -->
                    @auth
                    <nav aria-label="Navegación principal" class="hidden xl:flex flex-wrap items-center gap-1 ml-4">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                📊 Dashboard
                            </a>
                            <a href="{{ route('admin.dishes.index') }}" @if(request()->routeIs('admin.dishes.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.dishes.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                📋 Carta
                            </a>
                            <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.categories.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🏷️ Categorías
                            </a>
                            <a href="{{ route('admin.tables.index') }}" @if(request()->routeIs('admin.tables.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.tables.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🪑 Mesas & Reservas
                            </a>
                            <a href="{{ route('admin.staff.index') }}" @if(request()->routeIs('admin.staff.*') || request()->routeIs('admin.waiters.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ (request()->routeIs('admin.staff.*') || request()->routeIs('admin.waiters.*')) ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                👥 Personal
                            </a>
                            <a href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.orders.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🧾 Comandas
                            </a>
                            <a href="{{ route('cashier.index') }}" @if(request()->routeIs('cashier.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-teal-400 hover:bg-slate-800/60 transition {{ request()->routeIs('cashier.*') ? 'bg-slate-800 ring-1 ring-teal-400/50' : '' }}">
                                💰 Caja
                            </a>
                            <a href="{{ route('admin.cancellations.index') }}" @if(request()->routeIs('admin.cancellations.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.cancellations.*') ? 'bg-slate-800 text-rose-400 ring-1 ring-rose-400/50' : 'text-rose-300 hover:text-white hover:bg-slate-800/60' }}">
                                🚨 Eliminaciones
                            </a>
                            <a href="{{ route('admin.activity.index') }}" @if(request()->routeIs('admin.activity.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.activity.*') ? 'bg-slate-800 text-purple-300 ring-1 ring-purple-400/50' : 'text-purple-300 hover:text-white hover:bg-slate-800/60' }}">
                                🛡️ Bitácora
                            </a>
                            <a href="{{ route('admin.settings.kitchen') }}" @if(request()->routeIs('admin.settings.kitchen')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.settings.kitchen') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                ⏱️ Semáforo
                            </a>
                            <a href="{{ route('waiter.dashboard') }}" @if(request()->routeIs('waiter.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-400 hover:bg-slate-800/60 transition {{ request()->routeIs('waiter.*') ? 'bg-slate-800 ring-1 ring-emerald-400/50' : '' }}">
                                📱 Salón
                            </a>
                            <a href="{{ route('kitchen.index') }}" @if(request()->routeIs('kitchen.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-orange-400 hover:bg-slate-800/60 transition {{ request()->routeIs('kitchen.*') ? 'bg-slate-800 ring-1 ring-orange-400/50' : '' }}">
                                👨‍🍳 Cocina
                            </a>
                            <a href="{{ route('bar.index') }}" @if(request()->routeIs('bar.*')) aria-current="page" @endif class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-cyan-400 hover:bg-slate-800/60 transition {{ request()->routeIs('bar.*') ? 'bg-slate-800 ring-1 ring-cyan-400/50' : '' }}">
                                🍹 Bar
                            </a>
                        @elseif(auth()->user()->isWaiter())
                            <a href="{{ route('waiter.dashboard') }}" @if(request()->routeIs('waiter.dashboard')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('waiter.dashboard') ? 'bg-emerald-600/30 text-emerald-300 border border-emerald-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                🪑 Salón & Mesas
                            </a>
                            <a href="{{ route('waiter.my-orders') }}" @if(request()->routeIs('waiter.my-orders')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('waiter.my-orders') ? 'bg-emerald-600/30 text-emerald-300 border border-emerald-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                📋 Mis Comandas
                            </a>
                        @elseif(auth()->user()->isCook())
                            <a href="{{ route('kitchen.index') }}" @if(request()->routeIs('kitchen.*')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('kitchen.*') ? 'bg-orange-500/20 text-orange-300 border border-orange-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                👨‍🍳 Monitor de Cocina (KDS)
                            </a>
                        @elseif(auth()->user()->isBartender())
                            <a href="{{ route('bar.index') }}" @if(request()->routeIs('bar.*')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('bar.*') ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                🍹 Monitor de Bar (Bebidas)
                            </a>
                        @elseif(auth()->user()->isCashier())
                            <a href="{{ route('cashier.index') }}" @if(request()->routeIs('cashier.index')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('cashier.index') ? 'bg-teal-500/20 text-teal-300 border border-teal-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                💰 Módulo de Caja & Reporte Diario
                            </a>
                            <a href="{{ route('cashier.tips') }}" @if(request()->routeIs('cashier.tips')) aria-current="page" @endif class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('cashier.tips') ? 'bg-purple-500/20 text-purple-300 border border-purple-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                🎁 Ingresos por Propinas
                            </a>
                        @endif
                    </nav>
                    @endauth
                </div>

                <!-- Right Side: User profile & Logout -->
                <div class="flex items-center gap-2.5 sm:gap-3">
                    @auth
                        <!-- Role Badge -->
                        <div class="hidden sm:flex items-center gap-2">
                            @if(auth()->user()->isAdmin())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-purple-500/20 text-purple-300 border border-purple-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-purple-400"></span> Administrador
                                </span>
                            @elseif(auth()->user()->isWaiter())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Mozo
                                </span>
                            @elseif(auth()->user()->isCook())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span> Cocina
                                </span>
                            @elseif(auth()->user()->isBartender())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span> Bar
                                </span>
                            @elseif(auth()->user()->isCashier())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-teal-500/20 text-teal-300 border border-teal-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-teal-400"></span> Cajero
                                </span>
                            @endif
                        </div>

                        <!-- User Name & Logout -->
                        <div class="flex items-center gap-2.5 pl-2 border-l border-slate-700">
                            <span class="text-xs font-semibold text-slate-200 hidden md:inline">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" title="Cerrar Sesión" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-300 hover:text-rose-400 bg-slate-800 hover:bg-slate-800/80 border border-slate-700 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                    <span class="hidden sm:inline">Salir</span>
                                </button>
                            </form>
                        </div>

                        <!-- Mobile Menu Button -->
                        <button @click="mobileMenuOpen = !mobileMenuOpen"
                                :aria-expanded="mobileMenuOpen.toString()"
                                aria-controls="mobile-nav-drawer"
                                aria-label="Abrir menú de navegación"
                                data-no-spinner="1"
                                type="button"
                                class="touch-target xl:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 inline-flex items-center justify-center cursor-pointer">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="touch-target px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-900 font-bold text-sm transition inline-flex items-center">
                            Iniciar Sesión
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- Mobile / Tablet Navigation Drawer -->
        @auth
        <div id="mobile-nav-drawer" x-show="mobileMenuOpen" x-cloak @click.outside="mobileMenuOpen = false" class="xl:hidden bg-slate-900 border-t border-slate-800 px-4 py-3 max-h-[calc(100dvh-4.5rem)] overflow-y-auto shadow-2xl">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">📊 Dashboard</a>
                    <a href="{{ route('admin.dishes.index') }}" @if(request()->routeIs('admin.dishes.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.dishes.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">📋 Carta / Menú</a>
                    <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.categories.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">🏷️ Categorías</a>
                    <a href="{{ route('admin.tables.index') }}" @if(request()->routeIs('admin.tables.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.tables.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">🪑 Mesas & Reservas</a>
                    <a href="{{ route('admin.staff.index') }}" @if(request()->routeIs('admin.staff.*') || request()->routeIs('admin.waiters.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ (request()->routeIs('admin.staff.*') || request()->routeIs('admin.waiters.*')) ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">👥 Personal (Roles)</a>
                    <a href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.orders.*') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">🧾 Comandas</a>
                    <a href="{{ route('cashier.index') }}" @if(request()->routeIs('cashier.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('cashier.*') ? 'bg-slate-800 text-teal-300 ring-1 ring-teal-400/50' : 'text-teal-300 hover:bg-slate-800' }}">💰 Caja & Reporte Diario</a>
                    <a href="{{ route('admin.cancellations.index') }}" @if(request()->routeIs('admin.cancellations.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.cancellations.*') ? 'bg-slate-800 text-rose-400 ring-1 ring-rose-400/50' : 'text-rose-300 hover:bg-slate-800' }}">🚨 Eliminaciones</a>
                    <a href="{{ route('admin.activity.index') }}" @if(request()->routeIs('admin.activity.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.activity.*') ? 'bg-slate-800 text-purple-300 ring-1 ring-purple-400/50' : 'text-purple-300 hover:bg-slate-800' }}">🛡️ Bitácora de Actividad</a>
                    <a href="{{ route('admin.settings.kitchen') }}" @if(request()->routeIs('admin.settings.kitchen')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.settings.kitchen') ? 'bg-slate-800 text-amber-400 ring-1 ring-amber-400/50' : 'text-slate-200 hover:bg-slate-800' }}">⏱️ Semáforo</a>
                    <a href="{{ route('waiter.dashboard') }}" class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-emerald-400 hover:bg-slate-800">📱 Vista Salón</a>
                    <a href="{{ route('kitchen.index') }}" class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-orange-400 hover:bg-slate-800">👨‍🍳 Monitor Cocina</a>
                    <a href="{{ route('bar.index') }}" class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-cyan-400 hover:bg-slate-800">🍹 Monitor Bar</a>
                @elseif(auth()->user()->isWaiter())
                    <a href="{{ route('waiter.dashboard') }}" @if(request()->routeIs('waiter.dashboard')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('waiter.dashboard') ? 'bg-slate-800 text-emerald-400 ring-1 ring-emerald-400/50' : 'text-slate-200 hover:bg-slate-800' }}">🪑 Salón & Mesas</a>
                    <a href="{{ route('waiter.my-orders') }}" @if(request()->routeIs('waiter.my-orders')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('waiter.my-orders') ? 'bg-slate-800 text-emerald-400 ring-1 ring-emerald-400/50' : 'text-slate-200 hover:bg-slate-800' }}">📋 Mis Comandas</a>
                @elseif(auth()->user()->isCook())
                    <a href="{{ route('kitchen.index') }}" @if(request()->routeIs('kitchen.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-orange-300 bg-slate-800/60 hover:bg-slate-800">👨‍🍳 Monitor de Cocina (KDS)</a>
                @elseif(auth()->user()->isBartender())
                    <a href="{{ route('bar.index') }}" @if(request()->routeIs('bar.*')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-cyan-300 bg-slate-800/60 hover:bg-slate-800">🍹 Monitor de Bar (Bebidas)</a>
                @elseif(auth()->user()->isCashier())
                    <a href="{{ route('cashier.index') }}" @if(request()->routeIs('cashier.index')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-teal-300 bg-slate-800/60 hover:bg-slate-800">💰 Módulo de Caja & Reporte Diario</a>
                    <a href="{{ route('cashier.tips') }}" @if(request()->routeIs('cashier.tips')) aria-current="page" @endif class="touch-target flex items-center px-3 py-2.5 rounded-xl text-xs font-bold text-purple-300 hover:bg-slate-800">🎁 Ingresos por Propinas</a>
                @endif
            </div>
        </div>
        @endauth
    </header>

    <!-- Flash Alerts & Real-Time Admin 20-Minute Reservation Notification -->
    <div class="{{ $containerWidthClass }} pt-4 w-full">
        @auth
            @if(auth()->user()->isAdmin())
                @php
                    \App\Models\DiningTable::syncAllReservationWindows();
                    $initialImminentReservations = \App\Models\TableReservation::getActiveTwentyMinuteAlerts()->map(fn($r) => [
                        'id' => $r->id,
                        'table_name' => $r->table?->table_number ?? 'Mesa',
                        'customer_name' => $r->customer_name,
                        'customer_phone' => $r->customer_phone,
                        'reservation_date' => $r->reservation_date,
                        'reservation_time' => $r->reservation_time,
                        'guests_count' => $r->guests_count,
                        'notes' => $r->notes,
                        'minutes_remaining' => $r->minutes_remaining,
                        'status_url' => route('admin.reservations.status', $r),
                    ]);
                @endphp
                <div x-data="{
                    alerts: {{ json_encode($initialImminentReservations) }},
                    init() {
                        setInterval(() => this.pollReservationAlerts(), 3000);
                    },
                    async pollReservationAlerts() {
                        try {
                            const res = await fetch('{{ route('admin.api.live') }}');
                            const data = await res.json();
                            if (data.success && Array.isArray(data.imminent_reservations)) {
                                this.alerts = data.imminent_reservations;
                            }
                        } catch (e) {}
                    }
                }" x-show="alerts.length > 0" x-cloak class="mb-4 space-y-2.5">
                    <template x-for="alert in alerts" :key="alert.id">
                        <div class="p-4 rounded-2xl bg-indigo-950 text-white border-2 border-indigo-400 shadow-lg flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <span class="text-2xl animate-bounce">🔔</span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-400 text-slate-950">
                                            ¡Notificación de Reserva en Tiempo Real (≤ 20 min)!
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-xs font-black bg-indigo-600 text-white" x-text="alert.table_name + ' - RESERVADA'"></span>
                                        <span class="text-xs font-mono text-indigo-200" x-text="'📅 ' + alert.reservation_date + ' · 🕒 ' + alert.reservation_time"></span>
                                    </div>
                                    <p class="text-sm font-black mt-1">
                                        Reserva activa para <span class="text-amber-300" x-text="alert.customer_name"></span>
                                        (<span x-text="alert.guests_count + ' comensales'"></span> &bull; Cel: <span class="font-mono" x-text="alert.customer_phone"></span>)
                                    </p>
                                    <p class="text-xs text-indigo-200 mt-0.5">
                                        La mesa se ha puesto automáticamente en estado <strong>Reservada</strong> al faltar 20 minutos para la hora programada de hoy.
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <form method="POST" :action="alert.status_url">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="seated">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-black text-xs shadow-sm transition cursor-pointer">
                                        ✅ Recibido (Sentados)
                                    </button>
                                </form>
                                <form method="POST" :action="alert.status_url">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="no_show">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-sm transition cursor-pointer">
                                        🚫 No Llegaron
                                    </button>
                                </form>
                                <form method="POST" :action="alert.status_url">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow-sm transition cursor-pointer">
                                        ❌ Cancelar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>
            @endif
        @endauth
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-center justify-between p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="text-xl">✅</span>
                    <p class="text-sm font-semibold">{{ session('success') }}</p>
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 font-bold text-lg">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-center justify-between p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="text-xl">⚠️</span>
                    <p class="text-sm font-semibold">{{ session('error') }}</p>
                </div>
                <button @click="show = false" class="text-rose-500 hover:text-rose-700 font-bold text-lg">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div x-data="{ show: true }" x-show="show" class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <span>⚠️</span> Por favor corrige los siguientes errores:
                </div>
                <ul class="list-disc list-inside text-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 w-full {{ $containerWidthClass }} py-4 sm:py-6 {{ auth()->check() && auth()->user()->isWaiter() ? 'pb-24 xl:pb-6' : '' }}">
        <!-- Top-Right Live Peru Local Time Bar visible across all views -->
        <div class="flex items-center justify-end mb-3">
            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 shadow-xs text-xs">
                <span class="flex items-center gap-1.5 font-extrabold text-slate-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>🇵🇪 Hora Local Perú:</span>
                </span>
                <span class="font-mono font-black text-slate-900 text-sm tabular-nums bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-200" x-text="peruTime">{{ now()->format('H:i:s') }}</span>
                <span class="font-mono font-bold text-slate-500 tabular-nums border-l border-slate-200 pl-2" x-text="peruDate">{{ now()->format('d/m/Y') }}</span>
            </div>
        </div>
        @yield('content')
    </main>

    <!-- Mobile & Tablet Ergonomic Bottom Navigation Bar for Waiters -->
    @auth
        @if(auth()->user()->isWaiter())
            <nav aria-label="Navegación móvil de mozo" class="xl:hidden fixed bottom-0 inset-x-0 z-40 bg-slate-900 text-white border-t border-slate-800 shadow-xl mobile-bottom-nav">
                <div class="grid grid-cols-5 gap-1 max-w-lg mx-auto pt-1.5">
                    <a href="{{ route('waiter.dashboard') }}"
                       @if(request()->routeIs('waiter.dashboard')) aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] sm:text-[11px] font-bold leading-tight text-center transition {{ request()->routeIs('waiter.dashboard') ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'text-slate-300 hover:text-white' }}">
                        <span class="text-base leading-none mb-0.5" aria-hidden="true">🪑</span>
                        <span>Mesas</span>
                    </a>
                    <a href="{{ route('waiter.my-orders', ['status' => 'active']) }}"
                       @if(request()->routeIs('waiter.my-orders') && request('status', 'active') === 'active') aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] sm:text-[11px] font-bold leading-tight text-center transition {{ request()->routeIs('waiter.my-orders') && request('status', 'active') === 'active' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'text-slate-300 hover:text-white' }}">
                        <span class="text-base leading-none mb-0.5" aria-hidden="true">🔥</span>
                        <span>Activas</span>
                    </a>
                    <a href="{{ route('waiter.my-orders', ['status' => 'cooking']) }}"
                       @if(request()->routeIs('waiter.my-orders') && request('status') === 'cooking') aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] sm:text-[11px] font-bold leading-tight text-center transition {{ request()->routeIs('waiter.my-orders') && request('status') === 'cooking' ? 'bg-blue-500 text-white font-black shadow-sm' : 'text-slate-300 hover:text-white' }}">
                        <span class="text-base leading-none mb-0.5" aria-hidden="true">🍳</span>
                        <span>Cocina/Bar</span>
                    </a>
                    <a href="{{ route('waiter.my-orders', ['status' => 'ready']) }}"
                       @if(request()->routeIs('waiter.my-orders') && request('status') === 'ready') aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] sm:text-[11px] font-bold leading-tight text-center transition {{ request()->routeIs('waiter.my-orders') && request('status') === 'ready' ? 'bg-emerald-500 text-white font-black shadow-sm' : 'text-slate-300 hover:text-white' }}">
                        <span class="text-base leading-none mb-0.5" aria-hidden="true">🔔</span>
                        <span>Para Servir</span>
                    </a>
                    <a href="{{ route('waiter.my-orders', ['status' => 'paid']) }}"
                       @if(request()->routeIs('waiter.my-orders') && request('status') === 'paid') aria-current="page" @endif
                       class="touch-target flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] sm:text-[11px] font-bold leading-tight text-center transition {{ request()->routeIs('waiter.my-orders') && request('status') === 'paid' ? 'bg-purple-500 text-white font-black shadow-sm' : 'text-slate-300 hover:text-white' }}">
                        <span class="text-base leading-none mb-0.5" aria-hidden="true">✅</span>
                        <span>Cobradas</span>
                    </a>
                </div>
            </nav>
        @endif
    @endauth

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 {{ auth()->check() && auth()->user()->isWaiter() ? 'hidden xl:block' : '' }}">
        <div class="{{ $containerWidthClass }} flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                <strong>ComandasRest</strong> &copy; {{ date('Y') }} - Sistema en Producción de Gestión de Comandas, Reservas, Cocina y Bar en Tiempo Real (Moneda: Soles S/.)
            </div>
            <div class="flex items-center gap-4 text-[11px] text-slate-400">
                <span>🟢 Sincronización Activa en Tiempo Real</span>
            </div>
        </div>
    </footer>

    <!-- Global Action Loading Spinner Indicator & Button Spinner Enhancer -->
    <div id="globalActionLoader" class="hidden fixed top-20 right-4 z-50 items-center gap-2.5 px-4 py-2.5 rounded-2xl bg-slate-900/95 text-white border border-amber-400/60 shadow-2xl text-xs font-extrabold backdrop-blur-md">
        <svg class="w-4 h-4 animate-spin text-amber-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span id="globalActionLoaderText">Procesando acción...</span>
    </div>

    <script>
        (function () {
            const SPINNER_SVG = `<svg class="btn-inline-spinner w-4 h-4 animate-spin inline-block shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;

            function showGlobalLoader(text) {
                const loader = document.getElementById('globalActionLoader');
                const label = document.getElementById('globalActionLoaderText');
                if (loader) {
                    if (label && text) label.textContent = text;
                    loader.classList.remove('hidden');
                    loader.classList.add('inline-flex');
                }
            }

            function hideGlobalLoader() {
                const loader = document.getElementById('globalActionLoader');
                if (loader) {
                    loader.classList.add('hidden');
                    loader.classList.remove('inline-flex');
                }
            }

            function activateButtonSpinner(el, temporaryMs) {
                if (!el || el.dataset.loadingActive === 'true') return;
                el.dataset.loadingActive = 'true';
                const originalHtml = el.innerHTML;
                el.classList.add('opacity-80', 'pointer-events-none', 'inline-flex', 'items-center', 'justify-center', 'gap-1.5');
                el.insertAdjacentHTML('afterbegin', SPINNER_SVG);

                if (temporaryMs) {
                    setTimeout(() => {
                        el.innerHTML = originalHtml;
                        el.classList.remove('opacity-80', 'pointer-events-none');
                        delete el.dataset.loadingActive;
                        hideGlobalLoader();
                    }, temporaryMs);
                }
            }

            // 1. Every form submission shows a loading spinner on the submitted button
            document.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;
                const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    activateButtonSpinner(submitBtn, 8000);
                }
                showGlobalLoader('Procesando solicitud...');
            });

            // 2. Filter selects that auto-submit forms show the global spinner
            document.addEventListener('change', function (e) {
                const sel = e.target;
                if (sel && (sel.tagName === 'SELECT' || sel.type === 'date') && sel.getAttribute('onchange') && sel.getAttribute('onchange').includes('submit')) {
                    showGlobalLoader('Filtrando registros...');
                }
            });

            // 3. Action links & navigation buttons show an inline spinner on click
            document.addEventListener('click', function (e) {
                const link = e.target.closest('a[href]');
                if (link && !e.defaultPrevented && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
                    const href = link.getAttribute('href') || '';
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank') return;

                    if (href.includes('exportar-excel') || href.includes('/excel')) {
                        activateButtonSpinner(link, 2200);
                        showGlobalLoader('Generando reporte Excel...');
                        setTimeout(hideGlobalLoader, 2200);
                    } else {
                        activateButtonSpinner(link, 6000);
                        showGlobalLoader('Cargando vista...');
                    }
                    return;
                }

                // Also show brief feedback spinner on interactive action buttons (modals, filters, cart actions)
                const btn = e.target.closest('button:not([type="submit"])');
                if (btn && !btn.dataset.noSpinner) {
                    activateButtonSpinner(btn, 320);
                }
            });

            window.addEventListener('pageshow', function () {
                hideGlobalLoader();
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
