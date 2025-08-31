@extends('layouts.app')

@section('title', 'Pago por QR - Cafetería UPDS')

@section('content')
<div class="py-12">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white p-8 shadow sm:rounded-lg">
            <!-- Header -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">💳 Confirmar Pedido</h1>
                <p class="text-gray-600">Realiza el pago escaneando el código QR</p>
            </div>

            <!-- Resumen del pedido -->
            <div class="bg-gray-50 rounded-lg p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">📋 Resumen del Pedido</h2>
                
                @if(session('cart_formatted') && count(session('cart_formatted')) > 0)
                    <div class="space-y-3">
                        @php $total = 0; @endphp
                        @foreach(session('cart_formatted') as $id => $item)
                            <div class="flex justify-between items-center">
                                <div class="flex items-center">
                                    <span class="font-medium">{{ $item['name'] }}</span>
                                    <span class="text-gray-500 ml-2">x{{ $item['quantity'] }}</span>
                                </div>
                                <span class="font-semibold">Bs. {{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                            </div>
                            @php $total += $item['price'] * $item['quantity']; @endphp
                        @endforeach
                        
                        <hr class="my-3">
                        <div class="flex justify-between items-center text-xl font-bold">
                            <span>Total a pagar:</span>
                            <span class="text-green-600">Bs. {{ number_format($total, 2) }}</span>
                        </div>
                    </div>
                @else
                    <div class="text-center py-8">
                        <div class="text-gray-400 mb-4">
                            <svg class="mx-auto h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4l1-12z"></path>
                            </svg>
                        </div>
                        <p class="text-gray-500">Tu carrito está vacío</p>
                        <a href="{{ route('menu.index') }}" class="inline-block mt-4 bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600">
                            Ver Menú
                        </a>
                    </div>
                @endif
            </div>

            @if(session('cart_formatted') && count(session('cart_formatted')) > 0)
            <!-- QR de pago -->
            <div class="text-center mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">📱 Escanea para Pagar</h2>
                <div class="inline-block p-4 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
                    <img src="{{ asset('imagenes/qr-pago.png') }}" 
                         alt="QR de pago Cafetería UPDS" 
                         class="w-64 h-64 mx-auto">
                </div>
                <p class="mt-4 text-sm text-gray-600">
                    💡 Escanea con tu aplicación bancaria favorita<br>
                    <strong>Banco Unión • BNB • Mercantil • Otros</strong>
                </p>
            </div>

            <!-- Formulario de confirmación -->
            <form method="POST" action="{{ route('orders.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                
                <!-- NIT -->
                <div>
                    <label for="nit" class="block text-sm font-medium text-gray-700 mb-2">
                        🆔 NIT / CI <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="nit" 
                           name="nit" 
                           value="{{ old('nit') }}"
                           pattern="[0-9]+" 
                           title="El NIT/CI solo puede contener números" 
                           placeholder="Ej: 12345678"
                           required
                           class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    @error('nit')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nombre -->
                <div>
                    <label for="nombre" class="block text-sm font-medium text-gray-700 mb-2">
                        👤 Nombre Completo <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="nombre" 
                           name="nombre" 
                           value="{{ old('nombre') }}"
                           pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+" 
                           title="El nombre solo puede contener letras y espacios" 
                           placeholder="Ej: Juan Carlos Pérez"
                           required
                           class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    @error('nombre')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Comprobante de pago -->
                <div>
                    <label for="comprobante" class="block text-sm font-medium text-gray-700 mb-2">
                        📤 Comprobante de Pago <span class="text-red-500">*</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-blue-400 transition-colors">
                        <input type="file" 
                               id="comprobante" 
                               name="comprobante" 
                               accept="image/*"
                               required
                               class="hidden"
                               onchange="previewImage(this)">
                        
                        <div id="upload-area" onclick="document.getElementById('comprobante').click()" class="cursor-pointer">
                            <div class="text-gray-400 mb-2">
                                <svg class="mx-auto h-12 w-12" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium text-blue-600">Haz clic para subir</span> tu comprobante
                            </p>
                            <p class="text-xs text-gray-500 mt-1">PNG, JPG hasta 2MB</p>
                        </div>
                        
                        <div id="image-preview" class="hidden mt-4">
                            <img id="preview-img" src="" alt="Vista previa" class="max-w-xs mx-auto rounded-lg shadow">
                            <p class="text-sm text-green-600 mt-2">✅ Archivo cargado correctamente</p>
                        </div>
                    </div>
                    @error('comprobante')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notas especiales del carrito -->
                <div>
                    <label for="special_notes" class="block text-sm font-medium text-gray-700 mb-2">
                        📝 Notas especiales para el pedido
                    </label>
                    <textarea id="special_notes" 
                              name="special_notes" 
                              rows="3"
                              placeholder="Ej: Sin cebolla, extra queso, sin picante..."
                              class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent">{{ old('special_notes') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">
                        💡 Estas indicaciones serán enviadas a la cocina
                    </p>
                </div>

                <!-- Hora programada -->
                <div>
                    <label for="scheduled_for" class="block text-sm font-medium text-gray-700 mb-2">
                        ⏰ Programar para más tarde (opcional)
                    </label>
                    <input type="datetime-local" 
                           id="scheduled_for" 
                           name="scheduled_for"
                           min="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}"
                           max="{{ now()->addHours(8)->format('Y-m-d\TH:i') }}"
                           value="{{ old('scheduled_for') }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <p class="mt-1 text-xs text-gray-500">
                        💡 Si no seleccionas hora, prepararemos tu pedido de inmediato
                    </p>
                    @error('scheduled_for')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Comentarios adicionales sobre el pago -->
                <div>
                    <label for="comentarios" class="block text-sm font-medium text-gray-700 mb-2">
                        💬 Comentarios sobre el pago (opcional)
                    </label>
                    <textarea id="comentarios" 
                              name="comentarios" 
                              rows="2"
                              placeholder="Alguna aclaración sobre tu pago o pedido..."
                              class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent">{{ old('comentarios') }}</textarea>
                </div>

                <!-- Botones de acción -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6">
                    <a href="{{ route('orders.create') }}" 
                       class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-4 px-6 rounded-lg text-center transition-colors">
                        ← Volver al Carrito
                    </a>
                    
                    <button type="submit" 
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white font-bold py-4 px-6 rounded-lg transition-colors">
                        ✅ Confirmar Pedido
                    </button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>

<script>
// Cargar información guardada del carrito al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    // Recuperar notas especiales del sessionStorage
    const savedSpecialNotes = sessionStorage.getItem('special_notes');
    if (savedSpecialNotes) {
        document.getElementById('special_notes').value = savedSpecialNotes;
        // Limpiar después de usar
        sessionStorage.removeItem('special_notes');
    }
    
    // Recuperar hora programada del sessionStorage
    const savedScheduledFor = sessionStorage.getItem('scheduled_for');
    if (savedScheduledFor) {
        document.getElementById('scheduled_for').value = savedScheduledFor;
        // Limpiar después de usar
        sessionStorage.removeItem('scheduled_for');
    }
});

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            document.getElementById('upload-area').classList.add('hidden');
            document.getElementById('image-preview').classList.remove('hidden');
            document.getElementById('preview-img').src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection