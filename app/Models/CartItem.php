<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'quantity', 'unit_price', 'subtotal'];

    public function getUnitPriceAttribute(): ?string
    {
        return $this->attributes['price'] ?? $this->attributes['unit_price'] ?? null;
    }

    public function setUnitPriceAttribute(string|int|float $value): void
    {
        $column = Schema::hasColumn('cart_items', 'price') ? 'price' : 'unit_price';
        $this->attributes[$column] = $value;
    }

    public function getSubtotalAttribute(): float
    {
        return (float) $this->quantity * (float) $this->unit_price;
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
