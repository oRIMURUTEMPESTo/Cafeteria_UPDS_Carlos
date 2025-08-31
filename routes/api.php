<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Ruta API para verificar estado de pedidos
Route::middleware('auth:sanctum')->get('/order-status-check', function (Request $request) {
    $user = $request->user();
    
    // Obtener timestamp de ultima verificacion (mas confiable que session)
    $lastCheck = $request->query('last_check');
    if (!$lastCheck) {
        $lastCheck = now()->subMinutes(5)->toDateTimeString();
    }
    
    // Buscar pedidos actualizados desde la ultima verificacion
    $updatedOrders = $user->orders()
        ->where('updated_at', '>', $lastCheck)
        ->whereIn('status', ['ready', 'completed']) // Incluir completados tambien
        ->orderBy('updated_at', 'desc')
        ->get();
    
    if ($updatedOrders->isNotEmpty()) {
        $notifications = [];
        foreach ($updatedOrders as $order) {
            $statusMessages = [
                'ready' => "Tu pedido #{$order->order_number} esta listo para recoger",
                'completed' => "Tu pedido #{$order->order_number} ha sido entregado"
            ];
            
            $notifications[] = [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'message' => $statusMessages[$order->status] ?? 'Estado de pedido actualizado',
                'updated_at' => $order->updated_at->toISOString()
            ];
        }
        
        return response()->json([
            'statusChanged' => true,
            'notifications' => $notifications,
            'last_check' => now()->toDateTimeString()
        ]);
    }
    
    return response()->json([
        'statusChanged' => false,
        'last_check' => now()->toDateTimeString()
    ]);
});