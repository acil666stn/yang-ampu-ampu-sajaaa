<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'product_name')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'sort_order')) {
                    $table->unsignedSmallInteger('sort_order')->default(0);
                }

                $table->decimal('price', 10, 2)->nullable()->change();
            });

            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'slug')) {
                $table->string('slug', 120)->nullable();
            }

            if (! Schema::hasColumn('categories', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        foreach (DB::table('categories')->whereNull('slug')->get(['id', 'category_name']) as $category) {
            DB::table('categories')
                ->where('id', $category->id)
                ->update(['slug' => Str::slug($category->category_name)]);
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'slug')) {
                $table->string('slug', 180)->nullable();
            }

            if (! Schema::hasColumn('products', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }

            if (! Schema::hasColumn('products', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0);
            }
        });

        DB::statement('ALTER TABLE products MODIFY price DECIMAL(12,2) NULL');

        foreach (DB::table('products')->whereNull('slug')->get(['id', 'product_name']) as $product) {
            DB::table('products')
                ->where('id', $product->id)
                ->update(['slug' => Str::slug($product->product_name).'-'.$product->id]);
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('slug');
        });

        DB::statement('ALTER TABLE products DROP INDEX product_name');

        Schema::table('products', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('products', 'product_name')) {
            DB::table('products')->whereNull('price')->update(['price' => 0]);

            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('sort_order');
                $table->decimal('price', 10, 2)->nullable(false)->change();
            });

            return;
        }

        DB::table('products')->whereNull('price')->update(['price' => 0]);

        if (DB::table('products')->select('product_name')->groupBy('product_name')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new \RuntimeException('Cannot restore unique product names while duplicate product names exist.');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'is_featured', 'sort_order']);
        });

        DB::statement('ALTER TABLE products ADD UNIQUE INDEX product_name (product_name)');

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->nullable(false)->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'is_active']);
        });
    }
};
