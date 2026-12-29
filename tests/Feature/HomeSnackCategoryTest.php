<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
//cek doang
class HomeSnackCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_the_snack_category_with_its_description_and_photo(): void
    {
        $nameColumn = Schema::hasColumn('categories', 'category_name') ? 'category_name' : 'name';
        DB::table('categories')->insert([
            $nameColumn => 'Snacks & Food',
            'slug' => 'snacks-food',
            'description' => 'Old category description.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Snack</h5>', false)
            ->assertSee('A selection of snacks to enjoy with your coffee or drink.')
            ->assertSee('photo-1573080496219-bb080dd4f877')
            ->assertDontSee('Snacks &amp; Food');
    }
}
