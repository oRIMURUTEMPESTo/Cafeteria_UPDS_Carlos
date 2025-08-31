{{-- resources/views/menu/index.blade.php - VERSIÓN DEBUG --}}
@extends('layouts.app')

@section('title', 'Menú del Día')

@section('content')
<!-- Meta tag CSRF directamente aquí por si no está en el layout -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">
                🍽️ Menú del Día
            </h1>
            <p class="text-xl text-gray-600">
                📅 {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
            </p>
            <p class="text-lg text-orange-600 mt-2">
                🕐 Horario de atención: 8:30 AM - 6:00 PM
            </p>
        </div>

        <!-- Categories -->
        @foreach($categories as $category)
            @if($category->menuItems->count() > 0)
                <div class="mb-12">
                    <!-- Category Header -->
                    <div class="bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-lg p-6 mb-6">
                        <h2 class="text-2xl font-bold flex items-center">
                            {{ $category->icon }} {{ $category->name }}
                        </h2>
                        <p class="text-orange-100 mt-2">{{ $category->description }}</p>
                    </div>

                    <!-- Menu Items Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($category->menuItems as $item)
                            <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition duration-300 overflow-hidden">
                                <!-- Item Image con botón de favoritos -->
                                <div class="relative bg-gradient-to-br from-orange-400 to-red-500 h-48 flex items-center justify-center">
                                    <span class="text-6xl">🍽️</span>
                                    
                                    <!-- Botón de favoritos -->
                                    @auth
                                        <div class="absolute top-2 right-2">
                                            <button class="favorite-btn bg-white/90 hover:bg-white p-2 rounded-full shadow-md transition duration-150"
                                                    data-item-id="{{ $item->id }}"
                                                    data-item-name="{{ $item->name }}"
                                                    data-is-favorite="{{ isset($userFavoriteItems) && in_array($item->id, $userFavoriteItems) ? 'true' : 'false' }}">
                                                <span class="favorite-icon text-xl">
                                                    {{ isset($userFavoriteItems) && in_array($item->id, $userFavoriteItems) ? '❤️' : '🤍' }}
                                                </span>
                                            </button>
                                        </div>
                                    @endauth
                                </div>
                                
                                <div class="p-6">
                                    <h3 class="text-xl font-semibold text-gray-900 mb-2">{{ $item->name }}</h3>
                                    <p class="text-gray-600 mb-4">{{ $item->description }}</p>
                                    
                                    <!-- Price and Info -->
                                    <div class="flex justify-between items-center mb-4">
                                        <span class="text-2xl font-bold text-orange-600">{{ $item->formatted_price ?? '$' . $item->price }}</span>
                                        <div class="flex space-x-2 text-sm">
                                            @if($item->is_vegetarian)
                                                <span class="text-green-600">🌱 Vegetariano</span>
                                            @endif
                                            @if($item->is_vegan)
                                                <span class="text-green-600">🌿 Vegano</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Availability and Time -->
                                    <div class="mb-4 text-sm text-gray-500">
                                        <p>⏱️ Tiempo de preparación: {{ $item->preparation_time ?? 15 }} min</p>
                                        <p>📦 Disponible: {{ $item->available_quantity ?? 0 }} unidades</p>
                                    </div>

                                    <!-- Add to Cart Form -->
                                    @auth
                                        @if(($item->is_available ?? true) && ($item->available_quantity ?? 0) > 0)
                                            <form action="{{ route('cart.add', $item) }}" method="POST" class="flex space-x-2">
                                                @csrf
                                                <input type="number" name="quantity" min="1" max="{{ min($item->available_quantity ?? 10, 10) }}" 
                                                       value="1" class="flex-1 rounded-md border-gray-300 text-center">
                                                <button type="submit" 
                                                        class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-md font-medium transition duration-150">
                                                    🛒 Agregar
                                                </button>
                                            </form>
                                        @else
                                            <button disabled class="w-full bg-gray-300 text-gray-500 px-4 py-2 rounded-md">
                                                😢 Agotado
                                            </button>
                                        @endif
                                    @else
                                        <div class="text-center">
                                            <a href="{{ route('login') }}" 
                                               class="text-orange-600 hover:text-orange-800 font-medium">
                                                🔑 Inicia sesión para ordenar
                                            </a>
                                        </div>
                                    @endauth
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        @if($categories->isEmpty() || $categories->every(fn($cat) => $cat->menuItems->isEmpty()))
            <div class="text-center py-12">
                <p class="text-2xl text-gray-500">😴 No hay menú disponible en este momento</p>
                <p class="text-gray-400 mt-2">Vuelve más tarde para ver nuestras deliciosas opciones</p>
            </div>
        @endif
    </div>
</div>

<!-- Notificaciones -->
<div id="notifications-container" class="fixed top-4 right-4 z-50"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== favoriteItems SCRIPT LOADED ===');

    @auth
    const favoriteButtons = document.querySelectorAll('.favorite-btn');
    console.log('Found favorite buttons:', favoriteButtons.length);

    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (!csrfToken) {
        console.error('CSRF token not found!');
        showNotification('Error: Token CSRF no encontrado', 'error');
        return;
    }

    favoriteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const itemId = this.dataset.itemId;
            const itemName = this.dataset.itemName;
            const isFavorite = this.dataset.isFavorite === 'true';

            if (isFavorite) {
                removeFavorite(itemId, itemName, this);
            } else {
                addTofavoriteItems(itemId, itemName, this);
            }
        });
    });

    function addTofavoriteItems(itemId, itemName, button) {
        button.disabled = true;
        const originalIcon = button.querySelector('.favorite-icon').textContent;
        button.querySelector('.favorite-icon').textContent = '⏳';

        fetch(`/menu/${itemId}/favorito`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ quantity: 1 })
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                button.dataset.isFavorite = 'true';
                button.querySelector('.favorite-icon').textContent = '❤️';
                showNotification(
                    data.message || `"${itemName}" añadido a favoritos`,
                    'success',
                    '{{ route("favoriteItems.index") }}'
                );
            } else {
                button.querySelector('.favorite-icon').textContent = originalIcon;
                showNotification(data.message || 'Error al añadir a favoritos', 'error');
            }
        })
        .catch(error => {
            console.error('Add error:', error);
            button.querySelector('.favorite-icon').textContent = originalIcon;
            showNotification('Error de conexión al añadir a favoritos', 'error');
        })
        .finally(() => {
            button.disabled = false;
        });
    }

    function removeFavorite(itemId, itemName, button) {
        if (!confirm(`¿Estás seguro de que quieres remover "${itemName}" de favoritos?`)) return;

        button.disabled = true;
        const originalIcon = button.querySelector('.favorite-icon').textContent;
        button.querySelector('.favorite-icon').textContent = '⏳';

        fetch(`/menu/${itemId}/favorito`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                button.dataset.isFavorite = 'false';
                button.querySelector('.favorite-icon').textContent = '🤍';
                showNotification(data.message || `"${itemName}" removido de favoritos`, 'success');
            } else {
                button.querySelector('.favorite-icon').textContent = originalIcon;
                showNotification(data.message || 'Error al remover de favoritos', 'error');
            }
        })
        .catch(error => {
            console.error('Remove error:', error);
            button.querySelector('.favorite-icon').textContent = originalIcon;
            showNotification('Error de conexión al remover de favoritos', 'error');
        })
        .finally(() => {
            button.disabled = false;
        });
    }

    // Función de notificación con botón animado “Ver favoritos”
    function showNotification(message, type, link = null) {
        const container = document.getElementById('notifications-container');
        if (!container) return;

        const notification = document.createElement('div');
        notification.className = `mb-4 p-4 rounded-lg shadow-lg transform transition-all duration-300 max-w-sm ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        } flex items-center justify-between`;

        const msgSpan = document.createElement('span');
        msgSpan.textContent = message;
        notification.appendChild(msgSpan);

        if (link) {
            const linkBtn = document.createElement('a');
            linkBtn.href = link;
            linkBtn.textContent = 'Ver favoritos';
            linkBtn.className = 'ml-4 bg-white text-green-600 px-3 py-1 rounded font-semibold text-sm transform transition duration-200 hover:scale-105 hover:bg-gray-100';
            
            // Animación inicial
            linkBtn.style.transform = 'scale(0.8)';
            linkBtn.style.opacity = '0';
            notification.appendChild(linkBtn);

            setTimeout(() => {
                linkBtn.style.transform = 'scale(1)';
                linkBtn.style.opacity = '1';
            }, 150);
        }

        // Animación notificación
        notification.style.transform = 'translateX(100%)';
        notification.style.opacity = '0';
        container.appendChild(notification);

        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
            notification.style.opacity = '1';
        }, 100);

        // Ocultar después de 4s
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            notification.style.opacity = '0';
            setTimeout(() => {
                if (container.contains(notification)) container.removeChild(notification);
            }, 300);
        }, 4000);
    }

    @else
    console.log('User not authenticated, skipping favoriteItems script');
    @endauth
});
</script>


@endsection