<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Schema::hasTable('categories')
            ? Category::query()->where('is_active', true)->get()
            : collect();

        if (Schema::hasTable('products')) {
            $statusColumn = Schema::hasColumn('products', 'status') ? 'status' : 'is_active';
            $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';

            $featuredProducts = Product::query()
                ->with('category')
                ->where($statusColumn, $statusColumn === 'status' ? 'available' : true)
                ->where($stockColumn, '>', 0)
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->limit(4)
                ->get();
        } else {
            $featuredProducts = collect();
        }

        return view('home', compact('categories', 'featuredProducts'));
    }
}
