<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('sales.index') }}"
                    class="text-gray-400 hover:text-gray-600 transition-colors">
                    ← Sales
                </a>
                <span class="text-gray-300">/</span>
                <h2 class="font-semibold text-xl text-gray-800">
                    Receipt #{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}
                </h2>
            </div>
            @php $roll = \App\Models\Setting::get('current_roll', 'receipt'); @endphp
            <span class="text-xs px-3 py-1 rounded-full font-semibold
                {{ $roll === 'receipt' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                {{ $roll === 'receipt' ? '🧾 Receipt Roll' : '🏷 Label Roll' }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if(session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-3 rounded-lg text-sm">✅ {{ session('success') }}</div>
            @endif
            @if(session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-3 rounded-lg text-sm">❌ {{ session('error') }}</div>
            @endif

            {{-- Receipt card --}}
            <div class="bg-white shadow-sm rounded-2xl overflow-hidden">

                {{-- Header --}}
                <div class="bg-gray-800 px-6 py-5 text-white">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-gray-400 text-xs uppercase tracking-widest mb-1">Receipt</p>
                            <p class="font-mono font-bold text-2xl">#{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-400 text-xs">{{ $sale->created_at->format('d M Y') }}</p>
                            <p class="font-bold text-lg">{{ $sale->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-700 flex items-center justify-between text-sm">
                        <span class="text-gray-400">Cashier: <span class="text-white">{{ $sale->user->name }}</span></span>
                        @if($sale->payment_method === 'cash')
                            <span class="bg-green-500 bg-opacity-20 text-green-300 text-xs font-semibold px-2.5 py-1 rounded-full border border-green-500 border-opacity-30">💵 Cash</span>
                        @else
                            <span class="bg-blue-500 bg-opacity-20 text-blue-300 text-xs font-semibold px-2.5 py-1 rounded-full border border-blue-500 border-opacity-30">💳 Card</span>
                        @endif
                    </div>
                </div>

                {{-- Items --}}
                <div class="px-6 pt-5">
                    <table class="w-full text-sm mb-4">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left pb-2 font-semibold text-gray-500 text-xs uppercase tracking-wide">Product</th>
                                <th class="text-center pb-2 font-semibold text-gray-500 text-xs uppercase tracking-wide w-12">Qty</th>
                                <th class="text-right pb-2 font-semibold text-gray-500 text-xs uppercase tracking-wide">Unit</th>
                                <th class="text-right pb-2 font-semibold text-gray-500 text-xs uppercase tracking-wide">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sale->items as $item)
                            <tr class="border-b last:border-0">
                                <td class="py-2.5 font-medium text-gray-800">{{ $item->product->name }}</td>
                                <td class="py-2.5 text-center text-gray-600">{{ $item->quantity }}</td>
                                <td class="py-2.5 text-right text-gray-600">{{ number_format($item->price, 2) }}</td>
                                <td class="py-2.5 text-right font-semibold text-gray-800">{{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totals --}}
                <div class="mx-6 mb-5 bg-gray-50 rounded-xl px-4 py-3 space-y-1.5 text-sm">
                    @if($sale->discount > 0)
                    <div class="flex justify-between text-gray-500 pb-1.5 border-b border-gray-200">
                        <span>Cart Total</span>
                        <span>LKR {{ number_format($sale->total + $sale->discount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-yellow-600 pb-1.5 border-b border-gray-200">
                        <span>Discount</span>
                        <span>-LKR {{ number_format($sale->discount, 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between font-extrabold text-base text-gray-900 pb-1.5 border-b border-gray-200">
                        <span>Total Paid</span>
                        <span>LKR {{ number_format($sale->total, 2) }}</span>
                    </div>
                    @if($sale->payment_method === 'cash')
                    <div class="flex justify-between text-gray-600">
                        <span>Cash Tendered</span>
                        <span>LKR {{ number_format($sale->amount_tendered, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-green-700 font-semibold">
                        <span>Change</span>
                        <span>LKR {{ number_format($sale->change, 2) }}</span>
                    </div>
                    @else
                    <div class="flex justify-between text-blue-700">
                        <span>Payment</span>
                        <span class="font-semibold">Card</span>
                    </div>
                    @endif
                </div>

                {{-- Action buttons --}}
                <div class="px-6 pb-6 flex gap-3">
                    @if($roll === 'receipt')
                    <button id="reprint-btn" onclick="reprintReceipt({{ $sale->id }})"
                        class="flex-1 flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-bold text-sm transition-colors">
                        <span id="reprint-icon">🖨</span>
                        <span id="reprint-text">Print Receipt</span>
                    </button>
                    @else
                    <div class="flex-1 flex items-center justify-center gap-2 bg-gray-100 text-gray-400 py-3 rounded-xl text-sm cursor-not-allowed">
                        🖨 Print Receipt
                        <span class="text-xs block">(Need Receipt Roll)</span>
                    </div>
                    @endif

                    <a href="{{ route('sales.index') }}"
                        class="flex-1 flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-xl font-semibold text-sm transition-colors">
                        ← Back to Sales
                    </a>
                </div>
            </div>

        </div>
    </div>

    <script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    function reprintReceipt(saleId) {
        const btn   = document.getElementById('reprint-btn');
        const icon  = document.getElementById('reprint-icon');
        const text  = document.getElementById('reprint-text');

        btn.disabled    = true;
        icon.textContent  = '⏳';
        text.textContent  = 'Sending…';
        btn.className   = 'flex-1 flex items-center justify-center gap-2 bg-blue-400 text-white py-3 rounded-xl font-bold text-sm cursor-not-allowed';

        fetch(`/sales/${saleId}/print-receipt-raw`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({})
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                icon.textContent = '✅';
                text.textContent = 'Sent to Printer!';
                btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-green-600 text-white py-3 rounded-xl font-bold text-sm';
                setTimeout(() => {
                    btn.disabled = false;
                    icon.textContent = '🖨';
                    text.textContent = 'Print Again';
                    btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-bold text-sm transition-colors';
                }, 3000);
            } else {
                icon.textContent = '❌';
                text.textContent = data.message;
                btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-red-600 text-white py-3 rounded-xl font-bold text-sm';
                btn.disabled = false;
                setTimeout(() => {
                    icon.textContent = '🖨';
                    text.textContent = 'Retry Print';
                    btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-bold text-sm transition-colors';
                }, 3000);
            }
        })
        .catch(() => {
            btn.disabled = false;
            icon.textContent = '❌';
            text.textContent = 'Network error';
            btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-red-600 text-white py-3 rounded-xl font-bold text-sm';
            setTimeout(() => {
                icon.textContent = '🖨';
                text.textContent = 'Retry Print';
                btn.className  = 'flex-1 flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-bold text-sm transition-colors';
            }, 3000);
        });
    }
    </script>
</x-app-layout>
