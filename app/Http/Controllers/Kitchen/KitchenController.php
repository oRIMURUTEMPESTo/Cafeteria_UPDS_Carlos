<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitchenController extends Controller
{
    /**
     * Display the kitchen dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function dashboard()
    {
        // Obtener pedidos por estado
        $pendingOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get();

        $preparingOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'confirmed')
            ->orderBy('created_at', 'asc')
            ->get();

        $readyOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'ready')
            ->orderBy('updated_at', 'desc')
            ->get();

        // Calcular estadísticas
        $stats = [
            'pending_count' => $pendingOrders->count(),
            'preparing_count' => $preparingOrders->count(),
            'ready_count' => $readyOrders->count(),
            'avg_preparation_time' => $this->calculateAveragePreparationTime()
        ];

        return view('kitchen.dashboard', compact(
            'pendingOrders',
            'preparingOrders',
            'readyOrders',
            'stats'
        ));
    }

    /**
     * Update order status
     *
     * @param Request $request
     * @param Order $order
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateOrderStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:confirmed,ready,completed'
        ]);

        $oldStatus = $order->status;
        $newStatus = $request->status;

        // Actualizar el estado
        $order->update([
            'status' => $newStatus,
            'updated_at' => now()
        ]);

        // Mensajes de éxito según el estado
        $messages = [
            'confirmed' => "Pedido {$order->order_number} confirmado y en preparación",
            'ready' => "Pedido {$order->order_number} listo para entregar",
            'completed' => "Pedido {$order->order_number} marcado como entregado"
        ];

        return redirect()->route('kitchen.dashboard')
            ->with('success', $messages[$newStatus]);
    }

    /**
     * Update menu item availability
     *
     * @param Request $request
     * @param MenuItem $menuItem
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateItemAvailability(Request $request, $menuItem)
    {
        $request->validate([
            'is_available' => 'required|boolean'
        ]);

        $menuItem = \App\Models\MenuItem::findOrFail($menuItem);
       
        $menuItem->update([
            'is_available' => $request->is_available
        ]);

        $status = $request->is_available ? 'disponible' : 'no disponible';
       
        return redirect()->route('kitchen.dashboard')
            ->with('success', "Item {$menuItem->name} marcado como {$status}");
    }

    /**
     * Toggle orders acceptance (enable/disable new orders)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleOrders(Request $request)
    {
        $request->validate([
            'enabled' => 'required|boolean'
        ]);
        
        $ordersEnabled = $request->input('enabled');
        
        // Guardar en cache para acceso rápido
        cache(['kitchen.orders_enabled' => $ordersEnabled], now()->addDays(7));
        
        // También guardar en base de datos para persistencia
        DB::table('system_settings')->updateOrInsert(
            ['key' => 'kitchen_orders_enabled'],
            [
                'value' => json_encode($ordersEnabled), 
                'updated_at' => now(),
                'created_at' => now()
            ]
        );
        
        $message = $ordersEnabled 
            ? 'Recepción de pedidos activada' 
            : 'Recepción de pedidos pausada';
            
        return response()->json([
            'success' => true,
            'message' => $message,
            'orders_enabled' => $ordersEnabled
        ]);
    }

    /**
     * Check if orders are currently enabled
     *
     * @return bool
     */
    private function ordersEnabled()
    {
        // Primero verificar cache
        $cached = cache('kitchen.orders_enabled');
        if ($cached !== null) {
            return $cached;
        }
        
        // Si no hay cache, verificar base de datos
        $setting = DB::table('system_settings')
            ->where('key', 'kitchen_orders_enabled')
            ->first();
            
        $enabled = $setting ? json_decode($setting->value, true) : true;
        
        // Guardar en cache para próximas consultas
        cache(['kitchen.orders_enabled' => $enabled], now()->addHours(1));
        
        return $enabled;
    }

    /**
     * Calculate average preparation time
     *
     * @return string
     */
    private function calculateAveragePreparationTime()
    {
        $completedOrders = Order::where('status', 'completed')
            ->whereDate('updated_at', today())
            ->get();

        if ($completedOrders->isEmpty()) {
            return '--';
        }

        $totalMinutes = 0;
        $count = 0;

        foreach ($completedOrders as $order) {
            // Calcular tiempo desde creación hasta completado
            $minutes = $order->created_at->diffInMinutes($order->updated_at);
            if ($minutes > 0 && $minutes < 120) { // Filtrar tiempos irreales
                $totalMinutes += $minutes;
                $count++;
            }
        }

        return $count > 0 ? round($totalMinutes / $count) : '--';
    }
}