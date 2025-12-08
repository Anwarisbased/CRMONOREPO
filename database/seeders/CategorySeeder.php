<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Flower', 'slug' => 'flower'],
            ['name' => 'Vapes', 'slug' => 'vapes'],
            ['name' => 'Edibles', 'slug' => 'edibles'],
            ['name' => 'Concentrates', 'slug' => 'concentrates'],
            ['name' => 'Merch', 'slug' => 'merch'],
        ];

        foreach ($categories as $category) {
            ProductCategory::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
