{{-- resources/views/favoriteItems/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Mis Favoritos')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-gradient-to-r from-pink-500 to-red-500 rounded-lg shadow-xl p-8 mb-8 text-white">
            <h1 class="text-4xl font-bold mb-2">💖 Mis Productos Favoritos</h1>
            <p class="text-pink-100 text-lg">Los productos que más te gustan, en un solo lugar.</p>
        </div>

        @if($favoriteItems->count() > 0)
            <div class="bg-white rounded-lg shadow-lg p-6 md:p-8">
                <div class="mb-6 flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-900">📋 Mis Items Favoritos ({{ $favoriteItems->count() }})</h2>
                    <a href="{{ route('favoriteItems.load-all') }}" class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-lg font-medium transition">
                        🛒 Cargar Todos al Carrito
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($favoriteItems as $favoriteItem)
                        <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition duration-300 overflow-hidden border" id="favorite-{{ $favoriteItem->id }}">
                            <div class="relative bg-gradient-to-br from-orange-400 to-red-500 h-32 flex items-center justify-center">
                                <span class="text-4xl">🍽️</span>
                            </div>
                            
                            <div class="p-4">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ $favoriteItem->menuItem->name }}</h3>
                                <p class="text-gray-600 mb-3 text-sm">{{ Str::limit($favoriteItem->menuItem->description, 80) }}</p>
                                
                                <div class="flex justify-between items-center mb-4">
                                    <span class="text-xl font-bold text-orange-600">
                                        {{ $favoriteItem->menuItem->formatted_price ?? 'Bs' . $favoriteItem->menuItem->price }}
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        Cantidad: {{ $favoriteItem->quantity }}
                                    </span>
                                </div>
                                
                                <div class="mb-4">
                                    @if($favoriteItem->menuItem->is_available && $favoriteItem->menuItem->available_quantity >= $favoriteItem->quantity)
                                        <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">
                                            ✅ Disponible
                                        </span>
                                    @else
                                        <span class="inline-block bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">
                                            ❌ No disponible
                                        </span>
                                    @endif
                                </div>
                                
                                <div class="flex gap-2">
                                    @if($favoriteItem->menuItem->is_available && $favoriteItem->menuItem->available_quantity >= $favoriteItem->quantity)
                                        <form action="{{ route('cart.add', $favoriteItem->menuItem) }}" method="POST" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="quantity" value="{{ $favoriteItem->quantity }}">
                                            <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded-md text-sm font-medium transition">
                                                🛒 Al Carrito
                                            </button>
                                        </form>
                                    @endif
                                    
                                    <button onclick="removeFavoriteItem({{ $favoriteItem->id }}, '{{ $favoriteItem->menuItem->name }}')"
                                            class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-md text-sm font-medium transition">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="text-center py-12 bg-white rounded-lg shadow-md">
                <div class="text-8xl mb-6">💔</div>
                <h3 class="text-3xl font-semibold text-gray-900 mb-4">Tu lista de favoritos está vacía</h3>
                <p class="text-gray-600 mb-8">Ve al menú y presiona el corazón 🤍 en tus productos preferidos.</p>
                <a href="{{ route('menu.index') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-3 rounded-lg font-medium transition">🍽️ Explorar Menú</a>
            </div>
        @endif
    </div>
</div>

<script>
function removeFavoriteItem(favoriteItemId, itemName) {
    if (!confirm(`¿Estás seguro de que quieres eliminar "${itemName}" de favoritos?`)) {
        return;
    }
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    fetch(`/favoritos/${favoriteItemId}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remover el elemento del DOM con animación
            const favoriteElement = document.getElementById(`favorite-${favoriteItemId}`);
            if (favoriteElement) {
                favoriteElement.style.opacity = '0';
                favoriteElement.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    favoriteElement.remove();
                    
                    // Verificar si no quedan favoritos
                    const remainingfavoriteItems = document.querySelectorAll('[id^="favorite-"]');
                    if (remainingfavoriteItems.length === 0) {
                        location.reload(); // Recargar para mostrar mensaje de "lista vacía"
                    }
                }, 300);
            }
            
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error al eliminar el favorito', 'error');
    });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 transition-all duration-300 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (document.body.contains(notification)) {
            document.body.removeChild(notification);
        }
    }, 4000);
}
</script>
@endsection