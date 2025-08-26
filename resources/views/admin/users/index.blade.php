@extends('layouts.app')

@section('title', 'Gestión de Usuarios')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-lg shadow-xl p-6 mb-8 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold mb-2">👥 Gestión de Usuarios</h1>
                    <p class="text-blue-100">Administra estudiantes y personal de la cafetería</p>
                </div>
                <a href="{{ route('admin.dashboard') }}" 
                   class="bg-white bg-opacity-20 hover:bg-opacity-30 px-4 py-2 rounded-lg transition duration-300">
                    ← Volver al Panel
                </a>
            </div>
        </div>

        <!-- Messages -->
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                {{ session('error') }}
            </div>
        @endif

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-green-500 mr-4">👨‍🎓</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Estudiantes</h3>
                        <p class="text-2xl font-bold text-green-600">
                            {{ $users->filter(function($user) { return $user->hasRole('student'); })->count() }}
                        </p>
                        <p class="text-sm text-gray-500">Usuarios estudiantes</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-blue-500 mr-4">👨‍💼</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Administradores</h3>
                        <p class="text-2xl font-bold text-blue-600">
                            {{ $users->filter(function($user) { return $user->hasRole('admin'); })->count() }}
                        </p>
                        <p class="text-sm text-gray-500">Personal administrativo</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-orange-500 mr-4">👨‍🍳</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Cocina</h3>
                        <p class="text-2xl font-bold text-orange-600">
                            {{ $users->filter(function($user) { return $user->hasRole('kitchen'); })->count() }}
                        </p>
                        <p class="text-sm text-gray-500">Personal de cocina</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-gray-500 mr-4">👤</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Total</h3>
                        <p class="text-2xl font-bold text-gray-600">{{ $users->count() }}</p>
                        <p class="text-sm text-gray-500">Usuarios registrados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-xl font-semibold text-gray-900 flex items-center">
                    📋 Lista de Usuarios ({{ $users->count() }} usuarios)
                </h3>
            </div>
            
            @if($users->isEmpty())
                <div class="text-center py-12">
                    <div class="text-4xl mb-4">👤</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No hay usuarios registrados</h3>
                    <p class="text-gray-500">Los usuarios aparecerán aquí cuando se registren</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usuario</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Roles</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pedidos</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registro</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($users as $user)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                                    @if($user->hasRole('admin'))
                                                        <span class="text-blue-600">👨‍💼</span>
                                                    @elseif($user->hasRole('kitchen'))
                                                        <span class="text-orange-600">👨‍🍳</span>
                                                    @else
                                                        <span class="text-green-600">👨‍🎓</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                                <div class="text-sm text-gray-500">ID: {{ $user->id }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">{{ $user->email }}</div>
                                        @if($user->student_code)
                                            <div class="text-xs text-gray-500">Código: {{ $user->student_code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse($user->roles as $role)
                                                @if($role->name === 'admin')
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                        {{ $role->display_name ?? 'Administrador' }}
                                                    </span>
                                                @elseif($role->name === 'kitchen')
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                                        {{ $role->display_name ?? 'Cocina' }}
                                                    </span>
                                                @elseif($role->name === 'student')
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        {{ $role->display_name ?? 'Estudiante' }}
                                                    </span>
                                                @endif
                                            @empty
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    Sin rol
                                                </span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ $user->orders_count ?? 0 }} pedidos
                                        @if($user->orders_count > 0)
                                            <div class="text-xs text-gray-500">
                                                Último: {{ optional($user->orders->first())->created_at?->diffForHumans() ?? 'N/A' }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $user->created_at ? $user->created_at->locale('es')->isoFormat('D MMM YYYY') : 'N/A' }}
                                        <div class="text-xs">
                                            {{ $user->created_at ? $user->created_at->diffForHumans() : '' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($user->email_verified_at)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                ✅ Verificado
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                ⏳ Pendiente
                                            </span>
                                        @endif
                                        
                                        @if($user->status === 'active')
                                            <div class="text-xs text-green-600 mt-1">Activo</div>
                                        @elseif($user->status === 'inactive')
                                            <div class="text-xs text-gray-500 mt-1">Inactivo</div>
                                        @elseif($user->status === 'suspended')
                                            <div class="text-xs text-red-500 mt-1">Suspendido</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Action Info -->
        <div class="mt-8 flex justify-center">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-center max-w-md">
                <div class="text-blue-600 mb-2">🚀</div>
                <p class="text-sm text-blue-700 font-medium">Gestión avanzada próximamente</p>
                <p class="text-xs text-blue-600 mt-1">
                    Edición de usuarios, asignación de roles, y más funcionalidades en desarrollo
                </p>
            </div>
        </div>
    </div>
</div>
@endsection