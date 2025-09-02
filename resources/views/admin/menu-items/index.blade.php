{{-- filepath: resources/views/admin/menu-items/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Gestionar Menú')

@section('content')
<div class="max-w-4xl mx-auto py-8">
    <h2 class="text-2xl font-bold mb-6">Gestionar Menú</h2>

    <!-- Notificación de éxito -->
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    <!-- Formulario para agregar nuevo item -->
    <form action="{{ route('admin.gestion.store') }}" method="POST" class="mb-8 bg-white p-6 rounded shadow">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
            <input type="text" name="name" class="form-input" placeholder="Nombre del producto" required>
            <input type="number" name="price" class="form-input" placeholder="Precio" required step="0.01">
            <input type="number" name="available_quantity" class="form-input" placeholder="Cantidad" required min="0">
            <input type="text" name="description" class="form-input" placeholder="Descripción" required>
            <select name="category_id" class="form-input" required>
                <option value="">Seleccione categoría</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Agregar Producto</button>
    </form>

    <!-- Listado de productos -->
    <table class="min-w-full bg-white rounded shadow">
        <thead>
            <tr>
                <th class="px-4 py-2">Nombre</th>
                <th class="px-4 py-2">Precio</th>
                <th class="px-4 py-2">Cantidad Actual</th>
                <th class="px-4 py-2">Modificar Cantidad</th>
                <th class="px-4 py-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach($menuItems as $item)
            <tr>
                <td class="px-4 py-2">{{ $item->name }}</td>
                <td class="px-4 py-2">Bs. {{ number_format($item->price, 2) }}</td>
                <td class="px-4 py-2 font-bold text-blue-700">{{ $item->available_quantity }}</td>
                <td class="px-4 py-2">
                    <form action="{{ route('admin.gestion.update', $item->id) }}" method="POST" class="flex items-center">
                        @csrf
                        @method('PUT')
                        <input type="number" name="available_quantity" value="{{ $item->available_quantity }}" min="0" class="form-input w-20 mr-2">
                        <button type="submit" class="bg-green-600 text-white px-2 py-1 rounded">Aceptar</button>
                    </form>
                </td>
                <td class="px-4 py-2">
                    <form action="{{ route('admin.gestion.destroy', $item->id) }}" method="POST" onsubmit="return confirm('¿Eliminar este producto?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded">Eliminar</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
