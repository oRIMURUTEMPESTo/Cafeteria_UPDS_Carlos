@extends('layouts.app')

@section('title', 'Verificación de Pagos')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Verificación de Pagos</h1>
                    <p class="text-gray-600 mt-1">Revisar y verificar comprobantes de pago</p>
                </div>
                <div class="flex space-x-4">
                    <a href="{{ route('admin.dashboard') }}" 
                       class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                        Volver al Dashboard
                    </a>
                </div>
            </div>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-yellow-500 mr-4">⏳</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Pendientes</h3>
                        <p class="text-2xl font-bold text-yellow-600">{{ $pendingPayments->total() }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-green-500 mr-4">✅</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Verificados Hoy</h3>
                        <p class="text-2xl font-bold text-green-600">
                            {{ \App\Models\Order::where('payment_status', 'verified')->whereDate('payment_verified_at', today())->count() }}
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="text-3xl text-red-500 mr-4">❌</div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Rechazados Hoy</h3>
                        <p class="text-2xl font-bold text-red-600">
                            {{ \App\Models\Order::where('payment_status', 'rejected')->whereDate('payment_verified_at', today())->count() }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pagos Pendientes -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-2xl font-semibold text-gray-900 mb-6">Pagos Pendientes de Verificación</h2>
            
            @if($pendingPayments->isEmpty())
                <div class="text-center py-12">
                    <div class="text-4xl mb-4">🎉</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">¡Todo al día!</h3>
                    <p class="text-gray-500">No hay pagos pendientes de verificación</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($pendingPayments as $order)
                        <div class="border border-gray-200 rounded-lg p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        Pedido {{ $order->order_number }}
                                    </h3>
                                    <p class="text-gray-600">
                                        Cliente: {{ $order->user->name }} ({{ $order->user->email }})
                                    </p>
                                    <p class="text-gray-600">
                                        NIT/CI: {{ $order->nit }} | Nombre factura: {{ $order->nombre_factura }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        Enviado: {{ $order->created_at->diffForHumans() }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold text-green-600">
                                        Bs. {{ number_format($order->total_amount, 2) }}
                                    </p>
                                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">
                                        Pendiente
                                    </span>
                                </div>
                            </div>

                            <!-- Items del pedido -->
                            <div class="bg-gray-50 rounded-lg p-4 mb-4">
                                <h4 class="font-medium text-gray-900 mb-2">Items del pedido:</h4>
                                <div class="space-y-2">
                                    @foreach($order->orderItems as $item)
                                        <div class="flex justify-between items-center text-sm">
                                            <span>{{ $item->menuItem->name }} × {{ $item->quantity }}</span>
                                            <span class="font-medium">Bs. {{ number_format($item->total_price, 2) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Comprobante y comentarios -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <!-- Comprobante -->
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2">Comprobante de Pago:</h4>
                                    @if($order->comprobante_pago)
                                        <div class="text-center">
                                            <img src="{{ Storage::url($order->comprobante_pago) }}" 
                                                 alt="Comprobante de pago" 
                                                 class="max-w-full h-48 object-contain mx-auto border rounded cursor-pointer"
                                                 onclick="openImageModal('{{ Storage::url($order->comprobante_pago) }}')">
                                            <p class="text-xs text-gray-500 mt-1">Click para ver en grande</p>
                                        </div>
                                    @else
                                        <p class="text-gray-500 italic">No hay comprobante disponible</p>
                                    @endif
                                </div>

                                <!-- Comentarios -->
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2">Comentarios del cliente:</h4>
                                    <p class="text-gray-600 bg-gray-50 p-3 rounded">
                                        {{ $order->comentarios ?: 'Sin comentarios' }}
                                    </p>
                                    
                                    @if($order->special_notes)
                                        <h4 class="font-medium text-gray-900 mb-2 mt-3">Notas especiales:</h4>
                                        <p class="text-gray-600 bg-blue-50 p-3 rounded">
                                            {{ $order->special_notes }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="flex space-x-4">
                                <!-- Verificar pago -->
                                <form action="{{ route('admin.payments.verify', $order) }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <div class="mb-3">
                                        <input type="text" name="admin_notes" 
                                               placeholder="Notas del administrador (opcional)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-green-500 focus:border-green-500">
                                    </div>
                                    <button type="submit" 
                                            class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg"
                                            onclick="return confirm('¿Estás seguro de verificar este pago?')">
                                        ✅ Verificar Pago
                                    </button>
                                </form>

                                <!-- Rechazar pago -->
                                <form action="{{ route('admin.payments.reject', $order) }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <div class="mb-3">
                                        <input type="text" name="rejection_reason" 
                                               placeholder="Motivo del rechazo (obligatorio)" required
                                               class="w-full px-3 py-2 border border-red-300 rounded-md focus:outline-none focus:ring-red-500 focus:border-red-500">
                                    </div>
                                    <button type="submit" 
                                            class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg"
                                            onclick="return confirm('¿Estás seguro de rechazar este pago? Se restaurará el stock.')">
                                        ❌ Rechazar Pago
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Paginación -->
                <div class="mt-6">
                    {{ $pendingPayments->links() }}
                </div>
            @endif
        </div>

        <!-- Verificaciones Recientes -->
        @if($recentVerifications->isNotEmpty())
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold text-gray-900 mb-6">Verificaciones Recientes</h2>
                
                <div class="space-y-3">
                    @foreach($recentVerifications as $order)
                        <div class="flex justify-between items-center p-4 border border-gray-200 rounded-lg">
                            <div>
                                <span class="font-medium">{{ $order->order_number }}</span>
                                <span class="text-gray-500">- {{ $order->user->name }}</span>
                                <span class="text-sm text-gray-400">
                                    ({{ $order->payment_verified_at->diffForHumans() }})
                                </span>
                            </div>
                            <div class="flex items-center space-x-3">
                                <span class="font-bold">Bs. {{ number_format($order->total_amount, 2) }}</span>
                                @if($order->payment_status === 'verified')
                                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">
                                        ✅ Verificado
                                    </span>
                                @else
                                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">
                                        ❌ Rechazado
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Modal para ver imagen en grande -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50" onclick="closeImageModal()">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-4xl max-h-screen overflow-auto">
            <div class="p-4">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Comprobante de Pago</h3>
                    <button onclick="closeImageModal()" class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <img id="modalImage" src="" alt="Comprobante" class="max-w-full h-auto">
            </div>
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

// Cerrar modal con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});
</script>
@endsection
