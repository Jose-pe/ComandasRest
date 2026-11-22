@extends('layouts.app', ['title' => 'Iniciar Sesión'])

@section('content')
<div class="max-w-4xl mx-auto py-8">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-500 text-white shadow-xl shadow-amber-500/20 text-3xl mb-3">
            🍽️
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Comandas<span class="text-amber-500">Rest</span></h1>
        <p class="text-slate-500 text-sm mt-1">Gestión de comandas en tiempo real, carta digital y pantalla KDS con semáforo para cocina</p>
    </div>

    <!-- Quick 1-Click Access Cards for Demo Testing -->
    <div class="mb-10">
        <h2 class="text-center text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">
            ⚡ Acceso Rápido de Prueba (1 Click para probar cada rol)
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            <!-- Admin Card -->
            <a href="{{ route('quick.login', 'admin') }}" class="group bg-white rounded-2xl p-4 border-2 border-purple-100 hover:border-purple-400 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-2xl">👑</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-700">Admin</span>
                    </div>
                    <h3 class="font-bold text-slate-800 group-hover:text-purple-600 transition">Administrador</h3>
                    <p class="text-xs text-slate-500 mt-1">Ve todo, gestiona carta, mesas, mozos, semáforo y reporte de anulaciones.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-purple-600">
                    <span>Ingresar como Admin</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </div>
            </a>

            <!-- Waiter 1 Card -->
            <a href="{{ route('quick.login', ['role' => 'waiter', 'user_id' => 2]) }}" class="group bg-white rounded-2xl p-4 border-2 border-emerald-100 hover:border-emerald-400 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-2xl">🍽️</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">Mozo 1</span>
                    </div>
                    <h3 class="font-bold text-slate-800 group-hover:text-emerald-600 transition">Carlos Mendoza</h3>
                    <p class="text-xs text-slate-500 mt-1">Toma pedidos, cobra y modifica <strong>únicamente sus propias comandas</strong>.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-emerald-600">
                    <span>Ingresar como Mozo 1</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </div>
            </a>

            <!-- Waiter 2 Card -->
            <a href="{{ route('quick.login', ['role' => 'waiter', 'user_id' => 3]) }}" class="group bg-white rounded-2xl p-4 border-2 border-teal-100 hover:border-teal-400 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-2xl">🍽️</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-teal-100 text-teal-700">Mozo 2</span>
                    </div>
                    <h3 class="font-bold text-slate-800 group-hover:text-teal-600 transition">Sofía Navarro</h3>
                    <p class="text-xs text-slate-500 mt-1">Segundo mozo para verificar el <strong>aislamiento exclusivo por mozo</strong>.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-teal-600">
                    <span>Ingresar como Mozo 2</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </div>
            </a>

            <!-- Cook Card -->
            <a href="{{ route('quick.login', 'cook') }}" class="group bg-white rounded-2xl p-4 border-2 border-orange-100 hover:border-orange-400 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-2xl">👨‍🍳</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-700">Cocina</span>
                    </div>
                    <h3 class="font-bold text-slate-800 group-hover:text-orange-600 transition">Chef Mateo (KDS)</h3>
                    <p class="text-xs text-slate-500 mt-1">Pantalla de <strong>platos de comida</strong> en vivo con semáforo y despacho.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-orange-600">
                    <span>Ingresar a Cocina</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </div>
            </a>

            <!-- Bartender Card -->
            <a href="{{ route('quick.login', 'bartender') }}" class="group bg-white rounded-2xl p-4 border-2 border-cyan-100 hover:border-cyan-400 shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-2xl">🍹</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-cyan-100 text-cyan-700">Bar</span>
                    </div>
                    <h3 class="font-bold text-slate-800 group-hover:text-cyan-600 transition">Lucas (Pantalla Bar)</h3>
                    <p class="text-xs text-slate-500 mt-1">Pantalla exclusiva para <strong>bebidas, cócteles y limonadas</strong> de las comandas.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-cyan-600">
                    <span>Ingresar a Bar</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </div>
            </a>

        </div>
    </div>

    <!-- Traditional Login Form -->
    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <h2 class="text-lg font-bold text-slate-900 mb-4 text-center">O ingresa con tus credenciales</h2>
        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo Electrónico</label>
                <input type="email" name="email" id="email" required autofocus value="{{ old('email', 'admin@restaurante.com') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase text-slate-600 mb-1">Contraseña</label>
                <input type="password" name="password" id="password" required value="admin123" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                    <input type="checkbox" name="remember" class="rounded text-amber-500 focus:ring-amber-400">
                    <span>Recordar sesión</span>
                </label>
                <span class="text-slate-400">Contraseñas demo: admin123 / mozo123 / cocina123</span>
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm shadow-md transition">
                Entrar al Sistema
            </button>
        </form>
    </div>
</div>
@endsection
