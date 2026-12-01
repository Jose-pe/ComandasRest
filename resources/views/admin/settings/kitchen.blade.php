@extends('layouts.app', ['title' => 'Reglas del Semáforo de Cocina'])

@section('content')
<div x-data="{
    restaurantName: '{{ addslashes($settings->restaurant_name) }}',
    yellowMinutes: {{ $settings->timer_yellow_minutes }},
    redMinutes: {{ $settings->timer_red_minutes }},
}" class="w-full space-y-6">

    <!-- Header bar -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl sm:text-2xl shrink-0">
                🚦
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="fluid-heading font-black text-slate-900">Configuración del Semáforo de Cocina</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Modifica los umbrales de minutos para el cambio de color de las comandas en la pantalla de cocina y bar (KDS) en tiempo real.
                </p>
            </div>
        </div>
    </div>

    <!-- Live Preview of Kitchen Traffic Light with Dynamic Inputs -->
    <div class="bg-slate-900 text-white p-6 rounded-2xl shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="text-lg">👀</span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-amber-400">Vista Previa en Tiempo Real de las Reglas</h2>
            </div>
            <span class="text-xs text-slate-400">Actualización interactiva en pantalla de cocina</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-slate-800 text-xs">
            <!-- Normal: White Card -->
            <div class="bg-white rounded-2xl p-4 border-4 border-slate-300 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between font-bold text-slate-700 mb-2">
                        <span class="text-sm">Mesa 1 (CMD-101)</span>
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-mono font-bold">
                            ⚪ 04:15
                        </span>
                    </div>
                    <div class="space-y-1 text-slate-600">
                        <div>1x Ceviche Clásico</div>
                        <div>1x Pisco Sour</div>
                    </div>
                </div>
                <div class="mt-4 pt-2 border-t border-slate-200">
                    <span class="inline-block px-2 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">
                        ⚪ Normal: 1 a <span x-text="yellowMinutes"></span> min
                    </span>
                </div>
            </div>

            <!-- Warning: Yellow Card -->
            <div class="bg-amber-100 rounded-2xl p-4 border-4 border-amber-400 text-amber-950 shadow-md flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between font-bold text-amber-950 mb-2">
                        <span class="text-sm">Mesa 2 (CMD-102)</span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-400 text-slate-950 text-[11px] font-mono font-black border border-amber-500">
                            🟡 <span x-text="yellowMinutes + ':20'"></span>
                        </span>
                    </div>
                    <div class="space-y-1 text-amber-900 font-medium">
                        <div>1x Bife de Chorizo (Término 3/4)</div>
                        <div>1x Fettuccine a la Huancaína</div>
                    </div>
                </div>
                <div class="mt-4 pt-2 border-t border-amber-300">
                    <span class="inline-block px-2 py-1 rounded-lg bg-amber-200 text-amber-950 font-black text-[10px] uppercase">
                        🟡 Alerta: <span x-text="yellowMinutes"></span> a <span x-text="redMinutes"></span> min
                    </span>
                </div>
            </div>

            <!-- Urgent: Red Card -->
            <div class="bg-rose-100 rounded-2xl p-4 border-4 border-rose-500 text-rose-950 shadow-lg flex flex-col justify-between animate-pulse-slow">
                <div>
                    <div class="flex items-center justify-between font-bold text-rose-950 mb-2">
                        <span class="text-sm">Mesa 3 (CMD-103)</span>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-600 text-white text-[11px] font-mono font-black">
                            🔴 <span x-text="(parseInt(redMinutes) + 3) + ':45'"></span>
                        </span>
                    </div>
                    <div class="space-y-1 text-rose-900 font-semibold">
                        <div>2x Lomo Saltado Criollo</div>
                        <div>1x Arroz con Mariscos</div>
                    </div>
                </div>
                <div class="mt-4 pt-2 border-t border-rose-300">
                    <span class="inline-block px-2 py-1 rounded-lg bg-rose-200 text-rose-950 font-black text-[10px] uppercase">
                        🔴 ¡Urgente!: &gt; <span x-text="redMinutes"></span> min
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Form -->
    <div class="bg-white p-6 sm:p-8 rounded-2xl shadow-sm border border-slate-200">
        <form method="POST" action="{{ route('admin.settings.kitchen.update') }}" class="space-y-6">
            @csrf

            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Comercial del Restaurante</label>
                <input type="text" name="restaurant_name" x-model="restaurantName" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none font-semibold">
                <p class="text-xs text-slate-400 mt-1">Aparece en el encabezado de las comandas y reportes.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2 border-t border-slate-100">
                <!-- Yellow threshold -->
                <div class="bg-amber-50/50 p-5 rounded-2xl border border-amber-200">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-4 h-4 rounded-full bg-amber-400 inline-block"></span>
                        <h3 class="font-extrabold text-sm text-amber-950">1. Alerta Amarilla (Precaución)</h3>
                    </div>
                    <p class="text-xs text-amber-800/80 mb-3 leading-relaxed">
                        Minutos transcurridos desde que se tomó el pedido para cambiar de <strong>Blanco</strong> a <strong>Amarillo</strong>.
                    </p>
                    <div class="flex items-center gap-3">
                        <input type="number" name="timer_yellow_minutes" x-model.number="yellowMinutes" min="1" max="120" required class="w-32 px-4 py-2.5 rounded-xl border border-amber-300 bg-white text-base font-black text-amber-950 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <span class="text-sm font-bold text-amber-900">Minutos</span>
                    </div>
                    <span class="block text-[11px] text-amber-700/80 mt-2">Valor estándar recomendado: 10 minutos</span>
                </div>

                <!-- Red threshold -->
                <div class="bg-rose-50/50 p-5 rounded-2xl border border-rose-200">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-4 h-4 rounded-full bg-rose-500 inline-block"></span>
                        <h3 class="font-extrabold text-sm text-rose-950">2. Alerta Roja (¡Urgente!)</h3>
                    </div>
                    <p class="text-xs text-rose-800/80 mb-3 leading-relaxed">
                        Minutos pasados los cuales la comanda se vuelve <strong>Roja</strong> con máxima prioridad para la cocina.
                    </p>
                    <div class="flex items-center gap-3">
                        <input type="number" name="timer_red_minutes" x-model.number="redMinutes" :min="yellowMinutes + 1" max="240" required class="w-32 px-4 py-2.5 rounded-xl border border-rose-300 bg-white text-base font-black text-rose-950 focus:ring-2 focus:ring-rose-500 focus:outline-none">
                        <span class="text-sm font-bold text-rose-900">Minutos</span>
                    </div>
                    <span class="block text-[11px] text-rose-700/80 mt-2">Debe ser mayor al tiempo amarillo. Estándar: 15 minutos</span>
                </div>
            </div>

            <!-- Summary Explanation -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                <div class="font-bold text-slate-800 mb-1">📋 Resumen de la regla activa:</div>
                <div>⚪ <strong>1 a <span x-text="yellowMinutes"></span> min:</strong> Color Blanco (Tiempo de preparación normal).</div>
                <div>🟡 <strong><span x-text="yellowMinutes"></span> a <span x-text="redMinutes"></span> min:</strong> Color Amarillo (Alerta de demora intermedia).</div>
                <div>🔴 <strong>Pasado los <span x-text="redMinutes"></span> min:</strong> Color Rojo (Tiempo crítico / pedido demorado).</div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.dashboard') }}" class="px-5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 font-bold text-xs">
                    Cancelar
                </a>
                <button type="submit" class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-black text-xs shadow-md transition flex items-center gap-2 cursor-pointer">
                    <span>💾 Guardar Nuevas Reglas de Semáforo</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
