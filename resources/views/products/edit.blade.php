<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Product
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="bg-red-100 text-red-800 p-2 rounded mb-4">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('products.update', $product->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label for="name" class="block font-medium mb-1">Product Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}"
                            class="border rounded w-full p-2" required>
                    </div>

                    <div class="mb-4">
                        <label for="sku" class="block font-medium mb-1">SKU</label>
                        <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}"
                            class="border rounded w-full p-2" required>
                    </div>

                    <div class="mb-4">
                        <label for="price" class="block font-medium mb-1">Price</label>
                        <input type="number" step="0.01" name="price" id="price" value="{{ old('price', $product->price) }}"
                            class="border rounded w-full p-2" required>
                    </div>

                    <div class="mb-4">
                        <label for="stock" class="block font-medium mb-1">Stock</label>
                        <input type="number" name="stock" id="stock" value="{{ old('stock', $product->stock) }}"
                            class="border rounded w-full p-2" required>
                    </div>

                    <div class="mb-4">
                        <label for="category_id" class="block font-medium mb-1">Category</label>
                        <select name="category_id" id="category_id" class="border rounded w-full p-2">
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="block font-medium mb-1">Description</label>
                        <textarea name="description" id="description" rows="3" class="border rounded w-full p-2">{{ old('description', $product->description) }}</textarea>
                    </div>

                    {{-- Barcode (readonly - never changes) --}}
                    <div class="mb-4">
                        <label class="block font-medium mb-1">Barcode <span class="text-gray-400 text-sm">(auto-generated, read-only)</span></label>
                        <input type="text" value="{{ $product->barcode }}" class="border rounded w-full p-2 bg-gray-100" readonly>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700">
                            Update Product
                        </button>
                        <a href="{{ route('products.index') }}" class="bg-gray-200 text-gray-700 py-2 px-4 rounded hover:bg-gray-300">
                            Cancel
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
