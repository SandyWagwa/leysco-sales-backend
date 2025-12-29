<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Engine Oils',
                'slug' => 'engine-oils',
                'parent_id' => null,
                'description' => 'Engine oils and lubricants',
            ],
            [
                'name' => 'Mineral Oils',
                'slug' => 'mineral-oils',
                'parent_id' => null,
                'description' => 'Mineral engine oils',
            ],
            [
                'name' => 'Synthetic Oils',
                'slug' => 'synthetic-oils',
                'parent_id' => null,
                'description' => 'Synthetic engine oils',
            ],
        ];

        foreach ($categories as $category) {
            $parent = Category::where('name', $category['name'])->first();
            if (!$parent && isset($category['parent_id'])) {
                $parentName = match($category['parent_id']) {
                    'Engine Oils' => 'Engine Oils',
                    default => null,
                };
                if ($parentName) {
                    $parent = Category::where('name', $parentName)->first();
                    if ($parent) {
                        $category['parent_id'] = $parent->id;
                    }
                }
            }
            
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }

        // Create subcategories
        $engineOils = Category::where('slug', 'engine-oils')->first();
        if ($engineOils) {
            $mineralOils = Category::where('slug', 'mineral-oils')->first();
            $syntheticOils = Category::where('slug', 'synthetic-oils')->first();
            
            if ($mineralOils) {
                $mineralOils->update(['parent_id' => $engineOils->id]);
            }
            if ($syntheticOils) {
                $syntheticOils->update(['parent_id' => $engineOils->id]);
            }
        }
    }
}

