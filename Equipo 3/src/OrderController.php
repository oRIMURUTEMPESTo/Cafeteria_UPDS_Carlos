<?php
// app/Http/Controllers/OrderController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $orders = Auth::user()->orders()->latest()->with('orderItems.menuItem')->get();
        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        $cartItems = session('cart', []);
        if (empty($cartItems)) {
            return redirect()->route('menu.index')->with('error', '🛒 Tu carrito está vacío');
        }

        $total = 0;
        $items = [];
        
        foreach ($cartItems as $itemId => $quantity) {
            $menuItem = MenuItem::find($itemId);
            if ($menuItem && $menuItem->is_available) {
                $items[] = [
                    'item' => $menuItem,
                    'quantity' => $quantity,
                    'subtotal' => $menuItem->price * $quantity
                ];
                $total += $menuItem->price * $quantity;
            }
        }

        return view('orders.create', compact('items', 'total'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'special_notes' => 'nullable|string|max:500',
            'scheduled_for' => 'nullable|date|after:now'
        ]);

        $cartItems = session('cart', []);
        
        if (empty($cartItems)) {
            return redirect()->route('menu.index')->with('error', '🛒 Tu carrito está vacío');
        }

        DB::transaction(function () use ($request, $cartItems) {
            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => Auth::id(),
                'total_amount' => 0,
                'status' => 'pending',
                'special_notes' => $request->special_notes,
                'scheduled_for' => $request->scheduled_for,
            ]);

            $total = 0;
            
            foreach ($cartItems as $itemId => $quantity) {
                $menuItem = MenuItem::find($itemId);
                if ($menuItem && $menuItem->is_available && $menuItem->available_quantity >= $quantity) {
                    $subtotal = $menuItem->price * $quantity;
                    
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $menuItem->id,
                        'quantity' => $quantity,
                        'unit_price' => $menuItem->price,
                        'total_price' => $subtotal,
                    ]);

                    // Actualizar cantidad disponible
                    $menuItem->decrement('available_quantity', $quantity);
                    $total += $subtotal;
                }
            }

            $order->update(['total_amount' => $total]);
            session()->forget('cart');
        });

        return redirect()->route('orders.index')->with('success', '🎉 ¡Pedido creado exitosamente!');
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        return view('orders.show', compact('order'));
    }

    /**
     * Cancelar un pedido
     */
    public function cancel(Order $order)
    {
        // Verificar que el pedido pertenece al usuario autenticado
        if ($order->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para cancelar este pedido.');
        }

        // Verificar que el pedido se puede cancelar
        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                '❌ Este pedido no se puede cancelar porque ya está en estado: ' . ucfirst($order->status));
        }

        // Si es un pedido programado, verificar que falten más de 30 minutos
        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    '⏰ No se puede cancelar el pedido porque faltan menos de 30 minutos para la hora programada.');
            }
        } else {
            // Para pedidos inmediatos, solo se pueden cancelar si están pendientes
            if ($order->status !== 'pending') {
                return redirect()->back()->with('error', 
                    '❌ No se puede cancelar el pedido porque ya fue confirmado.');
            }
        }

        DB::transaction(function () use ($order) {
            // Devolver el stock a los productos
            foreach ($order->orderItems as $orderItem) {
                $orderItem->menuItem->increment('available_quantity', $orderItem->quantity);
            }

            // Actualizar el estado del pedido
            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Cancelado por el cliente'
            ]);
        });

        return redirect()->route('orders.index')->with('success', 
            '✅ Pedido cancelado exitosamente. El stock ha sido restaurado.');
    }

    /**
     * Mostrar formulario de edición (para pedidos programados)
     */
    public function edit(Order $order)
    {
        // Verificar que el pedido pertenece al usuario autenticado
        if ($order->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar este pedido.');
        }

        // Verificar que el pedido se puede modificar
        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                '❌ Este pedido no se puede modificar porque está en estado: ' . ucfirst($order->status));
        }

        // Si es un pedido programado, verificar que falten más de 30 minutos
        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    '⏰ No se puede modificar el pedido porque faltan menos de 30 minutos para la hora programada.');
            }
        }

        return view('orders.edit', compact('order'));
    }

    /**
     * Actualizar pedido modificado
     */
    public function update(Request $request, Order $order)
    {
        // Similar validación que en edit()
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                '❌ Este pedido no se puede modificar.');
        }

        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    '⏰ No se puede modificar el pedido porque faltan menos de 30 minutos.');
            }
        }

        $request->validate([
            'scheduled_for' => 'nullable|date|after:' . now()->addMinutes(30)->format('Y-m-d H:i:s'),
            'special_notes' => 'nullable|string|max:500',
        ]);

        $order->update([
            'scheduled_for' => $request->scheduled_for ? Carbon::parse($request->scheduled_for) : null,
            'special_notes' => $request->special_notes,
            'status' => 'pending', // Volver a estado pendiente para re-confirmación
        ]);

        return redirect()->route('orders.index')->with('success', 
            '✅ Pedido modificado exitosamente. Será re-confirmado por la cafetería.');
    }

    // Métodos existentes del carrito
    public function addToCart(Request $request, MenuItem $menuItem)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:10'
        ]);

        if (!$menuItem->is_available || $menuItem->available_quantity < $request->quantity) {
            return back()->with('error', '❌ Producto no disponible en la cantidad solicitada');
        }

        $cart = session('cart', []);
        $currentQuantity = $cart[$menuItem->id] ?? 0;
        $newQuantity = $currentQuantity + $request->quantity;

        if ($newQuantity > $menuItem->available_quantity) {
            return back()->with('error', '❌ No hay suficiente stock disponible');
        }

        $cart[$menuItem->id] = $newQuantity;
        session(['cart' => $cart]);

        return back()->with('success', "🛒 {$menuItem->name} agregado al carrito");
    }

    public function removeFromCart(MenuItem $menuItem)
    {
        $cart = session('cart', []);
        unset($cart[$menuItem->id]);
        session(['cart' => $cart]);

        return back()->with('success', '🗑️ Producto eliminado del carrito');
    }

    /**
     * Método para admins - ver todos los pedidos
     */
    public function allOrders()
    {
        $orders = Order::with(['user', 'orderItems.menuItem'])
                      ->latest()
                      ->paginate(20);
        
        return view('admin.orders.index', compact('orders'));
    }
}