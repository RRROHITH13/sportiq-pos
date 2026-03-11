<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            POS Selling Screen
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                {{-- Barcode input --}}
                <div class="mb-4">
                    <label for="barcode" class="block font-medium mb-1">Scan or Enter Barcode</label>
                    <input type="text" id="barcode" class="border rounded w-full p-2" autofocus placeholder="Scan barcode and press Enter...">
                </div>

                {{-- Product Table --}}
                <table class="w-full border border-gray-300 rounded mb-4">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-4 py-2">Product</th>
                            <th class="border px-4 py-2">Price</th>
                            <th class="border px-4 py-2">Quantity</th>
                            <th class="border px-4 py-2">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="pos-items">
                        {{-- Items will be added dynamically --}}
                    </tbody>
                </table>

                {{-- Total --}}
                <div class="text-right mb-4 text-lg">
                    <span class="font-bold">Total: </span> LKR <span id="pos-total">0.00</span>
                </div>

                <button id="checkout" class="bg-green-600 text-white py-2 px-6 rounded hover:bg-green-700 text-lg">
                    Complete Sale
                </button>

            </div>
        </div>
    </div>

    {{-- JS for simple POS logic --}}
    <script>
    let posItems = [];
    const products = @json(\App\Models\Product::all());

    document.getElementById('barcode').addEventListener('keypress', function(e){
        if(e.key === 'Enter'){
            const code = e.target.value.trim();
            e.target.value = '';

            const product = products.find(p => p.barcode == code);
            if(!product){
                alert('Product not found!');
                return;
            }

            const existing = posItems.find(item => item.id == product.id);
            if(existing){
                existing.quantity++;
                existing.subtotal = existing.price * existing.quantity;
            } else {
                posItems.push({
                    id: product.id,
                    name: product.name,
                    price: parseFloat(product.price),
                    quantity: 1,
                    subtotal: parseFloat(product.price)
                });
            }

            renderPOS();
        }
    });

    function renderPOS(){
        const tbody = document.getElementById('pos-items');
        tbody.innerHTML = '';
        let total = 0;

        posItems.forEach(item => {
            total += item.subtotal;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="border px-4 py-2">${item.name}</td>
                <td class="border px-4 py-2">${item.price.toFixed(2)}</td>
                <td class="border px-4 py-2">${item.quantity}</td>
                <td class="border px-4 py-2">${item.subtotal.toFixed(2)}</td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('pos-total').textContent = total.toFixed(2);
    }

    document.getElementById('checkout').addEventListener('click', function(){
        if(posItems.length === 0){
            alert('No items to checkout!');
            return;
        }

        // TODO: Submit sale to backend in a future phase
        alert('Sale completed! Total: LKR ' + document.getElementById('pos-total').textContent);
        posItems = [];
        renderPOS();
    });
    </script>
</x-app-layout>
