<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of all categories.
     */
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        return view('categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new category.
     */
    public function create()
    {
        return view('categories.create');
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        Category::create(['name' => trim($request->name)]);

        return redirect()->route('categories.index')
            ->with('success', 'Category "' . $request->name . '" created successfully.');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update(['name' => trim($request->name)]);

        return redirect()->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified category from storage.
     * Products in this category will have their category_id set to null.
     */
    public function destroy(Category $category)
    {
        // Unlink products instead of blocking deletion
        Product::where('category_id', $category->id)
            ->update(['category_id' => null]);

        $name = $category->name;
        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Category "' . $name . '" deleted. Products have been uncategorised.');
    }
}
