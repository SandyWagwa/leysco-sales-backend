<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $engineOils = Category::where('slug', 'engine-oils')->first();
        $mineralOils = Category::where('slug', 'mineral-oils')->first();
        $syntheticOils = Category::where('slug', 'synthetic-oils')->first();

        $products = [
            [
                'sku' => 'SF-MAX-20W50',
                'name' => 'SuperFuel Max 20W-50',
                'category_id' => $engineOils?->id ?? 1,
                'subcategory_id' => $mineralOils?->id,
                'description' => 'High-performance mineral oil for heavy-duty engines',
                'price' => 4500.00,
                'tax_rate' => 16.0,
                'unit' => 'Liter',
                'packaging' => '5L Container',
                'min_order_quantity' => 1,
                'reorder_level' => 30,
            ],
            [
                'sku' => 'ED-SYN-5W30',
                'name' => 'EcoDrive Synthetic 5W-30',
                'category_id' => $engineOils?->id ?? 1,
                'subcategory_id' => $syntheticOils?->id,
                'description' => 'Fully synthetic oil for modern passenger vehicles',
                'price' => 7200.00,
                'tax_rate' => 16.0,
                'unit' => 'Liter',
                'packaging' => '4L Container',
                'min_order_quantity' => 1,
                'reorder_level' => 40,
            ],
        ];

        foreach ($products as $product) {
            $createdProduct = Product::updateOrCreate(
                ['sku' => $product['sku']],
                $product
            );

            // Create inventory for each warehouse
            $warehouses = Warehouse::all();
            foreach ($warehouses as $warehouse) {
                Inventory::updateOrCreate(
                    [
                        'product_id' => $createdProduct->id,
                        'warehouse_id' => $warehouse->id,
                    ],
                    [
                        'quantity' => rand(50, 200),
                        'reserved_quantity' => 0,
                    ]
                );
            }
        }
    }
}

