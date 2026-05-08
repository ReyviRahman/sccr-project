<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $mainCourse = Category::where('slug', 'main-course')->first();
        $appetizers = Category::where('slug', 'appetizers')->first();
        $drinks = Category::where('slug', 'drinks')->first();
        $desserts = Category::where('slug', 'desserts')->first();

        $menuItems = [
            // Main Course
            [
                'category_id' => $mainCourse->id,
                'name' => 'Nasi Goreng Spesial',
                'description' => 'Fried rice with chicken, shrimp, and vegetables',
                'price' => 35000,
                'is_available' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $mainCourse->id,
                'name' => 'Mie Ayam Bakso',
                'description' => 'Chicken noodles with meatballs',
                'price' => 28000,
                'is_available' => true,
                'sort_order' => 2,
            ],
            [
                'category_id' => $mainCourse->id,
                'name' => 'Sate Ayam',
                'description' => 'Chicken satay with peanut sauce',
                'price' => 30000,
                'is_available' => true,
                'sort_order' => 3,
            ],
            [
                'category_id' => $mainCourse->id,
                'name' => 'Ayam Goreng Crispy',
                'description' => 'Crispy fried chicken with sambal',
                'price' => 32000,
                'is_available' => true,
                'sort_order' => 4,
            ],
            // Appetizers
            [
                'category_id' => $appetizers->id,
                'name' => 'Spring Rolls',
                'description' => 'Crispy vegetable spring rolls',
                'price' => 18000,
                'is_available' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $appetizers->id,
                'name' => 'Tahu Goreng',
                'description' => 'Fried tofu with sweet soy sauce',
                'price' => 15000,
                'is_available' => true,
                'sort_order' => 2,
            ],
            // Drinks
            [
                'category_id' => $drinks->id,
                'name' => 'Es Teh Manis',
                'description' => 'Sweet iced tea',
                'price' => 8000,
                'is_available' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $drinks->id,
                'name' => 'Es Jeruk',
                'description' => 'Fresh orange juice',
                'price' => 12000,
                'is_available' => true,
                'sort_order' => 2,
            ],
            [
                'category_id' => $drinks->id,
                'name' => 'Kopi Tubruk',
                'description' => 'Traditional Indonesian coffee',
                'price' => 10000,
                'is_available' => true,
                'sort_order' => 3,
            ],
            // Desserts
            [
                'category_id' => $desserts->id,
                'name' => 'Es Campur',
                'description' => 'Mixed ice dessert with fruits',
                'price' => 15000,
                'is_available' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $desserts->id,
                'name' => 'Pisang Goreng',
                'description' => 'Fried banana with chocolate',
                'price' => 12000,
                'is_available' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($menuItems as $item) {
            MenuItem::create($item);
        }
    }
}
