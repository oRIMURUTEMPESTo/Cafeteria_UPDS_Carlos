@extends('layouts.app')

@section('title', 'Pedido #' . $order->order_number . ' - Cafetería UPDS')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-8">
                <!-- Header del pedido -->
                <div class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        🎉 ¡Pedido Confirmado!
                    </h1>
                    <p class="text-lg text-gray-600">
                        Pedido #{{ $order->order_number }}
                    </p>
                    
                    <!-- Estado del pedido -->
                    <div class="mt-4">
                        @php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'confirmed' => 'bg-blue-100 text-blue-800',
                                'preparing' => 'bg-orange-100 text-orange-800',
                                'ready' => 'bg-green-100 text-green-800',
                                'completed' => 'bg-gray-100 text-gray-800',
                                'cancelled' => 'bg-red-100 text-red-800'
                            ];
                            
                            $statusTexts = [
                                'pending' => '⏳ Pendiente de confirmación',
                                'confirmed' => '✅ Confirmado',
                                'preparing' => '👨‍🍳 En preparación',
                                'ready' => '🔔 Listo para recoger',
                                'completed' => '✅ Completado',
                                'cancelled' => '❌ Cancelado'
                            ];
                        @endphp
                        
                        <span class="px-4 py-2 rounded-full text-sm font-medium {{ $statusColors[$order->status] }}">
                            {{ $statusTexts[$order->status] }}
                        </span>
                    </div>
                </div>

                <!-- Información del pedido -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <!-- Detalles generales -->
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">📋 Detalles del Pedido</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Fecha:</span>
                                <span class="font-medium">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            
                            @if($order->scheduled_for)
                            <div class="flex justify-between">
                                <span class="text-gray-600">Programado para:</span>
                                <span class="font-medium text-blue-600">
                                    {{ $order->scheduled_for->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            @endif
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Estado de pago:</span>
                                @if($order->payment_status === 'paid')
                                    <span class="font-medium text-green-600">✅ Pagado</span>
                                @elseif($order->payment_status === 'pending')
                                    <span class="font-medium text-yellow-600">⏳ Verificando pago</span>
                                @elseif($order->payment_status === 'rejected')
                                    <span class="font-medium text-red-600">❌ Pago rechazado</span>
                                @elseif($order->payment_status === 'refunded')
                                    <span class="font-medium text-blue-600">💸 Pago reembolsado</span>
                                @else
                                    <span class="font-medium text-gray-600">⚠️ Estado desconocido</span>
                                @endif
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Método de pago:</span>
                                <span class="font-medium">📱 QR</span>
                            </div>
                        </div>
                    </div>

                    <!-- Datos de facturación -->
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">📄 Datos de Facturación</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">NIT/CI:</span>
                                <span class="font-medium">{{ $order->nit }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Nombre:</span>
                                <span class="font-medium">{{ $order->nombre_factura }}</span>
                            </div>
                            
                            @if($order->comprobante_pago)
                            <div class="mt-4">
                                <span class="text-gray-600 block mb-2">Comprobante de pago:</span>
                                <img src="{{ asset('storage/' . $order->comprobante_pago) }}" 
                                     alt="Comprobante de pago" 
                                     class="max-w-32 h-auto rounded-lg border border-gray-200 cursor-pointer"
                                     onclick="openImageModal('{{ asset('storage/' . $order->comprobante_pago) }}')">
                                <p class="text-xs text-gray-500 mt-1">Haz clic para ampliar</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Items del pedido -->
                <div class="bg-gray-50 rounded-lg p-6 mb-8">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">🛒 Items del Pedido</h3>
                    
                    <div class="space-y-3">
                        @foreach($order->orderItems as $item)
                        <div class="flex justify-between items-center bg-white rounded-lg p-4">
                            <div class="flex items-center space-x-4">
                                @if($item->menuItem->image)
                                <img src="{{ asset('storage/' . $item->menuItem->image) }}" 
                                     alt="{{ $item->menuItem->name }}" 
                                     class="w-12 h-12 object-cover rounded-lg">
                                @else
                                <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center">
                                    <span class="text-gray-400 text-xl">🍽️</span>
                                </div>
                                @endif
                                
                                <div>
                                    <h4 class="font-medium text-gray-800">{{ $item->menuItem->name }}</h4>
                                    <p class="text-sm text-gray-600">
                                        Bs. {{ number_format($item->unit_price, 2) }} × {{ $item->quantity }}
                                    </p>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <span class="font-semibold text-gray-800">
                                    Bs. {{ number_format($item->total_price, 2) }}
                                </span>
                            </div>
                        </div>
                        @endforeach
                        
                        <!-- Total -->
                        <div class="border-t pt-4 mt-4">
                            <div class="flex justify-between items-center text-xl font-bold">
                                <span>Total a pagar:</span>
                                <span class="text-green-600">Bs. {{ number_format($order->total_amount, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notas especiales -->
                @if($order->special_notes || $order->comentarios)
                <div class="bg-blue-50 rounded-lg p-6 mb-8">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">📝 Notas y Comentarios</h3>
                    
                    @if($order->special_notes)
                    <div class="mb-4">
                        <h4 class="font-medium text-gray-700 mb-2">Notas para la cocina:</h4>
                        <p class="text-gray-600 bg-white rounded-lg p-3">{{ $order->special_notes }}</p>
                    </div>
                    @endif
                    
                    @if($order->comentarios)
                    <div>
                        <h4 class="font-medium text-gray-700 mb-2">Comentarios adicionales:</h4>
                        <p class="text-gray-600 bg-white rounded-lg p-3">{{ $order->comentarios }}</p>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Estado del pago -->
                @if($order->payment_status === 'pending')
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-8">
                    <div class="flex items-center">
                        <div class="text-yellow-400 mr-3">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-medium text-yellow-800">Verificando tu pago</h3>
                            <p class="text-yellow-700 mt-1">
                                Estamos verificando tu comprobante de pago. Te notificaremos cuando esté confirmado.
                                El proceso puede tomar entre 5-15 minutos.
                            </p>
                        </div>
                    </div>
                </div>
                @elseif($order->payment_status === 'rejected')
                <div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-8">
                    <div class="flex items-center">
                        <div class="text-red-400 mr-3">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-5h2v2h-2v-2zm0-6h2v4h-2V7z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-medium text-red-800">Pago rechazado</h3>
                            <p class="text-red-700 mt-1">
                                Tu pago no fue recibido o no pudo verificarse. Por favor vuelve a intentarlo o contacta con administración.
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Acciones -->
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="{{ route('orders.index') }}" 
                       class="flex-1 bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg text-center transition-colors">
                        📋 Ver todos mis pedidos
                    </a>
                    
                    <a href="{{ route('menu.index') }}" 
                       class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg text-center transition-colors">
                        🛒 Seguir comprando
                    </a>
                    
                    @if(in_array($order->status, ['pending', 'confirmed']) && 
                        (!$order->scheduled_for || $order->scheduled_for->diffInMinutes(now()) > 30))
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="flex-1">
                        @csrf
                        @method('PATCH')
                        <button type="submit" 
                                onclick="return confirm('¿Estás seguro de que quieres cancelar este pedido?')"
                                class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-6 rounded-lg transition-colors">
                            ❌ Cancelar pedido
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div> 

<!-- Modal para ampliar imagen -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-2xl max-h-[90vh] overflow-auto">
        <div class="p-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Comprobante de Pago</h3>
                <button onclick="closeImageModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <img id="modalImage" src="" alt="Comprobante de pago" class="w-full h-auto rounded-lg">
        </div>
    </div>
</div>

<script>
function openImageModal(imageSrc) {
    document.getElementById('modalImage').src = imageSrc;
    document.getElementById('imageModal').classList.remove('hidden');
}

function closeImageModal() {
    document.getElementById('imageModal').classList.add('hidden');
}

// Cerrar modal al hacer clic fuera de la imagen
document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeImageModal();
    }
});
</script>
@endsection
