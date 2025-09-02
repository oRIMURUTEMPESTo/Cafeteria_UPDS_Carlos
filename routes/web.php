<?php
// routes/web.php - ACTUALIZADO CON FAVORITOS Y PAGOS
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController; // ✅ AÑADIR ESTA LÍNEA
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Kitchen\KitchenController;
use App\Http\Controllers\FavoriteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\MenuItemController;


/*
|--------------------------------------------------------------------------
| Web Routes - Cafetería UPDS
|--------------------------------------------------------------------------
*/

// PÁGINA PRINCIPAL
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->isKitchen()) {
            return redirect()->route('kitchen.dashboard');
        }
        return redirect()->route('dashboard');
    }
    return redirect()->route('menu.index');
});

// Dashboard principal para estudiantes
Route::get('/dashboard', function () {
    $user = auth()->user();
    $favoriteItems = $user->favoriteItems()->with('menuItem')->orderBy('created_at', 'desc')->get();

    return view('dashboard', [
        'favoriteItems' => $favoriteItems,
    ]);
})->middleware(['auth', 'verified', 'role:student'])->name('dashboard');

// Rutas del menú (públicas)
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{menuItem}', [MenuController::class, 'show'])->name('menu.show');


// Rutas de favoritos para items individuales (requieren autenticación)
Route::middleware(['auth', 'verified', 'role:student,admin'])->group(function () {
    Route::post('/menu/{menuItem}/favorito', [MenuController::class, 'addTofavoriteItems'])->name('menu.add-to-favoriteItems');
    Route::delete('/menu/{menuItem}/favorito', [MenuController::class, 'removeFromfavoriteItems'])->name('menu.remove-from-favoriteItems');
});

// Rutas de categorías
Route::get('/categoria/{category}', [CategoryController::class, 'show'])->name('categories.show');

// Rutas de carrito y pedidos (con middleware)
Route::middleware(['auth', 'verified', 'role:student,admin'])->group(function () {
    // Carrito
    Route::post('/carrito/agregar/{menuItem}', [OrderController::class, 'addToCart'])->name('cart.add');
    Route::delete('/carrito/eliminar/{menuItem}', [OrderController::class, 'removeFromCart'])->name('cart.remove');

    // Página de pago QR
    Route::get('/pedidos/pago', [OrderController::class, 'showPayment'])->name('orders.payment');
    Route::post('/pedidos', [OrderController::class, 'store'])->name('orders.store');
});

// Rutas de pedidos y favoritos
Route::middleware(['auth', 'verified', 'role:student,admin'])->group(function () {
    // Pedidos - visualización
    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/crear', [OrderController::class, 'create'])->name('orders.create');
    Route::get('/pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Cancelación y modificación
    Route::patch('/pedidos/{order}/cancelar', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/pedidos/{order}/editar', [OrderController::class, 'edit'])->name('orders.edit');
    Route::patch('/pedidos/{order}', [OrderController::class, 'update'])->name('orders.update');

    // Favoritos individuales
    Route::middleware(['auth', 'verified', 'role:student,admin'])->group(function () {
        Route::prefix('favoritos')->name('favoriteItems.')->group(function () {
            Route::get('/', [FavoriteController::class, 'index'])->name('index');
            Route::get('/cargar-todos', [FavoriteController::class, 'loadAll'])->name('load-all');
            Route::delete('/{favoriteItem}', [FavoriteController::class, 'destroy'])->name('destroy');
        });
    });
});

// Rutas de administración
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Gestión de usuarios
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('/usuarios/{user}/asignar-rol', [UserController::class, 'assignRole'])->name('users.assign-role');
    Route::delete('/usuarios/{user}/remover-rol', [UserController::class, 'removeRole'])->name('users.remove-role');

    // Gestión de menú y categorías
    Route::resource('categories', CategoryController::class);
    Route::resource('menu-items', MenuController::class);
    Route::resource('gestion', MenuItemController::class);
    // After making these changes, run the following commands in your terminal:
    // composer dump-autoload && php artisan route:clear


    // Todos los pedidos
    Route::get('/pedidos', [OrderController::class, 'allOrders'])->name('orders.index');

    // Verificación de pagos - ✅ CORREGIDO
    Route::prefix('pagos')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::patch('/{order}/verificar', [PaymentController::class, 'verify'])->name('verify');
        Route::patch('/{order}/rechazar', [PaymentController::class, 'reject'])->name('reject');
        Route::get('/{order}/comprobante', [PaymentController::class, 'showReceipt'])->name('receipt');
    });

    // Configuración del sistema
    Route::get('/configuracion', [AdminDashboardController::class, 'settings'])->name('settings');
    Route::post('/configuracion', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
});

// Rutas de cocina
Route::middleware(['auth', 'role:kitchen,admin'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/dashboard', [KitchenController::class, 'dashboard'])->name('dashboard');
    Route::patch('/pedidos/{order}/estado', [KitchenController::class, 'updateOrderStatus'])->name('orders.update-status');
    Route::patch('/items/{menuItem}/disponibilidad', [KitchenController::class, 'updateItemAvailability'])->name('items.update-availability');

    // Toggle de pedidos
    Route::post('/toggle-pedidos', [KitchenController::class, 'toggleOrders'])->name('toggle-orders');
});

// Rutas de autenticación con Google
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');

// Rutas de perfil
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';