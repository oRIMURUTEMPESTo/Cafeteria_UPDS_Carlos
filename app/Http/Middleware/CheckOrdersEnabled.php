<?php
// app/Http/Middleware/CheckOrdersEnabled.php (NOMBRE CORREGIDO)
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\SystemSetting;

class CheckOrdersEnabled
{
    public function handle(Request $request, Closure $next)
    {
        // CORREGIDO: Verificar solo en rutas de pedidos
        if ($request->routeIs('payment.*') || $request->routeIs('orders.store')) {
            if (SystemSetting::get('orders_enabled', '1') === '0') {
                return redirect()->route('menu.index')
                    ->with('error', 'Los pedidos están temporalmente deshabilitados. Disculpe las molestias.');
            }
        }
        
        return $next($request);
    }
}