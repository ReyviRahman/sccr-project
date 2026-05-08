<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Main Course', 'slug' => 'main-course', 'sort_order' => 1],
            ['name' => 'Appetizers', 'slug' => 'appetizers', 'sort_order' => 2],
            ['name' => 'Drinks', 'slug' => 'drinks', 'sort_order' => 3],
            ['name' => 'Desserts', 'slug' => 'desserts', 'sort_order' => 4],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
