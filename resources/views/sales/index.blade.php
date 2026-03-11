<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Sales History</h2>
            <span class="text-xs px-3 py-1 rounded-full font-semibold
                {{ $currentRoll === 'receipt' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                {{ $currentRoll === 'receipt' ? '🧾 Receipt Roll' : '🏷 Label Roll' }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Roll warning --}}
            @if($currentRoll !== 'receipt')
            <div class="bg-amber-50 border border-amber-300 rounded-lg px-4 py-3 text-sm text-amber-800 flex items-center justify-between">
                <span>⚠️ <strong>Label Roll loaded.</strong> Receipt reprinting is disabled.</span>
                <a href="{{ route('settings.index') }}" class="underline font-semibold ml-4">Settings →</a>
            </div>
            @endif

            {{-- Search + Summary bar --}}
            <div class="bg-white shadow-sm rounded-lg px-5 py-4">
                <form method="GET" action="{{ route('sales.index') }}" class="flex items-center gap-3 flex-wrap">
                    <div class="relative flex-1 max-w-xs">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">#</span>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Search by Receipt ID…"
                            class="w-full border rounded-lg pl-6 pr-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 focus:outline-none">
                    </div>
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors">
                        Search
                    </button>
                    @if($search)
                    <a href="{{ route('sales.index') }}"
                        class="text-sm text-gray-500 hover:text-gray-700 underline">Clear</a>
                    @endif

                    {{-- PDF Report button --}}
                    <a href="{{ route('sales.pdf-report', ['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}"
                       target="_blank"
                       class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1.5">
                        📄 Export PDF Report
                    </a>

                    <div class="ml-auto text-sm text-gray-500">
                        {{ $sales->total() }} sale{{ $sales->total() !== 1 ? 's' : '' }} found
                    </div>
                </form>
            </div>

            @if($grouped->isEmpty())
            <div class="bg-white shadow-sm rounded-lg p-10 text-center text-gray-400">
                @if($search)
                    No sale found for ID <strong>#{{ ltrim($search, '#0') ?: $search }}</strong>.
                    <a href="{{ route('sales.index') }}" class="text-blue-500 underline ml-1">Show all</a>
                @else
                    No sales recorded yet.
                @endif
            </div>
            @endif

            {{-- Date-grouped sections --}}
            @foreach($grouped as $group)
            <div class="bg-white shadow-sm rounded-lg overflow-hidden">

                {{-- Date header --}}
                <div class="flex items-center justify-between px-5 py-3 bg-gray-50 border-b">
                    <h3 class="font-bold text-gray-700 text-sm">📅 {{ $group['label'] }}</h3>
                    <span class="text-xs text-gray-400">
                        {{ $group['sales']->count() }} sale{{ $group['sales']->count() !== 1 ? 's' : '' }}
                        &nbsp;·&nbsp;
                        LKR {{ number_format($group['sales']->sum('total'), 2) }} total
                    </span>
                </div>

                {{-- Sales table --}}
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-white">
                            <th class="text-left px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide w-28">Receipt #</th>
                            <th class="text-left px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Time</th>
                            <th class="text-left px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Cashier</th>
                            <th class="text-left px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Items</th>
                            <th class="text-right px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Total</th>
                            <th class="text-center px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Payment</th>
                            <th class="text-center px-5 py-2.5 font-semibold text-gray-500 text-xs uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group['sales'] as $sale)
                        <tr class="border-b last:border-0 hover:bg-gray-50 transition-colors">

                            {{-- Receipt ID --}}
                            <td class="px-5 py-3">
                                <span class="font-mono font-bold text-gray-800 text-sm">
                                    #{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            {{-- Time --}}
                            <td class="px-5 py-3 text-gray-500 text-sm">
                                {{ $sale->created_at->format('H:i') }}
                            </td>

                            {{-- Cashier --}}
                            <td class="px-5 py-3 text-gray-700 text-sm">{{ $sale->user->name }}</td>

                            {{-- Items count --}}
                            <td class="px-5 py-3 text-gray-500 text-sm">
                                {{ $sale->items_count ?? $sale->items->count() }} item{{ ($sale->items_count ?? $sale->items->count()) !== 1 ? 's' : '' }}
                            </td>

                            {{-- Total --}}
                            <td class="px-5 py-3 text-right font-bold text-gray-800">
                                LKR {{ number_format($sale->total, 2) }}
                            </td>

                            {{-- Payment badge --}}
                            <td class="px-5 py-3 text-center">
                                @if($sale->payment_method === 'cash')
                                    <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-1 rounded-full">💵 Cash</span>
                                @else
                                    <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2.5 py-1 rounded-full">💳 Card</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-center gap-2">

                                    {{-- Print Receipt (AJAX) --}}
                                    @if($currentRoll === 'receipt')
                                    <button
                                        onclick="printSaleReceipt({{ $sale->id }}, this)"
                                        class="inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors"
                                        data-sale-id="{{ $sale->id }}">
                                        <span class="btn-icon">🖨</span>
                                        <span class="btn-label">Print</span>
                                    </button>
                                    @else
                                    <span class="text-xs text-gray-300 cursor-not-allowed" title="Switch to Receipt Roll">🖨 Print</span>
                                    @endif

                                    {{-- View --}}
                                    <a href="{{ route('sales.show', $sale) }}"
                                        class="inline-flex items-center gap-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                        View
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endforeach

            {{-- Pagination --}}
            @if($sales->hasPages())
            <div class="bg-white shadow-sm rounded-lg px-5 py-3">
                {{ $sales->links() }}
            </div>
            @endif

        </div>
    </div>

    {{-- Toast notification --}}
    <div id="print-toast"
        class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-3 rounded-xl shadow-xl text-sm font-semibold min-w-56 transition-all">
    </div>

    <script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    function printSaleReceipt(saleId, btn) {
        const icon  = btn.querySelector('.btn-icon');
        const label = btn.querySelector('.btn-label');

        // Sending state
        btn.disabled    = true;
        icon.textContent  = '⏳';
        label.textContent = 'Sending…';
        btn.className   = 'inline-flex items-center gap-1 bg-blue-400 text-white text-xs font-semibold px-3 py-1.5 rounded-lg cursor-not-allowed';

        fetch(`/sales/${saleId}/print-receipt-raw`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({})
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                icon.textContent  = '✅';
                label.textContent = 'Sent!';
                btn.className   = 'inline-flex items-center gap-1 bg-green-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg';
                showToast('✅ ' + data.message, 'green');
                // Reset after 3s
                setTimeout(() => {
                    btn.disabled = false;
                    icon.textContent  = '🖨';
                    label.textContent = 'Print';
                    btn.className   = 'inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors';
                }, 3000);
            } else {
                icon.textContent  = '❌';
                label.textContent = 'Failed';
                btn.className   = 'inline-flex items-center gap-1 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors';
                btn.disabled = false;
                showToast('❌ ' + data.message, 'red');
                setTimeout(() => {
                    icon.textContent  = '🖨';
                    label.textContent = 'Retry';
                    btn.className   = 'inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors';
                }, 3000);
            }
        })
        .catch(() => {
            btn.disabled = false;
            icon.textContent  = '❌';
            label.textContent = 'Error';
            btn.className   = 'inline-flex items-center gap-1 bg-red-600 text-white text-xs font-semibold px-3 py-1.5 rounded-lg';
            showToast('❌ Network error — try again', 'red');
            setTimeout(() => {
                icon.textContent  = '🖨';
                label.textContent = 'Retry';
                btn.className   = 'inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors';
            }, 3000);
        });
    }

    function showToast(msg, color) {
        const toast = document.getElementById('print-toast');
        toast.textContent = msg;
        toast.className = `fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-3 rounded-xl shadow-xl text-sm font-semibold min-w-56 transition-all
            ${color === 'green' ? 'bg-green-600 text-white' : 'bg-red-600 text-white'}`;
        toast.classList.remove('hidden');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => toast.classList.add('hidden'), 4000);
    }
    </script>
</x-app-layout>
