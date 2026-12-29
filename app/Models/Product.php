<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'product_name',
        'slug',
        'description',
        'image',
        'price',
        'stock',
        'status',
        'sort_order',
        'is_featured',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->attributes['product_name'] ?? $this->attributes['name'] ?? null;
    }

    public function setNameAttribute(string $value): void
    {
        $column = array_key_exists('product_name', $this->attributes) ? 'product_name' : 'name';
        $this->attributes[$column] = $value;
    }

    public function getStockQuantityAttribute(): int
    {
        return (int) ($this->attributes['stock'] ?? $this->attributes['stock_quantity'] ?? 0);
    }

    public function setStockQuantityAttribute(int $value): void
    {
        $column = array_key_exists('stock', $this->attributes) ? 'stock' : 'stock_quantity';
        $this->attributes[$column] = $value;
    }

    public function getIsActiveAttribute(): bool
    {
        $active = array_key_exists('status', $this->attributes)
            ? $this->attributes['status'] === 'available'
            : (bool) ($this->attributes['is_active'] ?? false);

        return $active && $this->stock_quantity > 0;
    }

    public function setIsActiveAttribute(bool $value): void
    {
        $column = array_key_exists('status', $this->attributes) ? 'status' : 'is_active';
        $this->attributes[$column] = $column === 'status'
            ? ($value ? 'available' : 'unavailable')
            : $value;
    }

    public function getImageUrlAttribute(): ?string
    {
        $image = $this->attributes['image'] ?? null;

        if (! $image) {
            return null;
        }

        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        if (str_starts_with($image, 'products/')) {
            return url('/storage/'.$image);
        }

        if (str_starts_with($image, 'storage/products/')) {
            return url('/'.ltrim($image, '/'));
        }

        return asset(ltrim($image, '/'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
