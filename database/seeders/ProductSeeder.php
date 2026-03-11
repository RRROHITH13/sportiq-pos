<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Helpers\BarcodeHelper;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Men
            ['name' => 'Men\'s Running Shorts',     'category' => 'Men',        'price' => 1800.00, 'stock' => 50],
            ['name' => 'Men\'s Polo Shirt',          'category' => 'Men',        'price' => 2500.00, 'stock' => 40],
            ['name' => 'Men\'s Track Pants',         'category' => 'Men',        'price' => 3200.00, 'stock' => 30],
            ['name' => 'Men\'s Compression Tee',     'category' => 'Men',        'price' => 2200.00, 'stock' => 35],

            // Women
            ['name' => 'Women\'s Yoga Pants',        'category' => 'Women',      'price' => 3500.00, 'stock' => 45],
            ['name' => 'Women\'s Sports Bra',        'category' => 'Women',      'price' => 1900.00, 'stock' => 60],
            ['name' => 'Women\'s Running Tee',       'category' => 'Women',      'price' => 2100.00, 'stock' => 40],
            ['name' => 'Women\'s Zip Hoodie',        'category' => 'Women',      'price' => 4200.00, 'stock' => 25],

            // Kids
            ['name' => 'Kids\' Football Kit',        'category' => 'Kids',       'price' => 2800.00, 'stock' => 20],
            ['name' => 'Kids\' Training Shorts',     'category' => 'Kids',       'price' => 1200.00, 'stock' => 35],
            ['name' => 'Kids\' Sports Socks (3pk)',  'category' => 'Kids',       'price' => 650.00,  'stock' => 80],

            // Footwear
            ['name' => 'Running Shoes - Men',        'category' => 'Footwear',   'price' => 12500.00,'stock' => 15],
            ['name' => 'Running Shoes - Women',      'category' => 'Footwear',   'price' => 11800.00,'stock' => 15],
            ['name' => 'Futsal Shoes',               'category' => 'Footwear',   'price' => 8500.00, 'stock' => 10],
            ['name' => 'Flip Flops',                 'category' => 'Footwear',   'price' => 900.00,  'stock' => 50],

            // Accessories
            ['name' => 'Sports Water Bottle',        'category' => 'Accessories','price' => 1500.00, 'stock' => 60],
            ['name' => 'Gym Gloves',                 'category' => 'Accessories','price' => 1200.00, 'stock' => 30],
            ['name' => 'Sports Headband',            'category' => 'Accessories','price' => 450.00,  'stock' => 70],
            ['name' => 'Knee Support Brace',         'category' => 'Accessories','price' => 2200.00, 'stock' => 20],

            // Sportswear
            ['name' => 'Football Jersey',            'category' => 'Sportswear', 'price' => 3800.00, 'stock' => 25],
            ['name' => 'Cricket Whites Set',         'category' => 'Sportswear', 'price' => 5500.00, 'stock' => 10],
            ['name' => 'Basketball Jersey',          'category' => 'Sportswear', 'price' => 3200.00, 'stock' => 20],
        ];

        foreach ($products as $data) {
            $category = Category::where('name', $data['category'])->first();

            // Generate unique SKU
            do {
                $sku = 'SKU-' . strtoupper(Str::random(6));
            } while (Product::where('sku', $sku)->exists());

            Product::firstOrCreate(
                ['name' => $data['name']],
                [
                    'sku'         => $sku,
                    'barcode'     => BarcodeHelper::generateUniqueBarcode(),
                    'price'       => $data['price'],
                    'stock'       => $data['stock'],
                    'category_id' => $category?->id,
                    'description' => null,
                ]
            );
        }
    }
}
