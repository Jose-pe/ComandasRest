<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ComandasRest' }} - Sistema de Comandas para Restaurante</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800 antialiased selection:bg-amber-500 selection:text-white">

    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 text-white shadow-lg border-b border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center gap-3">
                    <a href="/" class="flex items-center gap-2.5 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-400 flex items-center justify-center text-white shadow-md group-hover:scale-105 transition-transform">
                            <span class="text-xl">🍽️</span>
                        </div>
                        <div>
                            <span class="font-extrabold text-lg tracking-tight bg-gradient-to-r from-white via-slate-100 to-amber-300 bg-clip-text text-transparent">
                                Comandas<span class="text-amber-400">Rest</span>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-slate-400 font-semibold -mt-1">
                                Sistema de Restaurante
                            </span>
                        </div>
                    </a>

                    <!-- Main Navigation Links based on Role -->
                    @auth
                    <nav class="hidden xl:flex items-center gap-1.5 ml-6">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                📊 Dashboard
                            </a>
                            <a href="{{ route('admin.dishes.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.dishes.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                📋 Carta
                            </a>
                            <a href="{{ route('admin.categories.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.categories.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🏷️ Categorías
                            </a>
                            <a href="{{ route('admin.tables.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.tables.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🪑 Mesas
                            </a>
                            <a href="{{ route('admin.waiters.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.waiters.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                👥 Mozos
                            </a>
                            <a href="{{ route('admin.orders.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.orders.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                🧾 Comandas
                            </a>
                            <a href="{{ route('admin.cancellations.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.cancellations.*') ? 'bg-slate-800 text-rose-400' : 'text-rose-300 hover:text-white hover:bg-slate-800/60' }}">
                                🚨 Eliminaciones
                            </a>
                            <a href="{{ route('admin.settings.kitchen') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('admin.settings.kitchen') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                                ⏱️ Semáforo
                            </a>
                            <a href="{{ route('waiter.dashboard') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-400 hover:bg-slate-800/60 transition">
                                📱 Mozos
                            </a>
                            <a href="{{ route('kitchen.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-orange-400 hover:bg-slate-800/60 transition">
                                👨‍🍳 Cocina
                            </a>
                            <a href="{{ route('bar.index') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-cyan-400 hover:bg-slate-800/60 transition">
                                🍹 Bar
                            </a>
                        @elseif(auth()->user()->isWaiter())
                            <a href="{{ route('waiter.dashboard') }}" class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('waiter.dashboard') ? 'bg-emerald-600/30 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                🪑 Mesas & Nueva Comanda
                            </a>
                            <a href="{{ route('waiter.my-orders') }}" class="px-3.5 py-1.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('waiter.my-orders') ? 'bg-emerald-600/30 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                📋 Mis Comandas
                            </a>
                        @elseif(auth()->user()->isCook() || auth()->user()->isBartender())
                            <a href="{{ route('kitchen.index') }}" class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('kitchen.*') ? 'bg-orange-500/20 text-orange-300 border border-orange-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                👨‍🍳 Monitor de Cocina (KDS)
                            </a>
                            <a href="{{ route('bar.index') }}" class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('bar.*') ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                                🍹 Monitor de Bar (Bebidas)
                            </a>
                        @endif
                    </nav>
                    @endauth
                </div>

                <!-- Right Side: User profile & Quick Switcher -->
                <div class="flex items-center gap-3">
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
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span> Cocinero
                                </span>
                            @elseif(auth()->user()->isBartender())
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span> Bartender (Bar)
                                </span>
                            @endif
                        </div>

                        <!-- Quick Role Switcher Dropdown (Essential for testing all roles seamlessly!) -->
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" type="button" class="flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                                <span>Cambiar Perfil</span>
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-64 bg-slate-900 border border-slate-700 rounded-xl shadow-2xl py-2 z-50 text-xs text-slate-200">
                                <div class="px-3 py-1 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800 mb-1">
                                    Cambio Rápido para Pruebas:
                                </div>
                                <a href="{{ route('quick.login', 'admin') }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-800 transition">
                                    <span class="w-6 h-6 rounded-md bg-purple-900/60 text-purple-300 flex items-center justify-center font-bold">👑</span>
                                    <div>
                                        <div class="font-semibold text-white">Administrador</div>
                                        <div class="text-[11px] text-slate-400">Ve todo, reportes y anulaciones</div>
                                    </div>
                                </a>
                                <a href="{{ route('quick.login', ['role' => 'waiter', 'user_id' => 2]) }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-800 transition">
                                    <span class="w-6 h-6 rounded-md bg-emerald-900/60 text-emerald-300 flex items-center justify-center font-bold">🍽️</span>
                                    <div>
                                        <div class="font-semibold text-white">Carlos (Mozo 1)</div>
                                        <div class="text-[11px] text-slate-400">Solo gestiona sus pedidos</div>
                                    </div>
                                </a>
                                <a href="{{ route('quick.login', ['role' => 'waiter', 'user_id' => 3]) }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-800 transition">
                                    <span class="w-6 h-6 rounded-md bg-teal-900/60 text-teal-300 flex items-center justify-center font-bold">🍽️</span>
                                    <div>
                                        <div class="font-semibold text-white">Sofía (Moza 2)</div>
                                        <div class="text-[11px] text-slate-400">Solo gestiona sus pedidos</div>
                                    </div>
                                </a>
                                <a href="{{ route('quick.login', 'cook') }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-800 transition">
                                    <span class="w-6 h-6 rounded-md bg-amber-900/60 text-amber-300 flex items-center justify-center font-bold">👨‍🍳</span>
                                    <div>
                                        <div class="font-semibold text-white">Chef Mateo (Cocina)</div>
                                        <div class="text-[11px] text-slate-400">Platos en tiempo real</div>
                                    </div>
                                </a>
                                <a href="{{ route('quick.login', 'bartender') }}" class="flex items-center gap-2.5 px-3 py-2 hover:bg-slate-800 transition">
                                    <span class="w-6 h-6 rounded-md bg-cyan-900/60 text-cyan-300 flex items-center justify-center font-bold">🍹</span>
                                    <div>
                                        <div class="font-semibold text-white">Lucas (Pantalla Bar)</div>
                                        <div class="text-[11px] text-slate-400">Bebidas, cócteles y limonadas</div>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- User Name & Logout -->
                        <div class="flex items-center gap-2 pl-2 border-l border-slate-700">
                            <span class="text-xs font-medium text-slate-300 hidden lg:inline">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" title="Cerrar Sesión" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-900 font-bold text-sm transition">
                            Iniciar Sesión
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Alerts -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 w-full">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-center justify-between p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 shadow-sm animate-fade-in">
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
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                <strong>ComandasRest</strong> &copy; {{ date('Y') }} - Sistema Integral de Comandas y Cocina KDS en Tiempo Real
            </div>
            <div class="flex items-center gap-4 text-[11px] text-slate-400">
                <span>⏱️ Semáforo: 0-10m Blanco | 10-15m Amarillo | &gt;15m Rojo</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
