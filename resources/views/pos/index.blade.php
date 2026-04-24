<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">🛒 Point of Sale</h2>
            @php $roll = \App\Models\Setting::get('current_roll','receipt'); @endphp
            <span class="text-xs px-3 py-1 rounded-full font-semibold
                {{ $roll === 'receipt' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                {{ $roll === 'receipt' ? '🧾 Receipt Roll' : '🏷 Label Roll' }}
            </span>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-3 gap-4">

                {{-- ══ LEFT: Cart ══════════════════════════════════════════ --}}
                <div class="col-span-2 bg-white p-4 rounded-lg shadow">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-lg font-bold text-gray-800">Current Sale</h2>
                        <button id="clear-cart"
                            class="text-xs text-red-500 hover:text-red-700 border border-red-200 hover:border-red-400 px-3 py-1 rounded-full transition">
                            🗑 Clear Cart
                        </button>
                    </div>

                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-gray-50 text-gray-500 text-xs uppercase tracking-wide">
                                <th class="text-left px-2 py-2">Item</th>
                                <th class="text-right px-2 py-2">Price</th>
                                <th class="text-center px-2 py-2 w-20">Qty</th>
                                <th class="text-right px-2 py-2">Subtotal</th>
                                <th class="px-2 py-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-items">
                            <tr id="empty-row">
                                <td colspan="5" class="text-center text-gray-400 py-10 text-sm">
                                    No items yet. Scan a barcode or search below.
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="flex justify-end mt-3 pt-3 border-t">
                        <div class="text-right">
                            <span class="text-sm text-gray-500">Cart Total</span>
                            <div class="text-xl font-bold text-gray-700">
                                LKR <span id="cart-total">0.00</span>
                            </div>
                            <span class="text-sm text-gray-500 mt-2 block">Grand Total</span>
                            <div class="text-2xl font-extrabold text-gray-900">
                                LKR <span id="grand-total">0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ══ RIGHT: Input & Payment ═══════════════════════════════ --}}
                <div class="bg-white p-4 rounded-lg shadow flex flex-col gap-4">

                    {{-- Barcode --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Scan Barcode</label>
                        <input type="text" id="barcode-input"
                            placeholder="Scan or type + Enter"
                            autocomplete="off"
                            class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" autofocus>
                        <p id="barcode-error" class="text-red-500 text-xs mt-1 hidden"></p>
                    </div>

                    {{-- Search --}}
                    <div class="relative">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Search Product</label>
                        <input type="text" id="search-input"
                            placeholder="Name, SKU or barcode…"
                            autocomplete="off"
                            class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                        <div id="search-results"
                            class="absolute z-20 bg-white border rounded-lg w-full mt-1 hidden shadow-xl max-h-56 overflow-y-auto">
                        </div>
                    </div>

                    {{-- Discount --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Discount (LKR)</label>
                        <input type="number" id="discount" step="0.01" min="0" value=""
                            class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
                            placeholder="0.00">
                    </div>

                    {{-- Payment Method --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-2">Payment</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" id="pay-cash"
                                onclick="setPayment('cash')"
                                class="py-2 rounded-lg border-2 text-sm font-semibold transition
                                       border-green-500 bg-green-50 text-green-800">
                                💵 Cash
                            </button>
                            <button type="button" id="pay-card"
                                onclick="setPayment('card')"
                                class="py-2 rounded-lg border-2 text-sm font-semibold transition
                                       border-gray-200 text-gray-500 hover:border-blue-400 hover:text-blue-700">
                                💳 Card
                            </button>
                        </div>
                        <input type="hidden" id="payment-method" value="cash">
                    </div>

                    {{-- Cash Fields --}}
                    <div id="cash-fields">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Amount Tendered (LKR)</label>
                        <input type="number" id="tendered" step="0.01" min="0"
                            class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
                            placeholder="0.00">
                        <div class="mt-1 text-sm font-semibold text-green-700">
                            Change: LKR <span id="change-display">0.00</span>
                        </div>
                    </div>

                    {{-- Complete Sale Button --}}
                    <button id="complete-sale"
                        class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg text-base font-bold transition shadow">
                        ✓ Complete Sale
                    </button>

                </div>
            </div>
        </div>
    </div>

    {{-- ══ SALE COMPLETE MODAL ═══════════════════════════════════════════════ --}}
    <div id="sale-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center">
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>

        {{-- Panel --}}
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden">

            {{-- Header --}}
            <div class="bg-green-600 text-white text-center px-6 py-5">
                <div class="text-3xl mb-1">✅</div>
                <p class="text-sm font-medium opacity-80">Sale Complete</p>
                <p class="text-lg font-bold" id="modal-ref">#000001</p>
            </div>

            {{-- Body --}}
            <div class="px-6 py-4">
                <div class="text-center mb-4">
                    <p class="text-xs text-gray-400 uppercase tracking-wide mb-0.5">Total Paid</p>
                    <p class="text-4xl font-extrabold text-gray-900">LKR <span id="modal-total">0.00</span></p>
                </div>

                {{-- Discount display --}}
                <div id="modal-discount-row" class="hidden text-center mb-4">
                    <span class="bg-yellow-100 text-yellow-800 text-xs font-semibold px-2 py-1 rounded">
                        Discount Applied: <span id="modal-discount"></span>
                    </span>
                </div>

                {{-- Cash detail --}}
                <div id="modal-cash-detail" class="hidden bg-gray-50 rounded-xl px-4 py-3 text-sm mb-4 space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Cash Tendered</span>
                        <span class="font-semibold" id="modal-cash">—</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Change</span>
                        <span class="font-bold text-green-700" id="modal-change">—</span>
                    </div>
                </div>

                {{-- Card detail --}}
                <div id="modal-card-detail" class="hidden bg-blue-50 rounded-xl px-4 py-3 text-sm text-center text-blue-700 font-semibold mb-4">
                    💳 Paid by Card
                </div>

                {{-- Print prompt --}}
                <div id="print-prompt">
                    @php $currentRoll = \App\Models\Setting::get('current_roll','receipt'); @endphp

                    @if($currentRoll === 'receipt')
                        <div class="border border-gray-200 rounded-xl px-4 py-3 text-center mb-3">
                            <p class="text-sm font-semibold text-gray-700 mb-3">🖨 Print receipt now?</p>
                            <div class="flex gap-2">
                                <button id="btn-print-yes"
                                    onclick="printReceiptRaw()"
                                    class="flex-1 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold py-2 rounded-lg transition">
                                    🖨 Yes, Print
                                </button>
                                <button onclick="closeModal()"
                                    class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold py-2 rounded-lg transition">
                                    No Thanks
                                </button>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 text-center">Skipped? Find it anytime in
                            <a href="{{ route('sales.index') }}" class="text-blue-500 underline">Sales History</a>
                        </p>
                    @else
                        <div class="border border-amber-200 bg-amber-50 rounded-xl px-4 py-3 text-center mb-3">
                            <p class="text-sm text-amber-700 font-semibold">⚠️ Label Roll loaded</p>
                            <p class="text-xs text-amber-600 mt-1">
                                Switch to Receipt Roll in
                                <a href="{{ route('settings.index') }}" class="underline">Settings</a>
                                to print receipts.
                            </p>
                        </div>
                        <div class="text-center">
                            <button onclick="closeModal()"
                                class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-semibold py-2 rounded-lg">
                                🛒 Start New Sale
                            </button>
                        </div>
                    @endif

                    <div id="print-result" class="hidden mt-3 text-center text-sm"></div>
                    <div id="modal-actions" class="hidden mt-3 text-center">
                        <a id="modal-history-link" href="{{ route('sales.index') }}"
                            class="text-xs text-blue-500 underline">View in Sales History →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // ── Helpers ────────────────────────────────────────────────────────
        const csrf   = document.querySelector('meta[name="csrf-token"]').content;
        const HDRS   = {
            'Content-Type':  'application/json',
            'Accept':        'application/json',   // Forces Laravel JSON errors, not HTML
            'X-CSRF-TOKEN':  csrf,
        };

        let lastSaleId   = null;
        let currentPayment = 'cash';

        // ── Cart fetch & render ────────────────────────────────────────────
        function fetchCart() {
            fetch('{{ route("pos.cart") }}', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(renderCart);
        }

        function renderCart(cart) {
            const tbody = document.getElementById('cart-items');
            tbody.innerHTML = '';

            if (!cart.items || cart.items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-gray-400 py-10 text-sm">No items yet. Scan a barcode or search below.</td></tr>';
                document.getElementById('cart-total').textContent = '0.00';
                updateChange();
                return;
            }

            cart.items.forEach(item => {
                const tr = document.createElement('tr');
                tr.className = 'border-b hover:bg-gray-50';
                tr.innerHTML = `
                    <td class="px-2 py-2">
                        <p class="font-medium text-gray-800">${item.name}</p>
                        ${item.sku ? `<p class="text-xs text-gray-400">${item.sku}</p>` : ''}
                    </td>
                    <td class="px-2 py-2 text-right text-gray-700">${parseFloat(item.price).toFixed(2)}</td>
                    <td class="px-2 py-2 text-center">
                        <input type="number" min="1" value="${item.quantity}"
                            class="border rounded w-16 px-1 py-1 text-center text-sm"
                            onchange="updateQty(${item.product_id}, this.value)">
                    </td>
                    <td class="px-2 py-2 text-right font-semibold text-gray-800">${parseFloat(item.subtotal).toFixed(2)}</td>
                    <td class="px-2 py-2 text-center">
                        <button onclick="removeItem(${item.product_id})"
                            class="text-red-400 hover:text-red-600 font-bold text-lg leading-none">✕</button>
                    </td>`;
                tbody.appendChild(tr);
            });

            document.getElementById('cart-total').textContent = parseFloat(cart.total).toFixed(2);
            updateChange();
        }

        // ── Payment toggle ─────────────────────────────────────────────────
        window.setPayment = function (method) {
            currentPayment = method;
            document.getElementById('payment-method').value = method;
            document.getElementById('cash-fields').style.display = method === 'cash' ? 'block' : 'none';

            const cashBtn = document.getElementById('pay-cash');
            const cardBtn = document.getElementById('pay-card');

            if (method === 'cash') {
                cashBtn.className = 'py-2 rounded-lg border-2 text-sm font-semibold transition border-green-500 bg-green-50 text-green-800';
                cardBtn.className = 'py-2 rounded-lg border-2 text-sm font-semibold transition border-gray-200 text-gray-500 hover:border-blue-400 hover:text-blue-700';
            } else {
                cardBtn.className = 'py-2 rounded-lg border-2 text-sm font-semibold transition border-blue-500 bg-blue-50 text-blue-800';
                cashBtn.className = 'py-2 rounded-lg border-2 text-sm font-semibold transition border-gray-200 text-gray-500 hover:border-green-400 hover:text-green-700';
            }
            updateChange();
        };

        // ── Change calc ────────────────────────────────────────────────────
        document.getElementById('tendered').addEventListener('input', updateChange);
        document.getElementById('discount').addEventListener('input', updateChange);
        function updateChange() {
            const cartTotal = parseFloat(document.getElementById('cart-total').textContent) || 0;
            const discount  = parseFloat(document.getElementById('discount').value) || 0;
            const grandTotal = Math.max(0, cartTotal - discount);
            document.getElementById('grand-total').textContent = grandTotal.toFixed(2);

            const tendered = parseFloat(document.getElementById('tendered').value) || 0;
            const change   = tendered - grandTotal;
            document.getElementById('change-display').textContent = change >= 0 ? change.toFixed(2) : '0.00';
        }

        // ── Barcode scanner ────────────────────────────────────────────────
        const barcodeField = document.getElementById('barcode-input');
        barcodeField.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = this.value.trim();
                this.value = '';
                if (code) addByBarcode(code);
            }
        });

        function addByBarcode(barcode) {
            document.getElementById('barcode-error').classList.add('hidden');

            fetch('{{ route("pos.addByBarcode") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ barcode }),
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    renderCart(data.cart);
                    barcodeField.focus();
                } else {
                    const err = document.getElementById('barcode-error');
                    err.textContent = data.message;
                    err.classList.remove('hidden');
                    setTimeout(() => err.classList.add('hidden'), 3000);
                }
            })
            .catch(() => {
                const err = document.getElementById('barcode-error');
                err.textContent = 'Connection error — try again';
                err.classList.remove('hidden');
                setTimeout(() => err.classList.add('hidden'), 3000);
            });
        }

        // ── Product search ─────────────────────────────────────────────────
        const searchInput   = document.getElementById('search-input');
        const searchResults = document.getElementById('search-results');
        let searchTimer;
        let activeIdx = -1;

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            if (q.length < 1) { searchResults.classList.add('hidden'); return; }
            searchTimer = setTimeout(() => runSearch(q), 200);
        });

        searchInput.addEventListener('keydown', function (e) {
            const rows = searchResults.querySelectorAll('.search-row');
            if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = Math.min(activeIdx + 1, rows.length - 1); highlightRow(rows); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = Math.max(activeIdx - 1, 0); highlightRow(rows); }
            else if (e.key === 'Enter' && rows.length > 0) {
                e.preventDefault();
                const idx = activeIdx >= 0 ? activeIdx : 0;
                const row = rows[idx];
                if (row && !row.dataset.outofstock) {
                    addByBarcode(row.dataset.barcode);
                    searchInput.value = '';
                    searchResults.classList.add('hidden');
                    activeIdx = -1;
                }
            }
            else if (e.key === 'Escape') { searchResults.classList.add('hidden'); activeIdx = -1; }
        });

        function highlightRow(rows) {
            rows.forEach((r, i) => {
                r.classList.toggle('bg-blue-50', i === activeIdx);
            });
        }

        function runSearch(q) {
            fetch('{{ route("pos.searchProducts") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ query: q }),
            })
            .then(r => r.json())
            .then(products => {
                searchResults.innerHTML = '';
                activeIdx = -1;
                if (products.length === 0) {
                    searchResults.innerHTML = '<div class="p-3 text-gray-400 text-sm">No products found</div>';
                } else {
                    products.forEach(p => {
                        const outOfStock = p.stock <= 0;
                        const div = document.createElement('div');
                        div.className = `search-row px-3 py-2 cursor-pointer border-b last:border-0 ${outOfStock ? 'opacity-40 cursor-not-allowed' : 'hover:bg-blue-50'}`;
                        div.dataset.barcode    = p.barcode;
                        div.dataset.outofstock = outOfStock ? '1' : '';
                        div.innerHTML = `
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-800">${p.name}</p>
                                    <p class="text-xs text-gray-400">${p.sku ?? ''}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-semibold">LKR ${parseFloat(p.price).toFixed(2)}</p>
                                    <span class="text-xs ${outOfStock ? 'text-red-500' : 'text-green-600'}">${outOfStock ? 'Out of stock' : 'Stock: ' + p.stock}</span>
                                </div>
                            </div>`;
                        if (!outOfStock) {
                            div.addEventListener('click', () => {
                                addByBarcode(p.barcode);
                                searchInput.value = '';
                                searchResults.classList.add('hidden');
                            });
                        }
                        searchResults.appendChild(div);
                    });
                }
                searchResults.classList.remove('hidden');
            });
        }

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('hidden');
            }
        });

        // ── Quantity update ────────────────────────────────────────────────
        window.updateQty = function (productId, quantity) {
            fetch('{{ route("pos.updateCart") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ product_id: productId, quantity: parseInt(quantity) }),
            })
            .then(r => r.json())
            .then(data => { if (data.success) renderCart(data.cart); });
        };

        // ── Remove item ────────────────────────────────────────────────────
        window.removeItem = function (productId) {
            fetch('{{ route("pos.removeFromCart") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ product_id: productId }),
            })
            .then(r => r.json())
            .then(data => { if (data.success) renderCart(data.cart); });
        };

        // ── Clear cart ─────────────────────────────────────────────────────
        document.getElementById('clear-cart').addEventListener('click', function () {
            if (!confirm('Clear the cart?')) return;
            fetch('{{ route("pos.removeFromCart") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ clear_all: true }),
            })
            .then(() => renderCart({ items: [], total: 0 }));
        });

        // ── Complete Sale ──────────────────────────────────────────────────
        document.getElementById('complete-sale').addEventListener('click', function () {
            const cartTotal = parseFloat(document.getElementById('cart-total').textContent) || 0;
            const discount  = parseFloat(document.getElementById('discount').value) || 0;
            const grandTotal = Math.max(0, cartTotal - discount);

            if (cartTotal <= 0) { alert('Cart is empty!'); return; }
            if (discount > cartTotal) { alert('Discount cannot exceed cart total!'); return; }

            const paymentMethod = currentPayment;
            const tendered = paymentMethod === 'cash'
                ? (parseFloat(document.getElementById('tendered').value) || 0)
                : 0;

            if (paymentMethod === 'cash' && tendered < grandTotal) {
                alert('Amount tendered is less than the grand total!');
                return;
            }

            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '⏳ Processing…';

            fetch('{{ route("pos.complete") }}', {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({ payment_method: paymentMethod, amount_tendered: tendered, discount: discount }),
            })
            .then(r => {
                // Always parse as JSON — PosController guarantees JSON even on error
                return r.json();
            })
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '✓ Complete Sale';

                if (!data.success) {
                    alert('❌ ' + (data.message || 'Sale failed'));
                    return;
                }

                // ── Sale saved — show modal ──────────────────────────────
                lastSaleId = data.sale_id;
                document.getElementById('modal-ref').textContent   = data.sale_ref;
                document.getElementById('modal-total').textContent = data.total;

                if (parseFloat(data.discount) > 0) {
                    document.getElementById('modal-discount').textContent = 'LKR ' + data.discount;
                    document.getElementById('modal-discount-row').classList.remove('hidden');
                } else {
                    document.getElementById('modal-discount-row').classList.add('hidden');
                }

                if (paymentMethod === 'cash') {
                    document.getElementById('modal-cash').textContent   = 'LKR ' + data.tendered;
                    document.getElementById('modal-change').textContent = 'LKR ' + data.change;
                    document.getElementById('modal-cash-detail').classList.remove('hidden');
                    document.getElementById('modal-card-detail').classList.add('hidden');
                } else {
                    document.getElementById('modal-cash-detail').classList.add('hidden');
                    document.getElementById('modal-card-detail').classList.remove('hidden');
                }

                // Reset print-result area
                document.getElementById('print-result').classList.add('hidden');
                document.getElementById('print-result').innerHTML = '';
                document.getElementById('modal-actions').classList.add('hidden');

                // Reset print button if it was changed by a previous sale
                const existingPrintBtn = document.getElementById('btn-print-yes');
                if (existingPrintBtn) {
                    existingPrintBtn.disabled = false;
                    existingPrintBtn.innerHTML = '🖨 Yes, Print';
                }

                // Reset new-sale button if it was injected before
                const existingNewSale = document.getElementById('btn-new-sale');
                if (existingNewSale) existingNewSale.remove();

                document.getElementById('sale-modal').classList.remove('hidden');

                // Clear cart display for next sale
                renderCart({ items: [], total: 0 });
                document.getElementById('tendered').value = '';
                document.getElementById('discount').value = '';
                document.getElementById('change-display').textContent = '0.00';
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '✓ Complete Sale';
                // This should rarely fire now — PosController always returns JSON
                alert('❌ Unexpected error: ' + (err.message || 'Please try again'));
            });
        });

        // ── Print receipt (called from modal) ─────────────────────────────
        window.printReceiptRaw = function () {
            if (!lastSaleId) return;

            const btn = document.getElementById('btn-print-yes');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '⏳ Printing…';
            }

            fetch(`/sales/${lastSaleId}/print-receipt-raw`, {
                method: 'POST',
                headers: HDRS,
                body: JSON.stringify({}),
            })
            .then(r => r.json())
            .then(data => {
                const resultDiv = document.getElementById('print-result');
                const actionsDiv = document.getElementById('modal-actions');

                if (data.success) {
                    resultDiv.innerHTML = '<span class="text-green-600 font-semibold">✅ Receipt printed!</span>';
                    resultDiv.classList.remove('hidden');

                    if (btn) {
                        btn.innerHTML = '🖨 Print Again';
                        btn.disabled = false;
                    }

                    actionsDiv.classList.remove('hidden');

                    // Add "Start New Sale" button
                    if (!document.getElementById('btn-new-sale')) {
                        const newSaleBtn = document.createElement('button');
                        newSaleBtn.id = 'btn-new-sale';
                        newSaleBtn.onclick = closeModal;
                        newSaleBtn.className = 'mt-3 w-full bg-green-600 hover:bg-green-700 text-white text-sm font-semibold py-2 rounded-lg transition';
                        newSaleBtn.innerHTML = '🛒 Start New Sale';
                        actionsDiv.parentNode.appendChild(newSaleBtn);
                    }
                } else {
                    resultDiv.innerHTML = '<span class="text-red-500">❌ ' + (data.message || 'Print failed') + '</span>';
                    resultDiv.classList.remove('hidden');
                    if (btn) {
                        btn.innerHTML = '🖨 Retry Print';
                        btn.disabled = false;
                    }
                }
            })
            .catch(() => {
                const resultDiv = document.getElementById('print-result');
                resultDiv.innerHTML = '<span class="text-red-500">❌ Connection error — retry</span>';
                resultDiv.classList.remove('hidden');
                if (btn) { btn.innerHTML = '🖨 Retry'; btn.disabled = false; }
            });
        };

        // ── Close modal → new sale ─────────────────────────────────────────
        window.closeModal = function () {
            document.getElementById('sale-modal').classList.add('hidden');
            lastSaleId = null;
            barcodeField.focus();
        };

        // Initial load
        fetchCart();
    });
    </script>
</x-app-layout>
