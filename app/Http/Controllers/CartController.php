<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = auth()->user()->cart()->with('items.product')->first();

        return view('cart', compact('cart'));
    }

    public function add(Product $product, Request $request): RedirectResponse
    {
        $request->validate([
            'quantity' => ['integer', 'min:1'],
        ]); 

        if (! $product->is_active || $product->price === null) {
            return back()->with('error', __('ui.menu_item_unavailable_online'));
        }

        $cart = auth()->user()->cart()->firstOrCreate([
            'user_id' => auth()->id(),
        ]);

        $quantity = $request->input('quantity', 1);

        if ($product->stock_quantity < $quantity) {
            return back()->with('error', __('ui.stock_insufficient_item'));
        }

        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQuantity = ($item?->quantity ?? 0) + $quantity;

        if ($product->stock_quantity < $newQuantity) {
            return back()->with('error', __('ui.stock_insufficient_quantity'));
        }

        if ($item) {
            $item->quantity = $newQuantity;
            $item->unit_price = $product->price;
            if (Schema::hasColumn('cart_items', 'subtotal')) {
                $item->subtotal = $newQuantity * $product->price;
            }
            $item->save();
        } else {
            $itemAttributes = [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ];

            if (Schema::hasColumn('cart_items', 'subtotal')) {
                $itemAttributes['subtotal'] = $quantity * $product->price;
            }

            $cart->items()->create($itemAttributes);
        }

        return redirect()->route('cart.index')->with('success', __('ui.product_added_cart'));
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($cartItem->cart->user_id !== auth()->id()) {
            abort(403);
        }

        if (! $cartItem->product->is_active || $cartItem->product->price === null) {
            return back()->with('error', __('ui.menu_item_no_longer_online'));
        }

        if ($cartItem->product->stock_quantity < $request->quantity) {
            return back()->with('error', __('ui.stock_insufficient_quantity'));
        }

        $cartItem->quantity = $request->quantity;
        $cartItem->unit_price = $cartItem->product->price;
        if (Schema::hasColumn('cart_items', 'subtotal')) {
            $cartItem->subtotal = $request->quantity * $cartItem->product->price;
        }
        $cartItem->save();

        return back()->with('success', __('ui.cart_updated'));
    }

    public function remove(CartItem $cartItem): RedirectResponse
    {
        if ($cartItem->cart->user_id !== auth()->id()) {
            abort(403);
        }

        $cart = $cartItem->cart;
        $cartItem->delete();
        return back()->with('success', __('ui.cart_item_removed'));
    }
}
