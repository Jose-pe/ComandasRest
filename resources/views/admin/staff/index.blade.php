@extends('layouts.app', ['title' => 'Gestión de Personal y Roles'])

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    createRole: '{{ $roleFilter !== 'all' ? $roleFilter : 'waiter' }}',
    editMember: { id: null, name: '', email: '', role: 'waiter' },
    rolePermissions: {
        waiter: 'Acceso exclusivo a Salón & Mesas, Toma de Pedidos, Mis Comandas y Cuenta de Mesa (/mozo). Sin acceso a Admin, Cocina, Bar ni Caja.',
        cook: 'Acceso exclusivo al Monitor de Cocina KDS (/cocina). Sin acceso a Admin, Salón, Bar ni Caja.',
        bartender: 'Acceso exclusivo al Monitor de Bar (/bar). Sin acceso a Admin, Salón, Cocina ni Caja.',
        cashier: 'Acceso exclusivo al Módulo de Caja, Recepción de Cobros de Mozos y Reporte Diario (/caja). Sin acceso a Admin, Salón, Cocina ni Bar.'
    },
    openCreate(defaultRole) {
        this.createRole = defaultRole || '{{ $roleFilter !== 'all' ? $roleFilter : 'waiter' }}';
        this.showCreateModal = true;
    },
    openEdit(m) {
        this.editMember = { id: m.id, name: m.name, email: m.email, role: m.role };
        this.showEditModal = true;
    }
}" class="space-y-5 sm:space-y-6">

    <!-- Header bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl sm:text-2xl" aria-hidden="true">👥</span>
                <h1 class="fluid-heading font-black text-slate-900">Registro y Gestión de Personal</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Control de Roles y Accesos
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Registra y administra <strong>Mozos, Cocineros, Bartenders y Cajeros</strong>. Cada rol tiene acceso estrictamente limitado a su módulo asignado.
            </p>
        </div>
        <div class="shrink-0">
            <button type="button" data-no-spinner="1" @click="openCreate()" class="touch-target w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs sm:text-sm shadow-md transition cursor-pointer">
                <span>➕ Registrar Personal</span>
            </button>
        </div>
    </div>

    <!-- Role Filter Cards (All + 4 Operational Roles) -->
    <nav aria-label="Filtrar personal por rol" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">
        <a href="{{ route('admin.staff.index', ['role' => 'all']) }}"
           @if($roleFilter === 'all') aria-current="page" @endif
           class="touch-target rounded-2xl p-3.5 border-2 transition flex items-center justify-between gap-2 shadow-xs {{ $roleFilter === 'all' ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-amber-400/50' : 'bg-white text-slate-800 border-slate-200 hover:border-slate-400' }}">
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-black">👥 Todo el Personal</div>
                <div class="text-[10px] {{ $roleFilter === 'all' ? 'text-slate-300' : 'text-slate-500' }}">4 roles operativos</div>
            </div>
            <span class="px-2.5 py-1 rounded-xl font-black font-mono tabular-nums text-base sm:text-lg {{ $roleFilter === 'all' ? 'bg-amber-400 text-slate-950' : 'bg-slate-100 text-slate-900' }}">
                {{ $roleCounts['all'] }}
            </span>
        </a>

        <a href="{{ route('admin.staff.index', ['role' => 'waiter']) }}"
           @if($roleFilter === 'waiter') aria-current="page" @endif
           class="touch-target rounded-2xl p-3.5 border-2 transition flex items-center justify-between gap-2 shadow-xs {{ $roleFilter === 'waiter' ? 'bg-emerald-600 text-white border-emerald-700 ring-2 ring-emerald-300' : 'bg-white text-slate-800 border-emerald-200 hover:border-emerald-400' }}">
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-black">🍽️ Mozos</div>
                <div class="text-[10px] {{ $roleFilter === 'waiter' ? 'text-emerald-100' : 'text-slate-500' }}">Solo /mozo</div>
            </div>
            <span class="px-2.5 py-1 rounded-xl font-black font-mono tabular-nums text-base sm:text-lg {{ $roleFilter === 'waiter' ? 'bg-white text-emerald-700' : 'bg-emerald-50 text-emerald-700' }}">
                {{ $roleCounts['waiter'] }}
            </span>
        </a>

        <a href="{{ route('admin.staff.index', ['role' => 'cook']) }}"
           @if($roleFilter === 'cook') aria-current="page" @endif
           class="touch-target rounded-2xl p-3.5 border-2 transition flex items-center justify-between gap-2 shadow-xs {{ $roleFilter === 'cook' ? 'bg-orange-600 text-white border-orange-700 ring-2 ring-orange-300' : 'bg-white text-slate-800 border-orange-200 hover:border-orange-400' }}">
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-black">👨‍🍳 Cocineros</div>
                <div class="text-[10px] {{ $roleFilter === 'cook' ? 'text-orange-100' : 'text-slate-500' }}">Solo /cocina</div>
            </div>
            <span class="px-2.5 py-1 rounded-xl font-black font-mono tabular-nums text-base sm:text-lg {{ $roleFilter === 'cook' ? 'bg-white text-orange-700' : 'bg-orange-50 text-orange-700' }}">
                {{ $roleCounts['cook'] }}
            </span>
        </a>

        <a href="{{ route('admin.staff.index', ['role' => 'bartender']) }}"
           @if($roleFilter === 'bartender') aria-current="page" @endif
           class="touch-target rounded-2xl p-3.5 border-2 transition flex items-center justify-between gap-2 shadow-xs {{ $roleFilter === 'bartender' ? 'bg-cyan-600 text-white border-cyan-700 ring-2 ring-cyan-300' : 'bg-white text-slate-800 border-cyan-200 hover:border-cyan-400' }}">
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-black">🍹 Bartenders</div>
                <div class="text-[10px] {{ $roleFilter === 'bartender' ? 'text-cyan-100' : 'text-slate-500' }}">Solo /bar</div>
            </div>
            <span class="px-2.5 py-1 rounded-xl font-black font-mono tabular-nums text-base sm:text-lg {{ $roleFilter === 'bartender' ? 'bg-white text-cyan-700' : 'bg-cyan-50 text-cyan-700' }}">
                {{ $roleCounts['bartender'] }}
            </span>
        </a>

        <a href="{{ route('admin.staff.index', ['role' => 'cashier']) }}"
           @if($roleFilter === 'cashier') aria-current="page" @endif
           class="touch-target col-span-2 sm:col-span-1 rounded-2xl p-3.5 border-2 transition flex items-center justify-between gap-2 shadow-xs {{ $roleFilter === 'cashier' ? 'bg-teal-600 text-white border-teal-700 ring-2 ring-teal-300' : 'bg-white text-slate-800 border-teal-200 hover:border-teal-400' }}">
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-black">💰 Cajeros</div>
                <div class="text-[10px] {{ $roleFilter === 'cashier' ? 'text-teal-100' : 'text-slate-500' }}">Solo /caja</div>
            </div>
            <span class="px-2.5 py-1 rounded-xl font-black font-mono tabular-nums text-base sm:text-lg {{ $roleFilter === 'cashier' ? 'bg-white text-teal-700' : 'bg-teal-50 text-teal-700' }}">
                {{ $roleCounts['cashier'] }}
            </span>
        </a>
    </nav>

    <!-- Role Access Matrix Notice -->
    <div class="bg-slate-900 text-white rounded-2xl p-4 sm:p-5 border border-slate-800 shadow-sm">
        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-amber-400 mb-3">
            <span>🔐</span> Matriz de Permisos y Restricciones por Rol
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5 text-xs">
            <div class="p-3 rounded-xl bg-slate-800/80 border border-emerald-500/30">
                <div class="font-black text-emerald-300">🍽️ Mozo</div>
                <p class="text-[11px] text-slate-300 mt-1">Accede solo a <strong>Salón, Mesas, Comandas y Cuenta</strong> (`/mozo`). Bloqueado de Admin, Cocina, Bar y Caja.</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-800/80 border border-orange-500/30">
                <div class="font-black text-orange-300">👨‍🍳 Cocinero</div>
                <p class="text-[11px] text-slate-300 mt-1">Accede solo al <strong>Monitor de Cocina KDS</strong> (`/cocina`). Bloqueado de Admin, Salón, Bar y Caja.</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-800/80 border border-cyan-500/30">
                <div class="font-black text-cyan-300">🍹 Bartender</div>
                <p class="text-[11px] text-slate-300 mt-1">Accede solo al <strong>Monitor de Bar</strong> (`/bar`). Bloqueado de Admin, Salón, Cocina y Caja.</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-800/80 border border-teal-500/30">
                <div class="font-black text-teal-300">💰 Cajero</div>
                <p class="text-[11px] text-slate-300 mt-1">Accede solo al <strong>Módulo de Caja y Reporte Diario</strong> (`/caja`). Bloqueado de Admin, Salón, Cocina y Bar.</p>
            </div>
        </div>
    </div>

    <!-- Staff Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        @forelse($staff as $member)
            @php
                $roleMeta = match ($member->role) {
                    'waiter' => ['icon' => '🍽️', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'avatar' => 'bg-emerald-100 text-emerald-800', 'border' => 'border-t-emerald-500'],
                    'cook' => ['icon' => '👨‍🍳', 'badge' => 'bg-orange-100 text-orange-800 border-orange-200', 'avatar' => 'bg-orange-100 text-orange-800', 'border' => 'border-t-orange-500'],
                    'bartender' => ['icon' => '🍹', 'badge' => 'bg-cyan-100 text-cyan-800 border-cyan-200', 'avatar' => 'bg-cyan-100 text-cyan-800', 'border' => 'border-t-cyan-500'],
                    'cashier' => ['icon' => '💰', 'badge' => 'bg-teal-100 text-teal-800 border-teal-200', 'avatar' => 'bg-teal-100 text-teal-800', 'border' => 'border-t-teal-500'],
                    default => ['icon' => '👤', 'badge' => 'bg-slate-100 text-slate-800 border-slate-200', 'avatar' => 'bg-slate-100 text-slate-800', 'border' => 'border-t-slate-400'],
                };
                $cannotDelete = ($member->active_orders_count ?? 0) > 0 || ($member->pending_collections_count ?? 0) > 0;
            @endphp
            <div class="contained-card bg-white rounded-2xl p-5 border border-slate-200 border-t-4 {{ $roleMeta['border'] }} shadow-sm flex flex-col justify-between gap-4 hover:border-slate-300 transition">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl {{ $roleMeta['avatar'] }} flex items-center justify-center font-black text-base shrink-0">
                                {{ strtoupper(mb_substr($member->name, 0, 2, 'UTF-8')) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-black text-slate-900 text-base leading-snug truncate">{{ $member->name }}</h3>
                                <p class="text-xs text-slate-500 font-mono truncate">{{ $member->email }}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider border shrink-0 {{ $roleMeta['badge'] }}">
                            {{ $roleMeta['icon'] }} {{ $member->role_label }}
                        </span>
                    </div>

                    <!-- Permission Scope Pill -->
                    <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600">
                        <span class="font-extrabold text-slate-800">Permiso:</span> {{ $member->role_access_summary }}
                    </div>

                    <!-- Role-specific metrics -->
                    @if($member->isWaiter())
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="bg-slate-50 p-2 rounded-xl border border-slate-100">
                                <span class="block text-[9px] uppercase font-bold text-slate-400">Comandas</span>
                                <span class="text-base font-black text-slate-800 tabular-nums">{{ $member->orders_count }}</span>
                            </div>
                            <div class="bg-amber-50 p-2 rounded-xl border border-amber-100">
                                <span class="block text-[9px] uppercase font-bold text-amber-600">En Curso</span>
                                <span class="text-base font-black text-amber-700 tabular-nums">{{ $member->active_orders_count }}</span>
                            </div>
                            <div class="bg-emerald-50 p-2 rounded-xl border border-emerald-100">
                                <span class="block text-[9px] uppercase font-bold text-emerald-600">Ventas</span>
                                <span class="text-xs sm:text-sm font-black text-emerald-700 font-mono tabular-nums">S/. {{ number_format($member->total_sales ?? 0, 2) }}</span>
                            </div>
                        </div>
                    @elseif($member->isCashier())
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="bg-teal-50 p-2.5 rounded-xl border border-teal-100">
                                <span class="block text-[9px] uppercase font-bold text-teal-700">Cobros Aceptados</span>
                                <span class="text-base font-black text-teal-900 tabular-nums">{{ $member->received_collections_count ?? 0 }}</span>
                            </div>
                            <div class="bg-emerald-50 p-2.5 rounded-xl border border-emerald-100">
                                <span class="block text-[9px] uppercase font-bold text-emerald-700">Ingresado a Caja</span>
                                <span class="text-sm font-black text-emerald-800 font-mono tabular-nums">S/. {{ number_format($member->total_cash_received ?? 0, 2) }}</span>
                            </div>
                        </div>
                    @elseif($member->isCook())
                        <div class="p-2.5 rounded-xl bg-orange-50/70 border border-orange-200/70 text-xs text-orange-900 font-semibold flex items-center justify-between">
                            <span>👨‍🍳 Estación Asignada</span>
                            <span class="font-black">Cocina (KDS)</span>
                        </div>
                    @elseif($member->isBartender())
                        <div class="p-2.5 rounded-xl bg-cyan-50/70 border border-cyan-200/70 text-xs text-cyan-900 font-semibold flex items-center justify-between">
                            <span>🍹 Estación Asignada</span>
                            <span class="font-black">Barra / Bebidas</span>
                        </div>
                    @endif
                </div>

                <!-- Card Footer Actions -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <span class="text-xs text-emerald-700 font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Activo
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button type="button"
                                data-no-spinner="1"
                                @click="openEdit({{ json_encode(['id' => $member->id, 'name' => $member->name, 'email' => $member->email, 'role' => $member->role]) }})"
                                class="touch-target inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Modificar</span>
                        </button>

                        <form method="POST" action="{{ route('admin.staff.delete', $member) }}" onsubmit="return confirm('¿Seguro que deseas eliminar a {{ addslashes($member->name) }} ({{ $member->role_label }})?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="touch-target p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                    title="{{ $cannotDelete ? 'Tiene comandas activas o cobros pendientes de caja' : 'Eliminar Personal' }}"
                                    {{ $cannotDelete ? 'disabled' : '' }}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <span class="text-4xl">👥</span>
                <h3 class="font-bold text-slate-800 text-base mt-2">No hay personal registrado en este rol</h3>
                <p class="text-xs text-slate-500 mt-1">Haz clic en "Registrar Personal" para crear cuentas de Mozos, Cocineros, Bartenders o Cajeros.</p>
            </div>
        @endforelse
    </div>

    <!-- CREATE STAFF MODAL -->
    <div x-show="showCreateModal" x-cloak @keydown.escape.window="showCreateModal = false" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60">
        <div @click.outside="showCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>➕</span> Registrar Nuevo Personal
                </h2>
                <button type="button" data-no-spinner="1" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Rol en el Sistema *</label>
                    <select name="role" x-model="createRole" required class="touch-target w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="waiter">🍽️ Mozo (Salón y Comandas)</option>
                        <option value="cook">👨‍🍳 Cocinero (Monitor Cocina KDS)</option>
                        <option value="bartender">🍹 Bartender (Monitor Bar)</option>
                        <option value="cashier">💰 Cajero (Módulo de Caja y Reporte Diario)</option>
                    </select>
                    <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                        <strong class="text-slate-800">🔐 Permiso asignado:</strong>
                        <span x-text="rolePermissions[createRole]"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Completo *</label>
                    <input type="text" name="name" required placeholder="Ej. Valeria Torres" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo Electrónico (Login) *</label>
                    <input type="email" name="email" required placeholder="usuario@restaurante.com" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Contraseña Inicial *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-no-spinner="1" @click="showCreateModal = false" class="touch-target px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs cursor-pointer">Cancelar</button>
                    <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-md transition cursor-pointer">Registrar Personal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT STAFF MODAL -->
    <div x-show="showEditModal" x-cloak @keydown.escape.window="showEditModal = false" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60">
        <div @click.outside="showEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <span>✏️</span> Modificar Personal
                </h2>
                <button type="button" data-no-spinner="1" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl cursor-pointer">&times;</button>
            </div>

            <form :action="'/admin/personal/' + editMember.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Rol en el Sistema *</label>
                    <select name="role" x-model="editMember.role" required class="touch-target w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="waiter">🍽️ Mozo (Salón y Comandas)</option>
                        <option value="cook">👨‍🍳 Cocinero (Monitor Cocina KDS)</option>
                        <option value="bartender">🍹 Bartender (Monitor Bar)</option>
                        <option value="cashier">💰 Cajero (Módulo de Caja y Reporte Diario)</option>
                    </select>
                    <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                        <strong class="text-slate-800">🔐 Permiso asignado:</strong>
                        <span x-text="rolePermissions[editMember.role]"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Completo *</label>
                    <input type="text" name="name" x-model="editMember.name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo Electrónico (Login) *</label>
                    <input type="email" name="email" x-model="editMember.email" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nueva Contraseña (Opcional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Dejar en blanco si no deseas cambiarla" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" data-no-spinner="1" @click="showEditModal = false" class="touch-target px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100 font-semibold text-xs cursor-pointer">Cancelar</button>
                    <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-black text-xs shadow-md transition cursor-pointer">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
