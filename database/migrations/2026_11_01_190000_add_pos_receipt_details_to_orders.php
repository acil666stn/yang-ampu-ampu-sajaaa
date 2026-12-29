<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'order_type')) {
                $table->string('order_type', 20)->default('online');
            }
            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 30)->default('qris');
            }
            if (! Schema::hasColumn('orders', 'customer_name')) {
                $table->string('customer_name', 150)->nullable();
            }
            if (! Schema::hasColumn('orders', 'cashier_id')) {
                $table->unsignedBigInteger('cashier_id')->nullable();
            }
            if (! Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'amount_received')) {
                $table->decimal('amount_received', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('orders', 'change_amount')) {
                $table->decimal('change_amount', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        // Keep transaction and receipt data when rolling back an additive migration.
    }
};
