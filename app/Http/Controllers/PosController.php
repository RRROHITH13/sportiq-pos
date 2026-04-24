<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PosController extends Controller
{
    /* =========================
       CART HELPERS
    ========================== */

    private function getCart()
    {
        return session()->get('cart', [
            'items' => [],
            'total' => 0,
        ]);
    }

    private function saveCart($cart)
    {
        session()->put('cart', $cart);
    }

    private function calculateTotal($items)
    {
        return array_sum(array_column($items, 'subtotal'));
    }

    public function index()
    {
        return view('pos.index');
    }

    public function getCartJson()
    {
        return response()->json($this->getCart());
    }

    /* =========================
       ADD BY BARCODE
    ========================== */

    public function addByBarcode(Request $request)
    {
        $request->validate(['barcode' => 'required|string']);

        $product = Product::where('barcode', $request->barcode)->first();

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found']);
        }

        if ($product->stock <= 0) {
            return response()->json(['success' => false, 'message' => $product->name . ' is out of stock']);
        }

        $cart  = $this->getCart();
        $items = $cart['items'];
        $found = false;

        foreach ($items as &$item) {
            if ($item['product_id'] == $product->id) {
                if ($product->stock < $item['quantity'] + 1) {
                    return response()->json(['success' => false, 'message' => 'Only ' . $product->stock . ' in stock']);
                }
                $item['quantity']++;
                $item['subtotal'] = $item['price'] * $item['quantity'];
                $item['stock']    = $product->stock; // keep stock fresh
                $found = true;
                break;
            }
        }

        if (!$found) {
            $items[] = [
                'product_id' => $product->id,
                'name'       => $product->name,
                'sku'        => $product->sku ?? '',
                'price'      => (float) $product->price,
                'quantity'   => 1,
                'subtotal'   => (float) $product->price,
                'stock'      => $product->stock,
            ];
        }

        $cart['items'] = $items;
        $cart['total'] = $this->calculateTotal($items);
        $this->saveCart($cart);

        return response()->json(['success' => true, 'cart' => $cart]);
    }

    /* =========================
       SEARCH PRODUCTS
    ========================== */

    public function searchProducts(Request $request)
    {
        $q = $request->input('query', '');

        $products = Product::with('category')
            ->where(function ($query) use ($q) {
                $query->where('name',     'like', "%{$q}%")
                      ->orWhere('sku',    'like', "%{$q}%")
                      ->orWhere('barcode','like', "%{$q}%");
            })
            ->orderByRaw('stock > 0 DESC')
            ->limit(12)
            ->get();

        return response()->json($products);
    }

    /* =========================
       UPDATE CART
       — Now validates quantity against live stock from DB
    ========================== */

    public function updateCart(Request $request)
    {
        $cart  = $this->getCart();
        $items = $cart['items'];

        foreach ($items as &$item) {
            if ($item['product_id'] == $request->product_id) {
                $newQty = max(1, (int) $request->quantity);

                // Fetch live stock from DB to prevent overselling
                $product = Product::find($item['product_id']);
                if ($product && $newQty > $product->stock) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Only ' . $product->stock . ' in stock for "' . $product->name . '"',
                    ], 422);
                }

                $item['quantity'] = $newQty;
                $item['subtotal'] = $item['price'] * $item['quantity'];
                // Refresh cached stock value too
                if ($product) {
                    $item['stock'] = $product->stock;
                }
                break;
            }
        }

        $cart['items'] = $items;
        $cart['total'] = $this->calculateTotal($items);
        $this->saveCart($cart);

        return response()->json(['success' => true, 'cart' => $cart]);
    }

    /* =========================
       REMOVE / CLEAR CART
    ========================== */

    public function removeFromCart(Request $request)
    {
        if ($request->clear_all) {
            session()->forget('cart');
            return response()->json(['success' => true]);
        }

        $cart = $this->getCart();

        $cart['items'] = array_values(array_filter(
            $cart['items'],
            fn ($item) => $item['product_id'] != $request->product_id
        ));

        $cart['total'] = $this->calculateTotal($cart['items']);
        $this->saveCart($cart);

        return response()->json(['success' => true, 'cart' => $cart]);
    }

    /* =========================
       COMPLETE SALE
       — Always returns JSON, even on exception.
       — Catches ValidationException so validate() never causes
         an HTML redirect when called from a fetch().
    ========================== */

    public function completeSale(Request $request)
    {
        try {
            $cart = $this->getCart();

            if (empty($cart['items'])) {
                return response()->json(['success' => false, 'message' => 'Cart is empty'], 422);
            }

            $validated = $request->validate([
                'payment_method'  => 'required|in:cash,card',
                'amount_tendered' => 'nullable|numeric|min:0',
                'discount'        => 'nullable|numeric|min:0',
            ]);

            $isCash   = $validated['payment_method'] === 'cash';
            $amt      = (float) ($validated['amount_tendered'] ?? 0);
            $discount = (float) ($validated['discount'] ?? 0);
            $cartTotal = (float) $cart['total'];

            if ($discount > $cartTotal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Discount cannot be greater than the cart total',
                ], 422);
            }

            $total  = round($cartTotal - $discount, 2);
            $change = $isCash ? round($amt - $total, 2) : null;

            if ($isCash && $amt < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'Amount tendered (LKR ' . number_format($amt, 2) . ') is less than total (LKR ' . number_format($total, 2) . ')',
                ], 422);
            }

            $sale = null;

            DB::transaction(function () use ($cart, $validated, $isCash, $total, $discount, $change, &$sale) {
                $sale = Sale::create([
                    'user_id'         => auth()->id(),
                    'total'           => $total,
                    'discount'        => $discount,
                    'payment_method'  => $validated['payment_method'],
                    'amount_tendered' => $isCash ? $validated['amount_tendered'] : null,
                    'change'          => $change,
                ]);

                foreach ($cart['items'] as $item) {
                    $product = Product::lockForUpdate()->find($item['product_id']);
                    if (!$product || $product->stock < $item['quantity']) {
                        $name = $product ? $product->name : 'Unknown Product';
                        throw new \Exception("Insufficient stock for {$name}. Only " . ($product->stock ?? 0) . " available.");
                    }

                    SaleItem::create([
                        'sale_id'    => $sale->id,
                        'product_id' => $item['product_id'],
                        'quantity'   => $item['quantity'],
                        'price'      => $item['price'],
                        'subtotal'   => $item['subtotal'],
                    ]);

                    $product->decrement('stock', $item['quantity']);
                }
            });

            session()->forget('cart');

            return response()->json([
                'success'  => true,
                'message'  => 'Sale completed!',
                'sale_id'  => $sale->id,
                'sale_ref' => '#' . str_pad($sale->id, 6, '0', STR_PAD_LEFT),
                'total'    => number_format($sale->total, 2),
                'discount' => number_format($sale->discount, 2),
                'payment'  => $validated['payment_method'],
                'tendered' => $isCash ? number_format($amt, 2)    : null,
                'change'   => $isCash ? number_format($change, 2) : null,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation failed';
            return response()->json(['success' => false, 'message' => $msg], 422);

        } catch (\Exception $e) {
            Log::error('completeSale: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Sale could not be saved — ' . $e->getMessage(),
            ], 500);
        }
    }
}
