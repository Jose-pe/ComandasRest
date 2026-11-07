<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $today = Carbon::today();

        $stats = [
            'total_orders_today' => Order::whereDate('created_at', $today)->count(),
            'active_orders' => Order::whereIn('status', ['pending', 'cooking'])->count(),
            'ready_orders' => Order::where('status', 'ready')->whereDate('created_at', $today)->count(),
            'revenue_today' => Order::whereDate('created_at', $today)->where('status', '!=', 'cancelled')->sum('total'),
            'total_dishes' => Dish::count(),
            'available_dishes' => Dish::where('is_available', true)->count(),
            'total_tables' => DiningTable::count(),
            'occupied_tables' => DiningTable::where('status', 'occupied')->count(),
        ];

        // Top 5 dishes
        $topDishes = Dish::withCount(['orderItems as orders_count' => function ($query) {
            $query->selectRaw('COALESCE(SUM(quantity), 0)');
        }])->orderByDesc('orders_count')->take(5)->get();

        // Recent orders
        $recentOrders = Order::with(['user', 'items.dish', 'table'])
            ->latest()
            ->take(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'topDishes', 'recentOrders'));
    }

    public function dishes(Request $request)
    {
        $categories = Category::withCount('dishes')->orderBy('sort_order')->get();

        $query = Dish::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $dishes = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.dishes.index', compact('dishes', 'categories'));
    }

    public function storeDish(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.01',
            'estimated_minutes' => 'required|integer|min:1|max:180',
            'is_available' => 'sometimes|boolean',
        ]);

        $validated['is_available'] = $request->has('is_available');

        Dish::create($validated);

        return redirect()->route('admin.dishes.index')
            ->with('success', '¡Plato agregado a la carta exitosamente!');
    }

    public function updateDish(Request $request, Dish $dish)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.01',
            'estimated_minutes' => 'required|integer|min:1|max:180',
            'is_available' => 'sometimes|boolean',
        ]);

        $validated['is_available'] = $request->has('is_available');

        $dish->update($validated);

        return redirect()->route('admin.dishes.index')
            ->with('success', '¡Plato actualizado correctamente!');
    }

    public function toggleDish(Dish $dish)
    {
        $dish->is_available = ! $dish->is_available;
        $dish->save();

        $statusText = $dish->is_available ? 'habilitado' : 'deshabilitado/agotado';

        return back()->with('success', "Plato '{$dish->name}' {$statusText}.");
    }

    public function deleteDish(Dish $dish)
    {
        $name = $dish->name;
        $dish->delete();

        return redirect()->route('admin.dishes.index')
            ->with('success', "Plato '{$name}' eliminado de la carta.");
    }

    public function categories()
    {
        $categories = Category::withCount('dishes')->orderBy('sort_order')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'sort_order' => 'required|integer|min:0',
        ]);

        $validated['is_active'] = true;

        Category::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Categoría creada exitosamente.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'sort_order' => 'required|integer|min:0',
        ]);

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function deleteCategory(Category $category)
    {
        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Categoría '{$name}' eliminada.");
    }

    public function orders(Request $request)
    {
        $query = Order::with(['user', 'items.dish', 'table']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('waiter_id')) {
            $query->where('user_id', $request->waiter_id);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();
        $waiters = User::where('role', 'waiter')->get();

        return view('admin.orders.index', compact('orders', 'waiters'));
    }
}
