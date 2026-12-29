<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Config;

class QrTable extends Model
{
    protected $fillable = [
        'table_number',
        'token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }

    public function url(): string
    {
        return route('qr.table', ['token' => $this->token]);
    }

    public static function isLocalAppUrl(): bool
    {
        $host = strtolower((string) parse_url((string) Config::get('app.url'), PHP_URL_HOST));

        return in_array($host, ['localhost', '127.0.0.1', '::1', ''], true);
    }
}
