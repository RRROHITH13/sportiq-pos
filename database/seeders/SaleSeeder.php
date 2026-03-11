<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\User;

class SaleSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        $products = Product::all();

        if (!$user || $products->isEmpty()) {
            $this->command->warn('No user or products found. Run AdminUserSeeder and ProductSeeder first.');
            return;
        }

        // Generate 15 sample sales over the past 30 days
        for ($i = 0; $i < 15; $i++) {
            $itemCount = rand(1, 4);
            $selectedProducts = $products->random($itemCount);
            $items = [];
            $total = 0;

            foreach ($selectedProducts as $product) {
                $qty = rand(1, 3);
                $subtotal = $product->price * $qty;
                $total += $subtotal;
                $items[] = [
                    'product'  => $product,
                    'quantity' => $qty,
                    'price'    => $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            $paymentMethod = rand(0, 1) ? 'cash' : 'card';
            $amountTendered = $paymentMethod === 'cash' ? ceil($total / 100) * 100 + rand(0, 2) * 50 : null;
            $change = $paymentMethod === 'cash' ? $amountTendered - $total : null;

            $sale = Sale::create([
                'user_id'         => $user->id,
                'total'           => $total,
                'payment_method'  => $paymentMethod,
                'amount_tendered' => $amountTendered,
                'change'          => $change,
                'created_at'      => now()->subDays(rand(0, 30))->subHours(rand(0, 8)),
                'updated_at'      => now(),
            ]);

            foreach ($items as $item) {
                SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $item['product']->id,
                    'quantity'   => $item['quantity'],
                    'price'      => $item['price'],
                    'subtotal'   => $item['subtotal'],
                ]);
            }
        }
    }
}
