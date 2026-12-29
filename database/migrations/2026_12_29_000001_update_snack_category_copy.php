<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $nameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';

        DB::table('categories')->where('slug', 'snacks-food')->update([
            $nameColumn => 'Snack',
            'description' => 'A selection of snacks to enjoy with your coffee or drink.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $nameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';

        DB::table('categories')->where('slug', 'snacks-food')->update([
            $nameColumn => 'Snacks & Food',
            'description' => 'Savory snacks and food to enjoy with your drink.',
            'updated_at' => now(),
        ]);
    }
};
