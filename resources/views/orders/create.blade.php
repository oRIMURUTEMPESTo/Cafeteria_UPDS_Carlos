{{-- resources/views/orders/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Crear Pedido')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-8">
                <!-- Header -->
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">🛒 Revisar Carrito</h1>
                    <p class="text-gray-600">Revisa tus productos antes de proceder al pago</p>
                </div>

                @if(empty($items))
                    <!-- Carrito vacío -->
                    <div class="text-center py-12">
                        <div class="text-gray-400 mb-4">
                            <svg class="mx-auto h-24 w-24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.5 6M7 13l-1.5-6M20 13v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6m16 0v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Tu carrito está vacío</h3>
                        <p class="text-gray-500 mb-6">Agrega algunos productos deliciosos a tu carrito</p>
                        <a href="{{ route('menu.index') }}" 
                           class="bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 text-white font-bold py-3 px-6 rounded transition duration-150">
                            Ver Menú
                        </a>
                    </div>
                @else
                    <!-- Order Items -->
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">📋 Productos en tu carrito</h2>
                        
                        @foreach($items as $item)
                            <div class="flex justify-between items-center py-4 border-b border-gray-200">
                                <div class="flex-1">
                                    <h3 class="font-medium text-gray-900">{{ $item['item']->name }}</h3>
                                    <p class="text-sm text-gray-600">{{ $item['item']->description }}</p>
                                    <div class="flex items-center mt-2">
                                        <span class="text-sm text-orange-600 font-medium">
                                            {{ $item['item']->formatted_price }} × {{ $item['quantity'] }}
                                        </span>
                                        <span class="ml-4 text-xs text-gray-500">
                                            ⏱️ ~{{ $item['item']->preparation_time }} min
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-gray-900">
                                        Bs. {{ number_format($item['subtotal'], 2) }}
                                    </p>
                                    <form action="{{ route('cart.remove', $item['item']) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm mt-1">
                                            🗑️ Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach

                        <!-- Total -->
                        <div class="py-6 border-t-2 border-gray-300">
                            <div class="flex justify-between items-center">
                                <span class="text-xl font-semibold text-gray-900">💰 Total:</span>
                                <span class="text-2xl font-bold text-orange-600">
                                    Bs. {{ number_format($total, 2) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional opcional -->
                    <div class="mb-8 bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">📝 Información adicional (opcional)</h3>
                        
                        <form id="additional-info-form" class="space-y-4">
                            <!-- Notas especiales -->
                            <div>
                                <label for="special_notes" class="block text-sm font-medium text-gray-700 mb-2">
                                    Notas especiales para tu pedido
                                </label>
                                <textarea id="special_notes" name="special_notes" rows="3" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500"
                                          placeholder="Ej: Sin cebolla, extra queso, sin picante, etc.">{{ old('special_notes') }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">
                                    💡 Estas notas se incluirán en tu pedido
                                </p>
                            </div>

                            <!-- Hora programada -->
                            <div>
                                <label for="scheduled_for" class="block text-sm font-medium text-gray-700 mb-2">
                                    ⏰ Programar para más tarde
                                </label>
                                <input type="datetime-local" id="scheduled_for" name="scheduled_for"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-orange-500 focus:border-orange-500"
                                       min="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}"
                                       max="{{ now()->addHours(8)->format('Y-m-d\TH:i') }}"
                                       value="{{ old('scheduled_for') }}">
                                <p class="mt-1 text-xs text-gray-500">
                                    💡 Si no seleccionas hora, prepararemos tu pedido de inmediato
                                </p>
                            </div>
                        </form>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="{{ route('menu.index') }}" 
                           class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-4 px-6 rounded-lg text-center transition duration-150">
                            ← Seguir Comprando
                        </a>
                        
                        <!-- ✅ BOTÓN ACTUALIZADO - Redirige a la página de pago QR -->
                        <a href="{{ route('orders.payment') }}" 
                           onclick="saveAdditionalInfo()"
                           class="flex-1 bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 text-white font-bold py-4 px-6 rounded-lg text-center transition duration-150">
                            💳 Proceder al Pago
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
// Guardar información adicional en sessionStorage para pasarla a la página de pago
function saveAdditionalInfo() {
    const specialNotes = document.getElementById('special_notes').value;
    const scheduledFor = document.getElementById('scheduled_for').value;
    
    if (specialNotes) {
        sessionStorage.setItem('special_notes', specialNotes);
    }
    if (scheduledFor) {
        sessionStorage.setItem('scheduled_for', scheduledFor);
    }
}
</script>
@endsection