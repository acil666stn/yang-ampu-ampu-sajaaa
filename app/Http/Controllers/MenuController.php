<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $nameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $statusColumn = Schema::hasColumn('products', 'status') ? 'status' : 'is_active';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';

        $query = Product::query()
            ->with('category')
            ->where($statusColumn, $statusColumn === 'status' ? 'available' : true)
            ->where($stockColumn, '>', 0)
            ->orderBy('sort_order')
            ->orderBy($nameColumn);

        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        if ($request->filled('search')) {
            $query->where($nameColumn, 'like', '%'.$request->search.'%');
        }

        $products = $query->latest()->paginate(12);
        $categories = Category::where('is_active', true)->get();

        return view('menu', compact('products', 'categories'));
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $statusColumn = Schema::hasColumn('products', 'status') ? 'status' : 'is_active';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';

        $related = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where($statusColumn, $statusColumn === 'status' ? 'available' : true)
            ->where($stockColumn, '>', 0)
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('product', compact('product', 'related'));
    }
}
