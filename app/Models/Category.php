<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['category_name', 'slug', 'is_active'];

    public function getNameAttribute(): ?string
    {
        return $this->attributes['category_name'] ?? $this->attributes['name'] ?? null;
    }

    public function setNameAttribute(string $value): void
    {
        $column = array_key_exists('category_name', $this->attributes) ? 'category_name' : 'name';
        $this->attributes[$column] = $value;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
