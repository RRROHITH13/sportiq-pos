<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Helpers\BarcodeHelper;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $colMap = [
            'name'    => 'name',
            'price'   => 'price',
            'stock'   => 'stock',
            'created' => 'created_at',
        ];
        $col = $colMap[$request->query('sort', 'name')] ?? 'name';
        $dir = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';

        $products    = Product::with('category')->orderBy($col, $dir)->get();
        $currentRoll = Setting::get('current_roll', 'receipt');
        return view('products.index', compact('products', 'currentRoll'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'nullable|string|unique:products,sku',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
        ]);

        if (empty($validated['sku'])) {
            do { $sku = 'SKU-' . strtoupper(Str::random(6)); }
            while (Product::where('sku', $sku)->exists());
            $validated['sku'] = $sku;
        }

        $validated['barcode'] = BarcodeHelper::generateUniqueBarcode();
        Product::create($validated);
        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        return redirect()->route('products.index');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'sku'         => 'required|string|unique:products,sku,' . $product->id,
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
        ]);

        $product->update($validated);
        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        if (\App\Models\SaleItem::where('product_id', $product->id)->exists()) {
            return redirect()->route('products.index')->with('error', 'Cannot delete product: it is linked to past sales. Consider setting stock to 0 instead.');
        }

        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    // PDF / Print report — full product inventory
    public function pdfReport(Request $request)
    {
        $colMap = [
            'name'    => 'name',
            'price'   => 'price',
            'stock'   => 'stock',
            'created' => 'created_at',
        ];
        $sort = $request->query('sort', 'name');
        $col  = $colMap[$sort] ?? 'name';
        $dir  = $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc';

        $products = Product::with('category')->orderBy($col, $dir)->get();
        return view('products.pdf-report', compact('products', 'sort', 'dir'));
    }

    // Label print popup - only when Label Roll is loaded
    public function labelPrintView(Request $request, Product $product)
    {
        $roll = Setting::get('current_roll', 'receipt');

        if ($roll !== 'label') {
            return back()->with('error',
                'Receipt Roll loaded. Switch to Label Roll (50x25mm) in Settings first.');
        }

        $copies = max(1, min(50, (int) $request->query('copies', 1)));
        return view('products.label-print', compact('product', 'copies'));
    }
}
