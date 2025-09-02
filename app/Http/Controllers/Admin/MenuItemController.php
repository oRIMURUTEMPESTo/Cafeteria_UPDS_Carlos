<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MenuItem;
use App\Models\Category;

class MenuItemController extends Controller
{
    public function index()
    {
        $menuItems = MenuItem::all();
        $categories = Category::all();
        return view('admin.menu-items.index', compact('menuItems', 'categories'));
    }

    public function store(Request $request)
    {
        $item = new MenuItem();
        $item->name = $request->input('name');
        $item->price = $request->input('price');
        $item->available_quantity = $request->input('available_quantity');
        $item->description = $request->input('description');
        $item->category_id = $request->input('category_id');
        $item->save();

        return redirect()->route('admin.gestion.index')->with('success', 'Producto agregado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $item = MenuItem::findOrFail($id);
        $item->available_quantity = $request->input('available_quantity');
        $item->save();

        return redirect()->route('admin.gestion.index')->with('success', 'Cantidad actualizada correctamente.');
    }

    public function destroy($id)
    {
        $item = MenuItem::findOrFail($id);
        $item->delete();

        return redirect()->route('admin.gestion.index')->with('success', 'Producto eliminado correctamente.');
    }
}
