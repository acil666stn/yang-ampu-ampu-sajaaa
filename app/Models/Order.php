<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'cashier_id',
        'customer_name',
        'payment_method',
        'table_id',
        'table_number',
        'status_token',
        'idempotency_key',
        'status',
        'order_type',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'notes',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(QrTable::class, 'table_id');
    }

    public function customer(): BelongsTo
    {
        $foreignKey = Schema::hasColumn('orders', 'user_id') ? 'user_id' : 'customer_id';

        return $this->belongsTo(User::class, $foreignKey);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function getOrderNumberAttribute(): ?string
    {
        return $this->attributes['order_number'] ?? $this->attributes['order_code'] ?? null;
    }

    public function getStatusAttribute(): ?string
    {
        return $this->attributes['status'] ?? $this->attributes['order_status'] ?? null;
    }

    public function getCustomerIdAttribute(): ?int
    {
        $customerId = $this->attributes['customer_id'] ?? $this->attributes['user_id'] ?? null;

        return $customerId === null ? null : (int) $customerId;
    }

    public function noteValue(string $label): ?string
    {
        foreach (explode('|', (string) $this->notes) as $detail) {
            $parts = explode(':', trim($detail), 2);

            if (count($parts) === 2 && strcasecmp(trim($parts[0]), $label) === 0) {
                return trim($parts[1]);
            }
        }

        return null;
    }

    public function whatsappConfirmationUrl(): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) $this->noteValue('WhatsApp'));

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }

        if (! preg_match('/^62\d{8,13}$/', $phone)) {
            return null;
        }

        $cleanMessageValue = static fn (?string $value): string => preg_replace('/\s+/u', ' ', trim((string) $value));
        $items = $this->items->map(function ($item) use ($cleanMessageValue) {
            $name = $item->product?->name ?? __('ui.product_unavailable', [], 'id');

            return '- '.$cleanMessageValue($name).' x '.$item->quantity;
        })->implode("\n");
        $shipping = $cleanMessageValue($this->noteValue('Shipping') ?? __('ui.not_specified', [], 'id'));
        $total = '- '.__('ui.whatsapp_total', [
            'total' => 'Rp '.number_format((float) $this->total_amount, 0, ',', '.'),
        ], 'id');
        if (preg_match('/^Delivery\s*-\s*(.+)$/i', $shipping, $matches)) {
            $address = preg_replace('/\s+via\s+/i', ' dengan kurir ', trim($matches[1]));
            $address = rtrim($address, " \t\n\r\0\x0B.,;");
            $address = mb_strtoupper(mb_substr($address, 0, 1)).mb_substr($address, 1);
            $fulfillment = implode("\n", [
                $total,
                __('ui.whatsapp_delivery_address', ['address' => $address], 'id'),
                __('ui.whatsapp_delivery_eta', ['eta' => __('ui.delivery_eta', [], 'id')], 'id'),
            ]);
        } else {
            if (strcasecmp($shipping, 'Pickup') === 0) {
                $shipping = 'Ambil sendiri';
            } elseif (strcasecmp($shipping, 'Courier') === 0) {
                $shipping = 'Kurir';
            }
            $fulfillment = implode("\n", [
                $total,
                __('ui.whatsapp_shipping_details', ['shipping' => $shipping], 'id'),
            ]);
        }
        $customerName = $this->getAttribute('customer_name')
            ?: $this->customer?->name
            ?: __('ui.guest', [], 'id');
        $customerName = $cleanMessageValue($customerName);
        $buyerNote = trim((string) $this->noteValue('Customer notes'));
        $sections = [
            __('ui.whatsapp_greeting', ['customer' => $customerName], 'id'),
            '*'.$this->order_number."*\n".$items,
            $fulfillment,
        ];
        if ($buyerNote !== '') {
            $buyerNote = $cleanMessageValue($buyerNote);
            $sections[] = '> *'.__('ui.whatsapp_buyer_note', [], 'id').':* '.$buyerNote;
        }
        $sections[] = __('ui.whatsapp_closing', [], 'id');
        $message = implode("\n\n", $sections);

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }
}
