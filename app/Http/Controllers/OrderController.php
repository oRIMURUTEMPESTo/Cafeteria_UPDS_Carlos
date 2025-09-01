<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
        // VALIDAR SI LOS PEDIDOS ESTÁN PAUSADOS
        if (!$this->ordersEnabled()) {
            return redirect()->route('menu.index')
                ->with('error', 'Lo sentimos, la recepción de pedidos está temporalmente pausada. Por favor, inténtalo más tarde.');
        }

        $cartItems = session('cart', []);
        if (empty($cartItems)) {
            return redirect()->route('menu.index')->with('error', 'Tu carrito está vacío');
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

    /**
     * Mostrar la página de pago por QR
     */
    public function showPayment()
    {
        // VALIDAR SI LOS PEDIDOS ESTÁN PAUSADOS
        if (!$this->ordersEnabled()) {
            return redirect()->route('menu.index')
                ->with('error', 'Lo sentimos, la recepción de pedidos está temporalmente pausada. Por favor, inténtalo más tarde.');
        }

        $cart = session('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('menu.index')->with('error', 'Tu carrito está vacío');
        }
        // Transformar el carrito al formato esperado por la vista
        $cartItems = [];
        $total = 0;
        
        foreach ($cart as $itemId => $quantity) {
            $menuItem = MenuItem::find($itemId);
            if ($menuItem && $menuItem->is_available) {
                $cartItems[$itemId] = [
                    'name' => $menuItem->name,
                    'quantity' => $quantity,
                    'price' => $menuItem->price,
                ];
                $total += $menuItem->price * $quantity;
            }
        }
        // Guardar el carrito transformado en la sesión temporalmente para la vista
        session(['cart_formatted' => $cartItems]);
        session(['cart_total' => $total]);
        return view('orders.payment');
    }

    public function show(Order $order)
    {
        // Verificar manualmente que el pedido pertenece al usuario actual
        if ($order->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para ver este pedido.');
        }
        
        return view('orders.show', compact('order'));
    }

    public function store(Request $request)
    {
        // VALIDAR SI LOS PEDIDOS ESTÁN PAUSADOS - VALIDACIÓN PRINCIPAL
        if (!$this->ordersEnabled()) {
            return redirect()->route('menu.index')
                ->with('error', 'Lo sentimos, la recepción de pedidos está temporalmente pausada por parte de la cocina. Por favor, inténtalo más tarde.')
                ->withInput();
        }

        // Validación actualizada
        $request->validate([
            'nit' => 'required|string|regex:/^[0-9]+$/',
            'nombre' => 'required|string|regex:/^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/',
            'comprobante' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'special_notes' => 'nullable|string|max:500',
            'scheduled_for' => 'nullable|date|after:' . now()->addMinutes(30)->format('Y-m-d H:i:s'),
            'comentarios' => 'nullable|string|max:500'
        ], [
            'nit.required' => 'El NIT/CI es obligatorio',
            'nit.regex' => 'El NIT/CI solo puede contener números',
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios',
            'comprobante.required' => 'El comprobante de pago es obligatorio',
            'comprobante.image' => 'El comprobante debe ser una imagen',
            'comprobante.mimes' => 'Solo se permiten archivos JPG, PNG, GIF',
            'comprobante.max' => 'La imagen no puede ser mayor a 2MB',
            'scheduled_for.after' => 'La fecha programada debe ser al menos 30 minutos después de ahora',
            'special_notes.max' => 'Las notas especiales no pueden exceder 500 caracteres',
            'comentarios.max' => 'Los comentarios no pueden exceder 500 caracteres'
        ]);

        $cart = session('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('menu.index')->with('error', 'Tu carrito está vacío');
        }

        DB::beginTransaction();
        
        try {
            // Calcular total
            $total = 0;
            foreach ($cart as $id => $quantity) {
                $menuItem = MenuItem::find($id);
                if ($menuItem) {
                    $total += $menuItem->price * $quantity;
                }
            }
            // Subir comprobante
            $comprobantePath = null;
            if ($request->hasFile('comprobante')) {
                $comprobantePath = $request->file('comprobante')->store('comprobantes', 'public');
            }
            // Crear pedido con campos correctos
            $order = Order::create([
                'user_id' => auth()->id(),
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => 'qr',
                'payment_status' => 'pending',
                'nit' => $request->nit,
                'nombre_factura' => $request->nombre,
                'comprobante_pago' => $comprobantePath,
                'special_notes' => $request->special_notes,
                'scheduled_for' => $request->scheduled_for,
                'comentarios' => $request->comentarios,
                'order_number' => 'ORD-' . time() . '-' . auth()->id(),
            ]);
            // Crear items del pedido con campos correctos
            foreach ($cart as $id => $quantity) {
                $menuItem = MenuItem::find($id);
                if ($menuItem) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'menu_item_id' => $id,
                        'quantity' => $quantity,
                        'unit_price' => $menuItem->price,
                        'total_price' => $menuItem->price * $quantity,
                    ]);
                }
            }
            // Limpiar carrito y datos temporales
            session()->forget(['cart', 'cart_formatted', 'cart_total']);
            DB::commit();
            return redirect()->route('orders.show', $order)
                        ->with('success', 'Pedido creado exitosamente! Estamos verificando tu pago.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                        ->with('error', 'Error al procesar el pedido: ' . $e->getMessage())
                        ->withInput();
        }
    }

    /**
     * Verificar si los pedidos están habilitados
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
     * Cancelar un pedido
     */
    public function cancel(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para cancelar este pedido.');
        }

        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                'Este pedido no se puede cancelar porque ya está en estado: ' . ucfirst($order->status));
        }

        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    'No se puede cancelar el pedido porque faltan menos de 30 minutos para la hora programada.');
            }
        } else {
            if ($order->status !== 'pending') {
                return redirect()->back()->with('error', 
                    'No se puede cancelar el pedido porque ya fue confirmado.');
            }
        }

        DB::transaction(function () use ($order) {
            foreach ($order->orderItems as $orderItem) {
                $orderItem->menuItem->increment('available_quantity', $orderItem->quantity);
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Cancelado por el cliente'
            ]);
        });

        return redirect()->route('orders.index')->with('success', 
            'Pedido cancelado exitosamente. El stock ha sido restaurado.');
    }

    /**
     * Mostrar formulario de edición (para pedidos programados)
     */
    public function edit(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar este pedido.');
        }

        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                'Este pedido no se puede modificar porque está en estado: ' . ucfirst($order->status));
        }

        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    'No se puede modificar el pedido porque faltan menos de 30 minutos para la hora programada.');
            }
        }

        return view('orders.edit', compact('order'));
    }

    /**
     * Actualizar pedido modificado
     */
    public function update(Request $request, Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return redirect()->back()->with('error', 
                'Este pedido no se puede modificar.');
        }

        if ($order->scheduled_for) {
            $minutesUntilScheduled = $order->scheduled_for->diffInMinutes(now());
            if ($minutesUntilScheduled <= 30) {
                return redirect()->back()->with('error', 
                    'No se puede modificar el pedido porque faltan menos de 30 minutos.');
            }
        }

        $request->validate([
            'scheduled_for' => 'nullable|date|after:' . now()->addMinutes(30)->format('Y-m-d H:i:s'),
            'special_notes' => 'nullable|string|max:500',
        ]);

        $order->update([
            'scheduled_for' => $request->scheduled_for ? Carbon::parse($request->scheduled_for) : null,
            'special_notes' => $request->special_notes,
            'status' => 'pending',
        ]);

        return redirect()->route('orders.index')->with('success', 
            'Pedido modificado exitosamente. Será re-confirmado por la cafetería.');
    }

    // Métodos existentes del carrito
    public function addToCart(Request $request, MenuItem $menuItem)
    {
        // VALIDAR SI LOS PEDIDOS ESTÁN PAUSADOS
        if (!$this->ordersEnabled()) {
            return back()->with('error', 'Los pedidos están pausados temporalmente. No se pueden agregar productos al carrito.');
        }

        $request->validate([
            'quantity' => 'required|integer|min:1|max:10'
        ]);

        if (!$menuItem->is_available || $menuItem->available_quantity < $request->quantity) {
            return back()->with('error', 'Producto no disponible en la cantidad solicitada');
        }

        $cart = session('cart', []);
        $currentQuantity = $cart[$menuItem->id] ?? 0;
        $newQuantity = $currentQuantity + $request->quantity;

        if ($newQuantity > $menuItem->available_quantity) {
            return back()->with('error', 'No hay suficiente stock disponible');
        }

        $cart[$menuItem->id] = $newQuantity;
        session(['cart' => $cart]);

        return back()->with('success', "{$menuItem->name} agregado al carrito");
    }

    public function removeFromCart(MenuItem $menuItem)
    {
        $cart = session('cart', []);
        unset($cart[$menuItem->id]);
        session(['cart' => $cart]);

        return back()->with('success', 'Producto eliminado del carrito');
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

    /**
     * NUEVO: Verificar pago (para admins)
     */
    public function verifyPayment(Request $request, Order $order)
    {
        if ($order->payment_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Este pago ya fue procesado anteriormente.');
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:500'
        ]);

        $order->update([
            'payment_status' => 'verified',
            'status' => 'confirmed',
            'payment_verified_at' => now(),
            'verified_by' => auth()->id(),
            'admin_notes' => $request->admin_notes
        ]);

        return redirect()->back()
            ->with('success', "Pago verificado exitosamente para el pedido {$order->order_number}");
    }

    /**
     * NUEVO: Rechazar pago (para admins)
     */
    public function rejectPayment(Request $request, Order $order)
    {
        if ($order->payment_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Este pago ya fue procesado anteriormente.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        // Restaurar stock de los items
        foreach ($order->orderItems as $orderItem) {
            $orderItem->menuItem->increment('available_quantity', $orderItem->quantity);
        }

        $order->update([
            'payment_status' => 'rejected',
            'status' => 'cancelled',
            'payment_verified_at' => now(),
            'verified_by' => auth()->id(),
            'admin_notes' => $request->rejection_reason,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Pago rechazado: ' . $request->rejection_reason
        ]);

        return redirect()->back()
            ->with('success', "Pago rechazado para el pedido {$order->order_number}. Stock restaurado.");
    }
}