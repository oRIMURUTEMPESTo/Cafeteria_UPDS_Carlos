<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:admin']);
    }

    /**
     * Vista principal de verificación de pagos
     */
    public function index()
    {
        $pendingPayments = Order::where('payment_status', 'pending')
                               ->with(['user', 'orderItems.menuItem'])
                               ->orderBy('created_at', 'desc')
                               ->paginate(10);

        $recentVerifications = Order::whereIn('payment_status', ['verified', 'rejected'])
                                   ->with(['user', 'verifiedBy'])
                                   ->latest('payment_verified_at')
                                   ->take(5)
                                   ->get();

        return view('admin.payments.index', compact('pendingPayments', 'recentVerifications'));
    }

    /**
     * Verificar un pago
     */
    public function verify(Request $request, Order $order)
    {
        if ($order->payment_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Este pago ya fue procesado anteriormente.');
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:500'
        ]);

        $order->update([
            'payment_status' => 'verified',        // ✅ Pago verificado
            'status' => 'pending',                 // ⏳ Queda pendiente hasta que cocina lo acepte
            'payment_verified_at' => now(),
            'verified_by' => auth()->id(),
            'admin_notes' => $request->admin_notes
        ]);

        return redirect()->back()
            ->with('success', "Pago verificado exitosamente para el pedido {$order->order_number}. El pedido ahora está pendiente en cocina.");
    }

    /**
     * Rechazar un pago
     */
    public function reject(Request $request, Order $order)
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

    /**
     * Ver detalles de un comprobante
     */
    public function showReceipt(Order $order)
    {
        if (!$order->comprobante_pago) {
            abort(404, 'No hay comprobante disponible para este pedido.');
        }

        $filePath = storage_path('app/public/' . $order->comprobante_pago);
        
        if (!file_exists($filePath)) {
            abort(404, 'El archivo del comprobante no existe.');
        }

        return response()->file($filePath);
    }
}
