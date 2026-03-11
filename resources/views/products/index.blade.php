@php
    $currentRoll = \App\Models\Setting::get('current_roll', 'receipt');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Products</h2>
            <div class="flex items-center gap-3 text-sm">
                @if($currentRoll === 'label')
                    <span class="inline-flex items-center gap-1 bg-purple-100 text-purple-700 px-2.5 py-1 rounded-full text-xs font-semibold">🏷 Label Roll Active</span>
                @else
                    <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2.5 py-1 rounded-full text-xs font-semibold">🧾 Receipt Roll Active</span>
                @endif
                <a href="{{ route('settings.index') }}" class="text-xs text-gray-400 hover:text-blue-500 underline">change</a>
                <span id="printer-dot" class="inline-block w-2.5 h-2.5 rounded-full bg-gray-300"></span>
                <span id="printer-text" class="text-gray-400 text-xs">Printer…</span>
            </div>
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

                @if($currentRoll !== 'label')
                <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-4 text-sm flex items-center justify-between">
                    <span>⚠️ <strong>Label roll not loaded.</strong> Switch to the 50×25 mm label roll before printing labels.</span>
                    <a href="{{ route('settings.index') }}" class="text-xs bg-amber-200 hover:bg-amber-300 px-3 py-1 rounded-lg ml-4 font-medium whitespace-nowrap">Settings →</a>
                </div>
                @endif

                {{-- Toolbar --}}
                <div class="flex flex-wrap items-center gap-3 mb-5">
                    <a href="{{ route('products.create') }}"
                       class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg text-sm font-semibold transition-colors">
                        + Add New Product
                    </a>

                    {{-- PDF Report --}}
                    <a href="{{ route('products.pdf-report', ['sort' => request('sort','name'), 'dir' => request('dir','asc')]) }}"
                       target="_blank"
                       class="bg-emerald-600 hover:bg-emerald-700 text-white py-2 px-4 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1.5">
                        📄 Export PDF Report
                    </a>

                    {{-- Sort controls --}}
                    <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-2 ml-auto">
                        <span class="text-sm text-gray-500 font-medium">Sort by:</span>
                        <select name="sort" onchange="this.form.submit()"
                            class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white focus:ring-2 focus:ring-blue-300 focus:outline-none">
                            <option value="name"    {{ request('sort','name') === 'name'    ? 'selected' : '' }}>Name</option>
                            <option value="price"   {{ request('sort') === 'price'   ? 'selected' : '' }}>Price</option>
                            <option value="stock"   {{ request('sort') === 'stock'   ? 'selected' : '' }}>Stock</option>
                            <option value="created" {{ request('sort') === 'created' ? 'selected' : '' }}>Date Added</option>
                        </select>
                        <select name="dir" onchange="this.form.submit()"
                            class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm bg-white focus:ring-2 focus:ring-blue-300 focus:outline-none">
                            <option value="asc"  {{ request('dir','asc') === 'asc'  ? 'selected' : '' }}>↑ Ascending</option>
                            <option value="desc" {{ request('dir') === 'desc' ? 'selected' : '' }}>↓ Descending</option>
                        </select>
                    </form>
                </div>

                {{-- Table --}}
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200">
                                <th class="text-left px-4 py-3 font-semibold text-gray-600">Name</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-center">SKU</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-center">Barcode</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-right">Price (LKR)</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-center">Stock</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-center">Category</th>
                                <th class="px-4 py-3 font-semibold text-gray-600 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 font-medium text-gray-800">{{ $product->name }}</td>
                                <td class="px-4 py-3 text-center text-gray-400 text-xs font-mono">{{ $product->sku }}</td>
                                <td class="px-4 py-3 text-center">
                                    <img src="{{ route('barcode', $product->barcode) }}"
                                         alt="{{ $product->barcode }}" class="h-9 mx-auto">
                                    <div class="text-xs mt-0.5 text-gray-400 font-mono">{{ $product->barcode }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700">{{ number_format($product->price, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-bold px-2 py-0.5 rounded text-xs
                                        {{ $product->stock <= 0 ? 'bg-red-100 text-red-700' : ($product->stock <= 5 ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700') }}">
                                        {{ $product->stock }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center text-gray-500">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-center gap-2">

                                        {{-- Edit --}}
                                        <a href="{{ route('products.edit', $product->id) }}"
                                           class="text-blue-600 hover:text-blue-800 text-xs font-medium transition-colors">Edit</a>

                                        {{-- Print Label --}}
                                        <div class="flex items-center gap-1">
                                            <input type="number" id="copies-{{ $product->id }}" value="1"
                                                min="1" max="50"
                                                class="border border-gray-200 rounded w-12 p-0.5 text-center text-xs focus:ring-1 focus:ring-purple-300 focus:outline-none">
                                            @if($currentRoll === 'label')
                                                <button type="button"
                                                    onclick="openLabelPrint({{ $product->id }})"
                                                    class="text-purple-600 hover:text-purple-800 text-xs font-medium transition-colors whitespace-nowrap">
                                                    🏷 Print Label
                                                </button>
                                            @else
                                                <span class="text-gray-300 text-xs cursor-not-allowed"
                                                    title="Switch to Label Roll in Settings first">🏷 Label</span>
                                            @endif
                                        </div>

                                        {{-- Delete --}}
                                        <form action="{{ route('products.destroy', $product->id) }}"
                                              method="POST" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="text-red-400 hover:text-red-600 text-xs font-medium transition-colors"
                                                onclick="return confirm('Delete {{ addslashes($product->name) }}?')">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-gray-400 text-sm">
                                    No products found. <a href="{{ route('products.create') }}" class="text-blue-500 underline">Add one →</a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <script>
    const currentRoll = '{{ $currentRoll }}';

    function openLabelPrint(productId) {
        const copies = document.getElementById('copies-' + productId).value || 1;
        const url    = '/products/' + productId + '/label-print?copies=' + copies;
        window.open(url, '_blank', 'width=420,height=320,toolbar=0,scrollbars=0,resizable=0');
    }

    // Printer status
    (function () {
        fetch('{{ route("settings.printer-status") }}')
            .then(r => r.json())
            .then(d => {
                const dot  = document.getElementById('printer-dot');
                const text = document.getElementById('printer-text');
                dot.className  = 'inline-block w-2.5 h-2.5 rounded-full ' + (d.ok ? 'bg-green-500' : 'bg-red-500');
                text.textContent = d.ok ? 'Printer ✓' : 'Printer ✗';
                text.className   = 'text-xs ' + (d.ok ? 'text-green-600' : 'text-red-500');
            }).catch(() => {});
    })();
    </script>
</x-app-layout>
