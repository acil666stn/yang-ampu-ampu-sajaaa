<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roleNameColumn = Schema::hasColumn('roles', 'role_name') ? 'role_name' : 'name';
        $roles = [
            ['name' => 'Customer', 'slug' => 'customer'],
            ['name' => 'Cashier', 'slug' => 'cashier'],
            ['name' => 'Admin', 'slug' => 'admin'],
        ];

        foreach ($roles as $role) {
            $existingRole = DB::table('roles')->where('slug', $role['slug'])->exists();
            $values = [$roleNameColumn => $role['name'], 'updated_at' => now()];

            if (! $existingRole) {
                $values['created_at'] = now();
            }

            DB::table('roles')->updateOrInsert(['slug' => $role['slug']], $values);
        }

        $users = [
            [
                'name' => 'Admin AmpuCoffe',
                'username' => 'admin',
                'email' => 'admin@ampucoffe.local',
                'password' => 'admin123',
                'role_slug' => 'admin',
            ],
            [
                'name' => 'Kasir AmpuCoffe',
                'username' => 'kasir',
                'email' => 'kasir@ampucoffe.local',
                'password' => 'kasir123',
                'role_slug' => 'cashier',
            ],
        ];

        foreach ($users as $user) {
            $roleId = DB::table('roles')->where('slug', $user['role_slug'])->value('id');
            $existingUser = DB::table('users')->where('username', $user['username'])->exists();
            $values = [
                'role_id' => $roleId,
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => null,
                'status' => 'active',
                'email_verified_at' => now(),
                'password' => Hash::make($user['password']),
                'updated_at' => now(),
            ];

            if (! $existingUser) {
                $values['created_at'] = now();
            }

            DB::table('users')->updateOrInsert(['username' => $user['username']], $values);
        }

        $categoryNameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        $categories = [
            ['name' => 'Coffee', 'slug' => 'coffee', 'description' => 'Espresso drinks and brewed coffee.'],
            ['name' => 'Non-Coffee', 'slug' => 'non-coffee', 'description' => 'Refreshing tea, chocolate, and other non-coffee drinks.'],
            ['name' => 'Snack', 'slug' => 'snacks-food', 'description' => 'A selection of snacks to enjoy with your coffee or drink.'],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $category['slug']],
                [
                    $categoryNameColumn => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                    'updated_at' => now(),
                ]
            );
        }

        DB::table('categories')
            ->whereNotIn('slug', array_column($categories, 'slug'))
            ->update(['is_active' => false, 'updated_at' => now()]);

        $categoryIds = DB::table('categories')->whereIn('slug', array_column($categories, 'slug'))
            ->pluck('id', 'slug');

        $productNameColumn = Schema::hasColumn('products', 'product_name') ? 'product_name' : 'name';
        $stockColumn = Schema::hasColumn('products', 'stock') ? 'stock' : 'stock_quantity';
        $hasProductStatus = Schema::hasColumn('products', 'status');
        $hasProductActive = Schema::hasColumn('products', 'is_active');
        $hasProductDeletedAt = Schema::hasColumn('products', 'deleted_at');
        $products = [
            ['name' => 'Crash Coffee', 'slug' => 'crash-coffee', 'category_id' => $categoryIds['coffee'], 'description' => 'A bold, smooth coffee made fresh to order.', 'price' => 8000, 'sort_order' => 1, 'is_featured' => true, 'image' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Coffee Latte', 'slug' => 'coffee-latte', 'category_id' => $categoryIds['coffee'], 'description' => 'Espresso blended with smooth steamed milk.', 'price' => 12000, 'sort_order' => 2, 'is_featured' => true, 'image' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Americano', 'slug' => 'americano', 'category_id' => $categoryIds['coffee'], 'description' => 'Espresso and water for a clean, balanced coffee.', 'price' => 10000, 'sort_order' => 3, 'is_featured' => true, 'image' => 'https://images.unsplash.com/photo-1498804103079-a4f7ad0a4f83?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Coffee Palm Sugar', 'slug' => 'coffee-palm-sugar', 'category_id' => $categoryIds['coffee'], 'description' => 'Coffee with the mellow sweetness of palm sugar.', 'price' => 13000, 'sort_order' => 4, 'is_featured' => true, 'image' => 'https://images.unsplash.com/photo-1511920170033-f8396924c348?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Caramel Regal', 'slug' => 'caramel-regal', 'category_id' => $categoryIds['coffee'], 'description' => 'A creamy coffee with caramel and biscuit notes.', 'price' => 14000, 'sort_order' => 5, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Butterchotch', 'slug' => 'butterchotch', 'category_id' => $categoryIds['coffee'], 'description' => 'A mellow, sweet butterscotch-style coffee.', 'price' => 15000, 'sort_order' => 6, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Matchalatte', 'slug' => 'coffee-matchalatte', 'category_id' => $categoryIds['coffee'], 'description' => 'A smooth latte with matcha flavor.', 'price' => 15000, 'sort_order' => 7, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Signature', 'slug' => 'signature', 'category_id' => $categoryIds['coffee'], 'description' => 'AmpuCoffe’s signature coffee selection.', 'price' => 25000, 'sort_order' => 8, 'is_featured' => true, 'image' => 'https://images.unsplash.com/photo-1511920170033-f8396924c348?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Manual Brew', 'slug' => 'manual-brew', 'category_id' => $categoryIds['coffee'], 'description' => 'Freshly prepared manual brew. Please ask us for today’s price.', 'price' => null, 'sort_order' => 9, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Iced Tea', 'slug' => 'iced-tea', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Classic chilled tea served over ice.', 'price' => 5000, 'sort_order' => 10, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Lemon Tea', 'slug' => 'lemon-tea', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Refreshing iced tea with a bright lemon flavor.', 'price' => 8000, 'sort_order' => 11, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1513558161293-cdab765edfd7?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Teh Tarik', 'slug' => 'teh-tarik', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Creamy pulled tea with a rich, comforting taste.', 'price' => 9000, 'sort_order' => 12, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Milo + Full Cream', 'slug' => 'milo-full-cream', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Chocolate malt drink blended with full-cream milk.', 'price' => 10000, 'sort_order' => 13, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1542990253-0b8be2e4e6d4?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Chocholatte', 'slug' => 'chocholatte', 'category_id' => $categoryIds['non-coffee'], 'description' => 'A rich, creamy chocolate drink.', 'price' => 10000, 'sort_order' => 14, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Kusuda', 'slug' => 'kusuda', 'category_id' => $categoryIds['non-coffee'], 'description' => 'A refreshing AmpuCoffe non-coffee drink.', 'price' => 10000, 'sort_order' => 15, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Red Velvet', 'slug' => 'red-velvet', 'category_id' => $categoryIds['non-coffee'], 'description' => 'A creamy red velvet-flavored drink.', 'price' => 12000, 'sort_order' => 16, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Thai Tea', 'slug' => 'thai-tea', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Sweet, creamy Thai-style tea served chilled.', 'price' => 14000, 'sort_order' => 17, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Matchalatte', 'slug' => 'non-coffee-matchalatte', 'category_id' => $categoryIds['non-coffee'], 'description' => 'Matcha blended with smooth milk.', 'price' => 14000, 'sort_order' => 18, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Otak-Otak', 'slug' => 'otak-otak', 'category_id' => $categoryIds['snacks-food'], 'description' => 'A savory snack, served warm.', 'price' => 8000, 'sort_order' => 19, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Pop Mie', 'slug' => 'pop-mie', 'category_id' => $categoryIds['snacks-food'], 'description' => 'A quick, warm cup of instant noodles.', 'price' => 8000, 'sort_order' => 20, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Classic Toast', 'slug' => 'classic-toast', 'category_id' => $categoryIds['snacks-food'], 'description' => 'Toasted bread for a simple, satisfying bite.', 'price' => 10000, 'sort_order' => 21, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1525351484163-7529414344d8?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Cireng', 'slug' => 'cireng', 'category_id' => $categoryIds['snacks-food'], 'description' => 'Crispy Indonesian tapioca fritters.', 'price' => 10000, 'sort_order' => 22, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1625944525533-473f1a3d54e7?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Kebab', 'slug' => 'kebab', 'category_id' => $categoryIds['snacks-food'], 'description' => 'A savory kebab wrap prepared fresh.', 'price' => 10000, 'sort_order' => 23, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'French Fries', 'slug' => 'french-fries', 'category_id' => $categoryIds['snacks-food'], 'description' => 'Golden, crispy fries served warm.', 'price' => 12000, 'sort_order' => 24, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Mixed Platter', 'slug' => 'mixed-platter', 'category_id' => $categoryIds['snacks-food'], 'description' => 'A shareable platter of assorted snacks.', 'price' => 15000, 'sort_order' => 25, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Original Roti Meriam', 'slug' => 'original-roti-meriam', 'category_id' => $categoryIds['snacks-food'], 'description' => 'Flaky, buttery roti meriam served warm.', 'price' => 10000, 'sort_order' => 26, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1601050690597-df0568f70950?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Chocolate Cheese Roti Meriam', 'slug' => 'chocolate-cheese-roti-meriam', 'category_id' => $categoryIds['snacks-food'], 'description' => 'Roti meriam topped with chocolate and cheese.', 'price' => 13000, 'sort_order' => 27, 'is_featured' => false, 'image' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=80'],
        ];

        $activeSlugs = [];

        foreach ($products as $attributes) {
            $activeSlugs[] = $attributes['slug'];
            $existing = DB::table('products')->where('slug', $attributes['slug'])->first();
            $values = [
                'category_id' => $attributes['category_id'],
                $productNameColumn => $attributes['name'],
                'description' => $attributes['description'],
                'price' => $attributes['price'],
                'image' => $attributes['image'],
                'sort_order' => $attributes['sort_order'],
                'is_featured' => $attributes['is_featured'],
                'updated_at' => now(),
            ];

            if ($hasProductStatus) {
                $values['status'] = 'available';
            }

            if ($hasProductActive) {
                $values['is_active'] = true;
            }

            if ($hasProductDeletedAt) {
                $values['deleted_at'] = null;
            }

            if (! $existing) {
                $values[$stockColumn] = 25;
                $values['created_at'] = now();
            }

            DB::table('products')->updateOrInsert(
                ['slug' => $attributes['slug']],
                $values
            );
        }

        $inactiveValues = ['updated_at' => now()];

        if ($hasProductStatus) {
            $inactiveValues['status'] = 'unavailable';
        }

        if ($hasProductActive) {
            $inactiveValues['is_active'] = false;
        }

        DB::table('products')->whereNotIn('slug', $activeSlugs)->update($inactiveValues);
    }
}
