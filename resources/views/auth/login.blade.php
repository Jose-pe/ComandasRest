@extends('layouts.app', ['title' => 'Acceso al Sistema'])

@section('content')
<div class="min-h-[75dvh] flex flex-col justify-center py-6 sm:py-8 px-2 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="inline-flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-tr from-amber-500 to-orange-400 text-white shadow-xl shadow-amber-500/20 text-2xl sm:text-3xl mb-3">
            🍽️
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
            Comandas<span class="text-amber-500">Rest</span>
        </h1>
        <p class="text-slate-500 text-xs sm:text-sm mt-1">
            Sistema Integral de Gestión Gastronómica, Comandas, Cocina y Bar en Tiempo Real
        </p>
    </div>

    <div class="mt-6 sm:mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/70 border border-slate-200 p-5 sm:p-9" x-data="{ showPassword: false }">
            <div class="mb-6 text-center">
                <h2 class="text-lg font-extrabold text-slate-900">Iniciar Sesión</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ingresa tus credenciales corporativas asignadas</p>
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Correo Electrónico
                    </label>
                    <input type="email"
                           name="email"
                           id="email"
                           required
                           autofocus
                           autocomplete="username"
                           value="{{ old('email') }}"
                           placeholder="usuario@restaurante.com"
                           class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm transition">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'"
                               name="password"
                               id="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full px-4 py-3 pr-11 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm transition">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 text-xs font-bold">
                            <span x-text="showPassword ? '🙈' : '👁️'"></span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-600 font-medium">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-500 focus:ring-amber-400">
                        <span>Mantener sesión iniciada</span>
                    </label>
                </div>

                <button type="submit" class="touch-target w-full py-3.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-sm shadow-lg shadow-slate-900/15 transition cursor-pointer">
                    Acceder al Sistema
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-5 gap-2 text-center text-[11px] text-slate-400 font-semibold">
                <div class="p-2 rounded-lg bg-slate-50">👑 Admin</div>
                <div class="p-2 rounded-lg bg-slate-50">🍽️ Mozos</div>
                <div class="p-2 rounded-lg bg-slate-50">👨‍🍳 Cocina</div>
                <div class="p-2 rounded-lg bg-slate-50">🍹 Bar</div>
                <div class="p-2 rounded-lg bg-slate-50 col-span-2 sm:col-span-1">💰 Caja</div>
            </div>
        </div>
    </div>
</div>
@endsection
