<?php
// app/Http/Controllers/MenuController.php
namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Category;
use App\Models\FavoriteItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    // Método index ACTUALIZADO para FavoriteItems individuales
    public function index(Request $request)
    {
        $categories = Category::with(['menuItems' => function($query) {
            $query->where('is_available', true);
        }])->get();

        // Obtener IDs de items favoritos del usuario si está autenticado (NUEVO)
        $userFavoriteItems = [];
        if (Auth::check()) {
            $userFavoriteItems = Auth::user()->favoriteItems()
                ->pluck('menu_item_id')
                ->toArray();
        }

        $search = $request->get('search');
        $category_filter = $request->get('category');

        $menuItems = MenuItem::where('is_available', true)
            ->with('category')
            ->when($search, function($query) use ($search) {
                return $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
            })
            ->when($category_filter, function($query) use ($category_filter) {
                return $query->where('category_id', $category_filter);
            })
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('menu.index', compact('categories', 'menuItems', 'search', 'category_filter', 'userFavoriteItems'));
    }

    public function show(MenuItem $menuItem)
    {
        // Verificar si el item está en favoritos del usuario (ACTUALIZADO)
        $isFavorite = false;
        if (Auth::check()) {
            $isFavorite = Auth::user()->favoriteItems()
                ->where('menu_item_id', $menuItem->id)
                ->exists();
        }

        return view('menu.show', compact('menuItem', 'isFavorite'));
    }

    // NUEVO MÉTODO para añadir item individual a favoritos
    public function addTofavoriteItems(Request $request, MenuItem $menuItem)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Debes iniciar sesión para usar favoritos'], 401);
        }

        $user = Auth::user();
        
        // Verificar si ya existe en favoritos
        $existingFavorite = $user->favoriteItems()
            ->where('menu_item_id', $menuItem->id)
            ->first();
        
        if ($existingFavorite) {
            return response()->json([
                'success' => false,
                'message' => 'Este item ya está en tus favoritos'
            ]);
        }
        
        // Crear nuevo favorito individual
        $user->favoriteItems()->create([
            'menu_item_id' => $menuItem->id,
            'quantity' => $request->input('quantity', 1)
        ]);
        
        return response()->json([
            'success' => true,
            'message' => "'{$menuItem->name}' añadido a favoritos"
        ]);
    }

    // NUEVO MÉTODO para remover item individual de favoritos
    public function removeFromfavoriteItems(MenuItem $menuItem)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Debes iniciar sesión'], 401);
        }

        $user = Auth::user();
        
        $favoriteItem = $user->favoriteItems()
            ->where('menu_item_id', $menuItem->id)
            ->first();
        
        if (!$favoriteItem) {
            return response()->json([
                'success' => false,
                'message' => 'Este item no está en tus favoritos'
            ]);
        }
        
        $favoriteItem->delete();
        
        return response()->json([
            'success' => true,
            'message' => "'{$menuItem->name}' eliminado de favoritos"
        ]);
    }

    // Métodos de administración (existentes - sin cambios)
    public function create()
    {
        $this->middleware(['auth', 'role:admin']);
        $categories = Category::all();
        return view('admin.menu-items.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $this->middleware(['auth', 'role:admin']);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'available_quantity' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->all();
        
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu-items', 'public');
        }

        MenuItem::create($data);

        return redirect()->route('admin.menu-items.index')
                        ->with('success', 'Item del menú creado exitosamente');
    }

    public function edit(MenuItem $menuItem)
    {
        $this->middleware(['auth', 'role:admin']);
        $categories = Category::all();
        return view('admin.menu-items.edit', compact('menuItem', 'categories'));
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $this->middleware(['auth', 'role:admin']);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'available_quantity' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->all();
        
        if ($request->hasFile('image')) {
            // Eliminar imagen anterior si existe
            if ($menuItem->image) {
                Storage::disk('public')->delete($menuItem->image);
            }
            $data['image'] = $request->file('image')->store('menu-items', 'public');
        }

        $menuItem->update($data);

        return redirect()->route('admin.menu-items.index')
                        ->with('success', 'Item del menú actualizado exitosamente');
    }

    public function destroy(MenuItem $menuItem)
    {
        $this->middleware(['auth', 'role:admin']);
        
        if ($menuItem->image) {
            Storage::disk('public')->delete($menuItem->image);
        }
        
        $menuItem->delete();

        return redirect()->route('admin.menu-items.index')
                        ->with('success', 'Item del menú eliminado exitosamente');
    }
}