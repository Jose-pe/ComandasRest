@extends('layouts.app', ['title' => 'Registro de Actividad y Auditoría de Usuarios'])

@section('content')
<div x-data="{
    currentSignature: null,
    init() {
        this.checkLive(true);
        setInterval(() => this.checkLive(false), 3000);
    },
    async checkLive(isFirst) {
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
    }
}" class="space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">🛡️</span>
                <h1 class="fluid-heading font-black text-slate-900">Registro de Actividad y Auditoría de Usuarios</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-purple-100 text-purple-800 border border-purple-300">
                    🔒 Solo Administrador
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Tiempo Real
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Bitácora completa en tiempo real para identificar qué usuario realizó cada acción dentro del sistema (comandas, despachos, cobros, eliminaciones, reservas y configuraciones).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.activity.export', request()->all()) }}" class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/20 transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>📥 Exportar Bitácora Excel (.csv)</span>
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <form method="GET" action="{{ route('admin.activity.index') }}" class="flex flex-col xl:flex-row xl:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:flex xl:flex-wrap xl:items-end gap-3 w-full xl:w-auto">
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Usuario</label>
                    <select name="user_id" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Usuarios</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ ucfirst($u->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Rol</label>
                    <select name="role" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Roles</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>👑 Administrador</option>
                        <option value="waiter" {{ request('role') === 'waiter' ? 'selected' : '' }}>🍽️ Mozo</option>
                        <option value="cook" {{ request('role') === 'cook' ? 'selected' : '' }}>👨‍🍳 Cocina</option>
                        <option value="bartender" {{ request('role') === 'bartender' ? 'selected' : '' }}>🍹 Bar</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Módulo</label>
                    <select name="module" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white font-semibold">
                        <option value="">Todos los Módulos</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>
                                {{ $mod }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Desde Fecha</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Hasta Fecha</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" onchange="this.form.submit()" class="touch-target w-full xl:w-auto px-2.5 py-2 rounded-lg border border-slate-300 text-xs bg-white font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-400 mb-0.5">Buscar Acción / Detalle</label>
                    <div class="flex items-center gap-1">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Usuario, comanda, mesa..." class="touch-target flex-1 xl:w-44 px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">
                        <button type="submit" class="touch-target px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs cursor-pointer shrink-0">
                            🔍 Buscar
                        </button>
                    </div>
                </div>

                @if(request('user_id') || request('role') || request('module') || request('date_from') || request('date_to') || request('search'))
                    <div class="flex items-center">
                        <a href="{{ route('admin.activity.index') }}" class="text-xs text-rose-600 font-semibold hover:underline py-2">
                            Limpiar filtros
                        </a>
                    </div>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium tabular-nums shrink-0">
                Total acciones: <strong>{{ $logs->total() }}</strong>
            </div>
        </form>
    </div>

    <!-- Activity Audit Table (Responsive Stacked Cards on Mobile / Full Table on Desktop) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="responsive-table-wrapper" role="region" aria-label="Tabla de registro de actividad de usuarios" tabindex="0">
            <table class="responsive-stack-table w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">ID</th>
                        <th class="py-3 px-4">Fecha y Hora (Perú)</th>
                        <th class="py-3 px-4">Usuario Responsable</th>
                        <th class="py-3 px-4">Rol</th>
                        <th class="py-3 px-4">Módulo</th>
                        <th class="py-3 px-4">Acción Realizada</th>
                        <th class="py-3 px-4">Detalle de la Operación</th>
                        <th class="py-3 px-4">Referencia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td data-label="ID" class="py-3.5 px-4 font-mono tabular-nums text-slate-400 font-bold">
                                #{{ $log->id }}
                            </td>
                            <td data-label="Fecha y Hora" class="py-3.5 px-4 font-mono tabular-nums whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $log->created_at->format('d/m/Y') }}</div>
                                <div class="text-[11px] text-slate-500">{{ $log->created_at->format('H:i:s') }}</div>
                            </td>
                            <td data-label="Usuario" class="py-3.5 px-4">
                                <div class="font-black text-slate-900">{{ $log->user_name }}</div>
                                @if($log->user_email)
                                    <div class="text-[10px] font-mono text-slate-400">{{ $log->user_email }}</div>
                                @endif
                            </td>
                            <td data-label="Rol" class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black border {{ $log->role_badge_class }}">
                                    {{ $log->role_label }}
                                </span>
                            </td>
                            <td data-label="Módulo" class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $log->module }}
                                </span>
                            </td>
                            <td data-label="Acción" class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-mono text-[11px] font-black text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                    {{ $log->action_label }}
                                </span>
                            </td>
                            <td data-label="Detalle" class="py-3.5 px-4 text-slate-700 font-medium leading-relaxed">
                                {{ $log->description }}
                            </td>
                            <td data-label="Referencia" class="py-3.5 px-4 font-mono tabular-nums font-bold text-slate-600 whitespace-nowrap">
                                {{ $log->target_ref ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state-cell py-10 text-center text-slate-400">
                                No se encontraron registros de actividad con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
