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
     */
    public function dashboard()
    {
        // Pedidos pendientes de pago (para que la cocinera sepa que existen, pero NO preparar)
        $unverifiedOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'pending')
            ->where('payment_status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get();

        // Pedidos listos para preparar (pago verificado)
        $pendingOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'pending')
            ->where('payment_status', 'verified')
            ->orderBy('created_at', 'asc')
            ->get();

        $preparingOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'confirmed')
            ->where('payment_status', 'verified')
            ->orderBy('created_at', 'asc')
            ->get();

        $readyOrders = Order::with(['user', 'orderItems.menuItem'])
            ->where('status', 'ready')
            ->where('payment_status', 'verified')
            ->orderBy('updated_at', 'desc')
            ->get();

        // Calcular estadísticas
        $stats = [
            'unverified_count' => $unverifiedOrders->count(),
            'pending_count' => $pendingOrders->count(),
            'preparing_count' => $preparingOrders->count(),
            'ready_count' => $readyOrders->count(),
            'avg_preparation_time' => $this->calculateAveragePreparationTime()
        ];

        return view('kitchen.dashboard', compact(
            'unverifiedOrders',
            'pendingOrders',
            'preparingOrders',
            'readyOrders',
            'stats'
        ));
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:confirmed,ready,completed'
        ]);

        // Solo permitir cambiar estado si el pago está verificado
        if ($order->payment_status !== 'verified') {
            return redirect()->route('kitchen.dashboard')
                ->with('error', "No puedes preparar el pedido {$order->order_number} porque el pago aún no está verificado.");
        }

        $newStatus = $request->status;

        $order->update([
            'status' => $newStatus,
            'updated_at' => now()
        ]);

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
     */
    public function toggleOrders(Request $request)
    {
        $request->validate([
            'enabled' => 'required|boolean'
        ]);
        
        $ordersEnabled = $request->input('enabled');
        
        cache(['kitchen.orders_enabled' => $ordersEnabled], now()->addDays(7));
        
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
     */
    private function ordersEnabled()
    {
        $cached = cache('kitchen.orders_enabled');
        if ($cached !== null) {
            return $cached;
        }
        
        $setting = DB::table('system_settings')
            ->where('key', 'kitchen_orders_enabled')
            ->first();
            
        $enabled = $setting ? json_decode($setting->value, true) : true;
        
        cache(['kitchen.orders_enabled' => $enabled], now()->addHours(1));
        
        return $enabled;
    }

    /**
     * Calculate average preparation time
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
            $minutes = $order->created_at->diffInMinutes($order->updated_at);
            if ($minutes > 0 && $minutes < 120) {
                $totalMinutes += $minutes;
                $count++;
            }
        }

        return $count > 0 ? round($totalMinutes / $count) : '--';
    }
}
