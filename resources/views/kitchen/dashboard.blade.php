{{-- resources/views/kitchen/dashboard.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard Cocina')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Welcome Header -->
        <div class="bg-gradient-to-r from-orange-600 to-red-700 rounded-lg shadow-xl p-6 mb-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold mb-2">👨‍🍳 Dashboard de Cocina</h1>
                    <p class="text-orange-100 text-lg">
                        ¡Hola {{ Auth::user()->name }}! - Gestión de Pedidos
                    </p>
                </div>
                <div class="text-6xl opacity-20">🔥</div>
            </div>
        </div>
        
        <!-- Botón Pausar/Reanudar -->
        <div class="mb-4">
            @php
                $ordersEnabled = cache('kitchen.orders_enabled', true);
                if ($ordersEnabled === null) {
                    $setting = DB::table('system_settings')
                        ->where('key', 'kitchen_orders_enabled')
                        ->first();
                    $ordersEnabled = $setting ? json_decode($setting->value, true) : true;
                }
            @endphp
            <button id="toggleOrdersBtn" onclick="toggleOrders()" 
                    class="px-4 py-2 rounded-lg font-semibold transition-colors duration-200 {{ $ordersEnabled ? 'bg-red-500 hover:bg-red-600 text-white' : 'bg-green-500 hover:bg-green-600 text-white' }}">
                <span id="btnText">{{ $ordersEnabled ? '⏸️ Pausar Pedidos' : '▶️ Reanudar Pedidos' }}</span>
            </button>
            <span id="statusMessage" class="ml-4 text-sm font-medium {{ $ordersEnabled ? 'text-green-600' : 'text-red-600' }}">
                {{ $ordersEnabled ? '✅ Gestión de pedidos activa' : '⏸️ Gestión de pedidos pausada' }}
            </span>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-orange-100 rounded-lg p-4 text-center">
                <div class="text-2xl text-orange-600 mb-2">🕑</div>
                <h3 class="text-lg font-semibold text-orange-800">Sin verificar</h3>
                <p class="text-2xl font-bold text-orange-900">{{ $stats['unverified_count'] }}</p>
            </div>
            <div class="bg-yellow-100 rounded-lg p-4 text-center">
                <div class="text-2xl text-yellow-600 mb-2">⏳</div>
                <h3 class="text-lg font-semibold text-yellow-800">Pendientes</h3>
                <p class="text-2xl font-bold text-yellow-900">{{ $stats['pending_count'] }}</p>
            </div>
            <div class="bg-blue-100 rounded-lg p-4 text-center">
                <div class="text-2xl text-blue-600 mb-2">👨‍🍳</div>
                <h3 class="text-lg font-semibold text-blue-800">Preparando</h3>
                <p class="text-2xl font-bold text-blue-900">{{ $stats['preparing_count'] }}</p>
            </div>
            <div class="bg-green-100 rounded-lg p-4 text-center">
                <div class="text-2xl text-green-600 mb-2">🎉</div>
                <h3 class="text-lg font-semibold text-green-800">Listos</h3>
                <p class="text-2xl font-bold text-green-900">{{ $stats['ready_count'] }}</p>
            </div>
        </div>

        <!-- Orders -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            
            <!-- Unverified Orders -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="bg-orange-500 text-white px-6 py-4 rounded-t-lg">
                    <h2 class="text-xl font-semibold flex items-center">
                        🕑 Sin verificar ({{ $unverifiedOrders->count() }})
                    </h2>
                </div>
                <div class="p-4 max-h-96 overflow-y-auto">
                    @forelse($unverifiedOrders as $order)
                        <div class="border border-gray-200 rounded-lg p-4 mb-4">
                            <h3 class="font-semibold text-gray-900">{{ $order->order_number }}</h3>
                            <p class="text-sm text-gray-600 mb-2">👤 {{ $order->user->name }}</p>
                            <p class="text-sm text-yellow-600 font-semibold mb-2">⏳ Pago no verificado</p>
                            @if($order->payment_proof)
                                <a href="{{ asset('storage/' . $order->payment_proof) }}" target="_blank" 
                                   class="text-blue-600 hover:underline text-sm block mb-2">📄 Ver comprobante</a>
                            @endif
                            @foreach($order->orderItems as $item)
                                <p class="text-sm text-gray-700">• {{ $item->quantity }}x {{ $item->menuItem->name }}</p>
                            @endforeach
                        </div>
                    @empty
                        <div class="text-center py-6 text-gray-500">🙌 No hay pedidos sin verificar</div>
                    @endforelse
                </div>
            </div>

            <!-- Pending Orders -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="bg-yellow-500 text-white px-6 py-4 rounded-t-lg">
                    <h2 class="text-xl font-semibold flex items-center">
                        ⏳ Pendientes ({{ $pendingOrders->count() }})
                    </h2>
                </div>
                <div class="p-4 max-h-96 overflow-y-auto">
                    @forelse($pendingOrders as $order)
                        <div class="border border-gray-200 rounded-lg p-4 mb-4">
                            <h3 class="font-semibold text-gray-900">{{ $order->order_number }}</h3>
                            <p class="text-sm text-gray-600 mb-2">👤 {{ $order->user->name }}</p>
                            <p class="text-sm text-green-600 font-semibold mb-2">✅ Pago verificado</p>
                            @foreach($order->orderItems as $item)
                                <p class="text-sm text-gray-700">• {{ $item->quantity }}x {{ $item->menuItem->name }}</p>
                            @endforeach
                            <form action="{{ route('kitchen.orders.update-status', $order) }}" method="POST" class="mt-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="confirmed">
                                <button class="w-full bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm">✅ Confirmar</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-center py-6 text-gray-500">😴 No hay pedidos pendientes</div>
                    @endforelse
                </div>
            </div>

            <!-- Preparing Orders -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="bg-blue-500 text-white px-6 py-4 rounded-t-lg">
                    <h2 class="text-xl font-semibold flex items-center">
                        👨‍🍳 Preparando ({{ $preparingOrders->count() }})
                    </h2>
                </div>
                <div class="p-4 max-h-96 overflow-y-auto">
                    @forelse($preparingOrders as $order)
                        <div class="border border-gray-200 rounded-lg p-4 mb-4">
                            <h3 class="font-semibold text-gray-900">{{ $order->order_number }}</h3>
                            <p class="text-sm text-gray-600 mb-2">👤 {{ $order->user->name }}</p>
                            @foreach($order->orderItems as $item)
                                <p class="text-sm text-gray-700">• {{ $item->quantity }}x {{ $item->menuItem->name }}</p>
                            @endforeach
                            <form action="{{ route('kitchen.orders.update-status', $order) }}" method="POST" class="mt-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="ready">
                                <button class="w-full bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm">🎉 Marcar Listo</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-center py-6 text-gray-500">🍳 No hay pedidos en preparación</div>
                    @endforelse
                </div>
            </div>

            <!-- Ready Orders -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="bg-green-500 text-white px-6 py-4 rounded-t-lg">
                    <h2 class="text-xl font-semibold flex items-center">
                        🎉 Listos ({{ $readyOrders->count() }})
                    </h2>
                </div>
                <div class="p-4 max-h-96 overflow-y-auto">
                    @forelse($readyOrders as $order)
                        <div class="border border-gray-200 rounded-lg p-4 mb-4">
                            <h3 class="font-semibold text-gray-900">{{ $order->order_number }}</h3>
                            <p class="text-sm text-gray-600 mb-2">👤 {{ $order->user->name }}</p>
                            <p class="text-lg font-semibold text-green-600 mb-2">Total: {{ $order->formatted_total }}</p>
                            <form action="{{ route('kitchen.orders.update-status', $order) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button class="w-full bg-gray-600 hover:bg-gray-700 text-white px-3 py-2 rounded text-sm">✨ Entregado</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-center py-6 text-gray-500">📦 No hay pedidos listos</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS toggle -->
<script>
    let ordersEnabled = {{ $ordersEnabled ? 'true' : 'false' }};
    function toggleOrders() {
        fetch('/kitchen/toggle-pedidos', {
            method: 'POST',
            headers: {'Content-Type': 'application/json','X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')},
            body: JSON.stringify({ enabled: !ordersEnabled })
        }).then(()=>location.reload());
    }
</script>

<!-- Auto-refresh -->
<script>setTimeout(()=>location.reload(),30000);</script>
@endsection
