<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Categories</h2>
            <a href="{{ route('categories.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg text-sm font-semibold transition-colors">
                + Add Category
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                @if(session('success'))
                    <div class="bg-green-100 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">✅ {{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="bg-red-100 text-red-800 px-4 py-3 rounded-lg mb-4 text-sm">⚠️ {{ session('error') }}</div>
                @endif

                @if($categories->isEmpty())
                    <div class="text-center py-16 text-gray-400">
                        <div class="text-5xl mb-3">🗂️</div>
                        <p class="text-lg font-medium text-gray-500">No categories yet</p>
                        <p class="text-sm mt-1">Add your first category to start organising products.</p>
                        <a href="{{ route('categories.create') }}"
                           class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white py-2 px-5 rounded-lg text-sm font-semibold transition-colors">
                            + Add Category
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="text-left px-4 py-3 font-semibold text-gray-600">Category Name</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-center">Products</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($categories as $category)
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 font-medium text-gray-800">
                                            {{ $category->name }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($category->products_count > 0)
                                                <a href="{{ route('products.index') }}"
                                                   class="inline-block bg-blue-100 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full hover:bg-blue-200 transition-colors">
                                                    {{ $category->products_count }} product{{ $category->products_count !== 1 ? 's' : '' }}
                                                </a>
                                            @else
                                                <span class="text-gray-400 text-xs">No products</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('categories.edit', $category) }}"
                                                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                                    ✏️ Edit
                                                </a>

                                                @php
                                                    $confirmMsg = 'Delete category "' . addslashes($category->name) . '"?' . "\n\n"
                                                        . ($category->products_count > 0
                                                            ? $category->products_count . ' product(s) will become uncategorised.'
                                                            : 'It has no products.');
                                                @endphp
                                                <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                                      onsubmit="return confirm({{ json_encode($confirmMsg) }})">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="bg-red-100 hover:bg-red-200 text-red-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                                        🗑 Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="text-xs text-gray-400 mt-3">
                        {{ $categories->count() }} {{ $categories->count() === 1 ? 'category' : 'categories' }} total.
                        Deleting a category will uncategorise its products — it won't delete them.
                    </p>
                @endif

            </div>
        </div>
    </div>
</x-app-layout>
