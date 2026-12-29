<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'rounding_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('rounding_amount', 12, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        // Keep receipt details when rolling back.
    }
};
