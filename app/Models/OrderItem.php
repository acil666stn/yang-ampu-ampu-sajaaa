<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'quantity', 'unit_price', 'subtotal', 'notes'];

    public function getTable(): string
    {
        return Schema::hasTable('order_details') ? 'order_details' : parent::getTable();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUnitPriceAttribute(): ?float
    {
        return $this->attributes['unit_price'] ?? $this->attributes['price'] ?? null;
    }
}
