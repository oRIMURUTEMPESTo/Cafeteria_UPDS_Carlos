{{-- resources/views/orders/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Mis Pedidos')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">📋 Mis Pedidos</h1>
            <p class="text-xl text-gray-600">Historial de tus pedidos en Cafetería UPDS</p>
        </div>

        @if($orders->isEmpty())
            <!-- Empty State -->
            <div class="bg-white rounded-lg shadow-md p-12 text-center">
                <div class="text-6xl mb-4">🍽️</div>
                <h2 class="text-2xl font-semibold text-gray-700 mb-2">¡Aún no tienes pedidos!</h2>
                <p class="text-gray-500 mb-6">¿Qué tal si empiezas ordenando algo delicioso?</p>
                <a href="{{ route('menu.index') }}" 
                   class="bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 text-white font-bold py-3 px-6 rounded-lg transition duration-150">
                    🍽️ Ver Menú
                </a>
            </div>
        @else
            <!-- Orders List -->
            <div class="space-y-6">
                @foreach($orders as $order)
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="px-6 py-4 bg-gradient-to-r from-orange-500 to-red-600 text-white">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h3 class="text-xl font-semibold">🧾 Pedido {{ $order->order_number }}</h3>
                                    <p class="text-orange-100">
                                        📅 {{ $order->created_at->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY [a las] HH:mm') }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold">{{ $order->formatted_total }}</p>
                                    <div class="flex items-center space-x-2">
                                        @switch($order->status)
                                            @case('pending')
                                                <span class="bg-yellow-500 text-white px-3 py-1 rounded-full text-sm">
                                                    ⏳ Pendiente
                                                </span>
                                                @break
                                            @case('confirmed')
                                                <span class="bg-blue-500 text-white px-3 py-1 rounded-full text-sm">
                                                    ✅ Confirmado
                                                </span>
                                                @break
                                            @case('preparing')
                                                <span class="bg-orange-500 text-white px-3 py-1 rounded-full text-sm">
                                                    👨‍🍳 Preparando
                                                </span>
                                                @break
                                            @case('ready')
                                                <span class="bg-green-500 text-white px-3 py-1 rounded-full text-sm">
                                                    🎉 Listo
                                                </span>
                                                @break
                                            @case('completed')
                                                <span class="bg-gray-600 text-white px-3 py-1 rounded-full text-sm">
                                                    ✨ Completado
                                                </span>
                                                @break
                                            @case('cancelled')
                                                <span class="bg-red-600 text-white px-3 py-1 rounded-full text-sm">
                                                    ❌ Cancelado
                                                </span>
                                                @break
                                        @endswitch
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-6">
                            <!-- Scheduled Time -->
                            @if($order->scheduled_for)
                                <div class="mb-4 p-3 bg-blue-50 rounded-lg">
                                    <p class="text-blue-800 font-medium">
                                        ⏰ Programado para: {{ $order->scheduled_for->locale('es')->isoFormat('dddd, D [de] MMMM [a las] HH:mm') }}
                                    </p>
                                    @php
                                        $canModify = $order->scheduled_for->diffInMinutes(now()) > 30;
                                    @endphp
                                    @if(!$canModify && in_array($order->status, ['pending', 'confirmed']))
                                        <p class="text-sm text-orange-600 mt-1">
                                            ⚠️ Ya no se puede modificar (menos de 30 min para la hora programada)
                                        </p>
                                    @endif
                                </div>
                            @endif

                            <!-- Special Notes -->
                            @if($order->special_notes)
                                <div class="mb-4 p-3 bg-yellow-50 rounded-lg">
                                    <p class="text-yellow-800">
                                        <span class="font-medium">📝 Notas especiales:</span> {{ $order->special_notes }}
                                    </p>
                                </div>
                            @endif

                            <!-- Order Items -->
                            <div class="space-y-3">
                                @foreach($order->orderItems as $orderItem)
                                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                                        <div class="flex-1">
                                            <h4 class="font-medium text-gray-900">{{ $orderItem->menuItem->name }}</h4>
                                            <p class="text-sm text-gray-600">
                                                Cantidad: {{ $orderItem->quantity }} × Bs. {{ number_format($orderItem->unit_price, 2) }}
                                            </p>
                                            @if($orderItem->customizations)
                                                <p class="text-xs text-orange-600">
                                                    ✨ {{ $orderItem->customizations }}
                                                </p>
                                            @endif
                                        </div>
                                        <div class="text-right">
                                            <p class="font-medium">Bs. {{ number_format($orderItem->total_price, 2) }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Order Actions -->
                            <div class="mt-6 flex justify-end space-x-3">
                                <a href="{{ route('orders.show', $order) }}" 
                                   class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded-md text-sm font-medium transition duration-150">
                                    👁️ Ver Detalles
                                </a>
                                
                                @php
                                    // Determinar si se puede cancelar o modificar según las reglas de negocio
                                    $canCancel = false;
                                    $canModify = false;
                                    
                                    if (in_array($order->status, ['pending', 'confirmed'])) {
                                        if ($order->scheduled_for) {
                                            // Pedido programado: se puede cancelar/modificar hasta 30 min antes
                                            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
                                            $canCancel = $minutesUntilScheduled > 30;
                                            $canModify = $minutesUntilScheduled > 30;
                                        } else {
                                            // Pedido inmediato: solo se puede cancelar si está pendiente
                                            $canCancel = $order->status === 'pending';
                                        }
                                    }
                                @endphp

                                @if($canModify)
                                    <a href="{{ route('orders.edit', $order) }}" 
                                       class="bg-blue-100 hover:bg-blue-200 text-blue-800 px-4 py-2 rounded-md text-sm font-medium transition duration-150">
                                        ✏️ Modificar
                                    </a>
                                @endif
                                
                                @if($canCancel)
                                    <form action="{{ route('orders.cancel', $order) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" 
                                                onclick="confirmCancellation(this)"
                                                class="bg-red-100 hover:bg-red-200 text-red-800 px-4 py-2 rounded-md text-sm font-medium transition duration-150">
                                            ❌ Cancelar
                                        </button>
                                    </form>
                                @elseif(in_array($order->status, ['pending', 'confirmed']) && !$canCancel)
                                    <span class="bg-gray-100 text-gray-500 px-4 py-2 rounded-md text-sm font-medium cursor-not-allowed">
                                        ❌ No se puede cancelar
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Modal de Confirmación de Cancelación -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.664-.833-2.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Cancelar Pedido
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500">
                                ¿Estás seguro de que deseas cancelar este pedido? Esta acción no se puede deshacer.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" 
                        onclick="executeCancellation()"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                    Sí, Cancelar
                </button>
                <button type="button" 
                        onclick="closeCancelModal()"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                    No, Mantener
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let formToSubmit = null;

function confirmCancellation(button) {
    formToSubmit = button.closest('form');
    document.getElementById('cancelModal').classList.remove('hidden');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
    formToSubmit = null;
}

function executeCancellation() {
    if (formToSubmit) {
        formToSubmit.submit();
    }
    closeCancelModal();
}

// Cerrar modal al hacer clic fuera de él
document.getElementById('cancelModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCancelModal();
    }
});
</script>
@endsection