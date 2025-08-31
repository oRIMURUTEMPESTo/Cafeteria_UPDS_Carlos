<?php
// app/Http/Controllers/FavoriteController.php

namespace App\Http\Controllers;

use App\Models\FavoriteItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class FavoriteController extends Controller
{
    public function index()
    {
        $favoriteItems = Auth::user()->favoriteItems()->with('menuItem')->get();
        return view('favoriteItems.index', compact('favoriteItems'));
    }

    public function destroy(FavoriteItem $favoriteItem)
    {
        if ($favoriteItem->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para eliminar este favorito'
            ], 403);
        }

        $itemName = $favoriteItem->menuItem->name;
        $favoriteItem->delete();

        return response()->json([
            'success' => true,
            'message' => "'{$itemName}' eliminado de favoritos"
        ]);
    }

    public function loadAll()
    {
        $favoriteItems = Auth::user()->favoriteItems()->with('menuItem')->get();
        
        if ($favoriteItems->isEmpty()) {
            return redirect()->back()->with('error', 'No tienes items en favoritos');
        }

        // Verificar disponibilidad
        foreach ($favoriteItems as $favoriteItem) {
            if (!$favoriteItem->menuItem->is_available || 
                $favoriteItem->menuItem->available_quantity < $favoriteItem->quantity) {
                return redirect()->back()->with('error', 'Algunos items favoritos no están disponibles');
            }
        }

        $cart = Session::get('cart', []);
        foreach ($favoriteItems as $favoriteItem) {
            $menuItemId = $favoriteItem->menu_item_id;
            $quantity = $favoriteItem->quantity;
            
            if (isset($cart[$menuItemId])) {
                $cart[$menuItemId] += $quantity;
            } else {
                $cart[$menuItemId] = $quantity;
            }
        }
        Session::put('cart', $cart);

        return redirect()->route('menu.index')->with('success', 'Todos tus favoritos han sido cargados al carrito');
    }
}