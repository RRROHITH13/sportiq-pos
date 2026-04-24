<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Settings</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-100 text-green-800 p-3 rounded">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="bg-red-100 text-red-800 p-3 rounded">{{ session('error') }}</div>
            @endif

            @php $roll = $settings['current_roll']; @endphp

            {{-- ══ HARDWARE STATUS ════════════════════════════════════════ --}}
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold text-lg mb-4">🔌 Hardware Status</h3>

                <div class="flex items-center justify-between p-4 border rounded-lg mb-3">
                    <div>
                        <p class="font-semibold">🖨 Xprinter XP-365B</p>
                        <p class="text-xs text-gray-400 mt-0.5">Driver: <strong class="text-gray-600">Xprinter XP-365B</strong></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span id="printer-dot"  class="w-3 h-3 rounded-full bg-gray-300 inline-block"></span>
                        <span id="printer-text" class="text-sm text-gray-500">Checking…</span>
                        <button onclick="checkPrinter()" class="text-xs bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded border">Recheck</button>
                        <button onclick="testPrint()"   class="text-xs bg-blue-100 hover:bg-blue-200 text-blue-700 px-3 py-1 rounded border">Test Print</button>
                    </div>
                </div>

                <div class="flex items-center justify-between p-4 border rounded-lg bg-gray-50">
                    <div>
                        <p class="font-semibold">📷 Barcode Scanner (USB HID)</p>
                        <p class="text-sm text-gray-500">Connected in keyboard mode — works automatically ✓</p>
                        <p class="text-xs text-gray-400 mt-0.5">Reads Code 128 barcodes</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-green-400 inline-block"></span>
                        <span class="text-sm text-green-600">Ready</span>
                    </div>
                </div>
            </div>

            {{-- ══ ROLL SWITCHER ══════════════════════════════════════════ --}}
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold text-lg mb-1">📜 Current Roll Loaded</h3>
                <p class="text-sm text-gray-500 mb-4">Select the roll you just physically loaded into the printer.</p>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <button id="btn-label" onclick="setRoll('label')"
                        class="border-2 rounded-xl p-5 text-left transition-all
                            {{ $roll === 'label' ? 'border-purple-500 bg-purple-50 ring-2 ring-purple-300' : 'border-gray-200 hover:border-purple-300 text-gray-700' }}">
                        <div class="text-3xl mb-2">🏷</div>
                        <p class="font-bold {{ $roll === 'label' ? 'text-purple-800' : '' }}">Label Roll</p>
                        <p class="text-xs mt-1 opacity-70">50 mm × 25 mm · matte eco · 1 000 pcs</p>
                        <div class="{{ $roll === 'label' ? '' : 'hidden' }} mt-2 inline-block bg-purple-500 text-white text-xs px-2 py-0.5 rounded-full" id="label-badge">● Active</div>
                    </button>

                    <button id="btn-receipt" onclick="setRoll('receipt')"
                        class="border-2 rounded-xl p-5 text-left transition-all
                            {{ $roll === 'receipt' ? 'border-green-500 bg-green-50 ring-2 ring-green-300' : 'border-gray-200 hover:border-green-300 text-gray-700' }}">
                        <div class="text-3xl mb-2">🧾</div>
                        <p class="font-bold {{ $roll === 'receipt' ? 'text-green-800' : '' }}">Receipt Roll</p>
                        <p class="text-xs mt-1 opacity-70">80 mm thermal · standard POS</p>
                        <div class="{{ $roll === 'receipt' ? '' : 'hidden' }} mt-2 inline-block bg-green-500 text-white text-xs px-2 py-0.5 rounded-full" id="receipt-badge">● Active</div>
                    </button>
                </div>

                <p id="roll-feedback" class="text-sm hidden"></p>

                <div id="mode-info" class="mt-4 rounded-lg border overflow-hidden text-sm">
                    <div class="grid grid-cols-3 bg-gray-50 font-semibold text-gray-600 px-4 py-2 border-b text-xs uppercase tracking-wide">
                        <span>Print Type</span><span>Method</span><span>Status</span>
                    </div>
                    <div class="grid grid-cols-3 px-4 py-3 items-center border-b {{ $roll === 'label' ? 'bg-purple-50' : 'opacity-50' }}">
                        <span class="font-medium">🏷 Label (50×25)</span>
                        <span class="text-gray-500 text-xs">Browser Ctrl+P</span>
                        @if($roll === 'label')
                            <span class="text-purple-700 font-semibold flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-purple-500 inline-block"></span> Available</span>
                        @else
                            <span class="text-gray-400 text-xs">Switch to Label Roll</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-3 px-4 py-3 items-center {{ $roll === 'receipt' ? 'bg-green-50' : 'opacity-50' }}">
                        <span class="font-medium">🧾 Receipt (80mm)</span>
                        <span class="text-gray-500 text-xs">ESC/POS RAW</span>
                        @if($roll === 'receipt')
                            <span class="text-green-700 font-semibold flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span> Available</span>
                        @else
                            <span class="text-gray-400 text-xs">Switch to Receipt Roll</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ══ RECEIPT LOGO — standalone, zero connection to settings form ══ --}}
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-bold text-lg mb-4">🖼 Receipt Logo</h3>

                <div id="logo-msg" class="hidden mb-3 p-2 rounded text-sm"></div>

                {{-- Current logo block (shown when a logo exists) --}}
                <div id="logo-current-block" class="{{ $settings['logo_preview'] ? '' : 'hidden' }} mb-4 p-4 border rounded-lg bg-gray-50">
                    <div class="flex items-start gap-4">
                        @if($settings['logo_preview'])
                            <img src="{{ asset('storage/' . $settings['logo_preview']) }}?v={{ time() }}"
                                 id="logo-current-img"
                                 alt="Receipt Logo"
                                 class="border rounded bg-white p-1 max-h-16 w-auto object-contain"
                                 style="image-rendering:pixelated;">
                        @else
                            <img id="logo-current-img" src="" alt="" class="border rounded bg-white p-1 max-h-16 w-auto object-contain hidden" style="image-rendering:pixelated;">
                        @endif
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-gray-700">Current Logo</p>
                            <p id="logo-size-info" class="text-xs text-gray-400 mt-0.5">
                                @if($settings['logo_width'])
                                    {{ $settings['logo_width'] }} &times; {{ $settings['logo_height'] }} px &middot; monochrome &middot; ESC/POS ready
                                @endif
                            </p>
                            <label class="flex items-center gap-2 text-sm cursor-pointer mt-2">
                                <input type="checkbox" id="logo-enabled-toggle"
                                    {{ $settings['logo_enabled'] === '1' ? 'checked' : '' }}
                                    onchange="toggleLogo(this.checked)">
                                Print logo on receipts
                            </label>
                        </div>
                        <button onclick="removeLogo(this)"
                            class="text-xs text-red-500 hover:text-red-700 border border-red-200 hover:border-red-400 px-2 py-1 rounded">
                            ✕ Remove
                        </button>
                    </div>
                </div>

                {{-- Upload drop zone — clicking triggers file input, JS does the fetch --}}
                <div id="logo-drop-zone"
                     class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-blue-400 transition-colors cursor-pointer"
                     onclick="document.getElementById('logo-file-input').click()">
                    <input type="file" id="logo-file-input" accept=".png,.jpg,.jpeg"
                           class="hidden" onchange="previewLogoFile(this)">
                    <div id="logo-drop-hint">
                        <p class="text-2xl mb-1">📂</p>
                        <p class="text-sm font-medium text-gray-600" id="logo-drop-text">
                            {{ $settings['logo_preview'] ? 'Upload new logo' : 'Click to upload logo' }}
                        </p>
                        <p class="text-xs text-gray-400 mt-1">PNG · JPG/JPEG · max 500 KB</p>
                        <p class="text-xs text-gray-400">Auto-resized ≤ 384 px wide · converted to monochrome</p>
                    </div>
                    <img id="logo-preview-img" src="" alt="" class="hidden mx-auto max-h-20 mt-2 border rounded bg-white p-1">
                    <p id="logo-file-name" class="hidden text-xs text-gray-500 mt-1"></p>
                </div>
                <button id="logo-upload-btn" onclick="uploadLogo()"
                        class="hidden mt-2 w-full bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700 text-sm font-semibold">
                    ⬆ Upload &amp; Process Logo
                </button>
            </div>

            {{-- ══ SETTINGS FORM + LIVE PREVIEW (2-col) ══════════════════ --}}
            {{-- Single form — covers printer name, store info, receipt layout --}}
            <form method="POST" action="{{ route('settings.update') }}" id="settings-form">
                @csrf
                <input type="hidden" name="current_roll" id="current-roll-input" value="{{ $settings['current_roll'] }}">

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

                    {{-- LEFT column --}}
                    <div class="space-y-6">

                        {{-- Configuration --}}
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="font-bold text-lg mb-4">⚙️ Configuration</h3>
                            <div class="mb-4">
                                <label class="block font-semibold mb-1 text-sm">Printer Name</label>
                                <input type="text" name="printer_name" id="printer-name-input"
                                    value="{{ $settings['printer_name'] }}"
                                    class="w-full border rounded p-2 text-sm"
                                    placeholder="Xprinter XP-365B">
                                <p class="text-xs text-gray-400 mt-1">As shown in Windows → Devices and Printers (case-sensitive)</p>
                            </div>
                        </div>

                        {{-- Store Info --}}
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h4 class="font-bold text-sm text-gray-700 mb-3 uppercase tracking-wide">🏪 Store Info</h4>

                            <div class="mb-3">
                                <label class="block text-sm font-semibold mb-1">Store Name <span class="text-red-400">*</span></label>
                                <input type="text" name="store_name" id="f-store-name"
                                    value="{{ $settings['store_name'] }}"
                                    class="w-full border rounded p-2 text-sm" oninput="updatePreview()">
                            </div>

                            <div class="mb-3">
                                <label class="block text-sm font-semibold mb-1">Tagline <span class="text-gray-400 font-normal">(optional)</span></label>
                                <input type="text" name="store_tagline" id="f-tagline"
                                    value="{{ $settings['store_tagline'] }}"
                                    class="w-full border rounded p-2 text-sm"
                                    placeholder="Your Sport, Our Passion" oninput="updatePreview()">
                            </div>

                            <div class="mb-3">
                                <label class="block text-sm font-semibold mb-1">Address</label>
                                <input type="text" name="store_address" id="f-address"
                                    value="{{ $settings['store_address'] }}"
                                    class="w-full border rounded p-2 text-sm" oninput="updatePreview()">
                            </div>

                            <div class="mb-3">
                                <label class="block text-sm font-semibold mb-1">Phone / Tel</label>
                                <input type="text" name="store_phone" id="f-phone"
                                    value="{{ $settings['store_phone'] }}"
                                    class="w-full border rounded p-2 text-sm"
                                    placeholder="077-000-0000" oninput="updatePreview()">
                            </div>

                            <div class="grid grid-cols-2 gap-3 mb-3">
                                <div>
                                    <label class="block text-sm font-semibold mb-1">Website</label>
                                    <input type="text" name="store_website" id="f-website"
                                        value="{{ $settings['store_website'] }}"
                                        class="w-full border rounded p-2 text-sm"
                                        placeholder="www.sportiq.lk" oninput="updatePreview()">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-1">Instagram handle</label>
                                    <input type="text" name="store_instagram" id="f-instagram"
                                        value="{{ $settings['store_instagram'] }}"
                                        class="w-full border rounded p-2 text-sm"
                                        placeholder="@sportiq.lk" oninput="updatePreview()">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 mb-3">
                                <div>
                                    <label class="block text-sm font-semibold mb-1">Facebook page</label>
                                    <input type="text" name="store_facebook" id="f-facebook"
                                        value="{{ $settings['store_facebook'] }}"
                                        class="w-full border rounded p-2 text-sm"
                                        placeholder="SportIQ.lk" oninput="updatePreview()">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-1">WhatsApp</label>
                                    <input type="text" name="store_whatsapp" id="f-whatsapp"
                                        value="{{ $settings['store_whatsapp'] }}"
                                        class="w-full border rounded p-2 text-sm"
                                        placeholder="+94 77 000 0000" oninput="updatePreview()">
                                </div>
                            </div>
                        </div>

                        {{-- Receipt Layout --}}
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h4 class="font-bold text-sm text-gray-700 mb-3 uppercase tracking-wide">🧾 Receipt Layout</h4>

                            <div class="mb-3">
                                <label class="block text-sm font-semibold mb-1">Footer Message</label>
                                <input type="text" name="receipt_footer" id="f-footer"
                                    value="{{ $settings['receipt_footer'] }}"
                                    class="w-full border rounded p-2 text-sm"
                                    placeholder="Thank you for shopping at SportIQ!" oninput="updatePreview()">
                            </div>

                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="receipt_show_number" value="1" id="f-show-number"
                                        class="rounded" {{ $settings['receipt_show_number'] === '1' ? 'checked' : '' }}
                                        onchange="updatePreview()">
                                    Show Receipt #
                                </label>
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="receipt_show_date" value="1" id="f-show-date"
                                        class="rounded" {{ $settings['receipt_show_date'] === '1' ? 'checked' : '' }}
                                        onchange="updatePreview()">
                                    Show Date
                                </label>
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="receipt_show_cashier" value="1" id="f-show-cashier"
                                        class="rounded" {{ $settings['receipt_show_cashier'] === '1' ? 'checked' : '' }}
                                        onchange="updatePreview()">
                                    Show Cashier Name
                                </label>
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="receipt_show_barcode" value="1" id="f-show-barcode"
                                        class="rounded" {{ $settings['receipt_show_barcode'] === '1' ? 'checked' : '' }}
                                        onchange="updatePreview()">
                                    Show Barcode
                                </label>
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" name="receipt_show_ig_qr" value="1" id="f-show-ig-qr"
                                        class="rounded" {{ $settings['receipt_show_ig_qr'] === '1' ? 'checked' : '' }}
                                        onchange="updatePreview()">
                                    Instagram QR Code
                                </label>
                            </div>

                            <button type="submit"
                                class="w-full bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 font-semibold">
                                💾 Save Settings
                            </button>
                        </div>

                    </div>{{-- /left --}}

                    {{-- RIGHT — Live receipt preview --}}
                    <div class="sticky top-6">
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="font-bold text-lg mb-4">🖨 Receipt Preview</h3>
                            <p class="text-xs text-gray-400 mb-3">Updates as you type — shows how your receipt will look.</p>

                            <div class="mx-auto" style="max-width:300px;">
                                <div id="receipt-preview"
                                     style="font-family:'Courier New',Courier,monospace;font-size:11px;line-height:1.5;
                                            background:#fff;border:1px solid #e5e7eb;border-radius:4px;
                                            padding:16px 12px;white-space:pre;overflow-x:auto;
                                            box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                                </div>
                            </div>
                        </div>
                    </div>{{-- /right --}}

                </div>{{-- /grid --}}
            </form>{{-- /settings-form — NO logo inputs inside here --}}

        </div>
    </div>

    <script>
    const csrf      = document.querySelector('meta[name="csrf-token"]').content;
    let currentRoll = '{{ $settings["current_roll"] }}';

    // ── Printer status dot ────────────────────────────────────────────────────
    function setDot(ok, message) {
        const dot  = document.getElementById('printer-dot');
        const text = document.getElementById('printer-text');
        dot.className  = 'w-3 h-3 rounded-full inline-block ' +
            (ok === null ? 'bg-gray-300' : ok ? 'bg-green-500' : 'bg-red-500');
        text.textContent = message;
        text.className   = 'text-sm ' +
            (ok === null ? 'text-gray-400' : ok ? 'text-green-700 font-semibold' : 'text-red-600');
    }

    function checkPrinter() {
        setDot(null, 'Checking…');
        fetch('{{ route("settings.printer-status") }}')
            .then(r => r.json())
            .then(d => setDot(d.ok, d.message))
            .catch(() => setDot(false, 'Request failed'));
    }

    function testPrint() {
        if (currentRoll === 'label') {
            window.open('{{ route("settings.test-label") }}', '_blank', 'width=400,height=300,toolbar=0,scrollbars=0');
            return;
        }
        setDot(null, 'Sending test…');
        fetch('{{ route("settings.test-printer") }}')
            .then(r => r.json())
            .then(d => { setDot(d.success, d.message); alert(d.message); });
    }

    window.addEventListener('load', checkPrinter);

    // ── Roll switcher ─────────────────────────────────────────────────────────
    function setRoll(roll) {
        const fb = document.getElementById('roll-feedback');
        fb.textContent = 'Saving…';
        fb.classList.remove('hidden');

        fetch('{{ route("settings.set-roll") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ roll })
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) return;
            currentRoll = roll;
            document.getElementById('current-roll-input').value = roll;
            const isLabel = roll === 'label';

            document.getElementById('btn-label').className =
                'border-2 rounded-xl p-5 text-left transition-all ' +
                (isLabel ? 'border-purple-500 bg-purple-50 ring-2 ring-purple-300'
                         : 'border-gray-200 hover:border-purple-300 text-gray-700');
            document.getElementById('btn-receipt').className =
                'border-2 rounded-xl p-5 text-left transition-all ' +
                (!isLabel ? 'border-green-500 bg-green-50 ring-2 ring-green-300'
                          : 'border-gray-200 hover:border-green-300 text-gray-700');

            document.getElementById('label-badge').classList.toggle('hidden', !isLabel);
            document.getElementById('receipt-badge').classList.toggle('hidden', isLabel);

            fb.textContent = isLabel
                ? '🏷 Label Roll active — labels via Ctrl+P · Receipts blocked'
                : '🧾 Receipt Roll active — receipts via ESC/POS RAW · Labels blocked';
            fb.className = 'text-sm mt-3 font-medium ' + (isLabel ? 'text-purple-700' : 'text-green-700');

            setTimeout(() => location.reload(), 800);
        });
    }

    // ── Logo — all via fetch, zero interference with settings form ────────────
    let pendingLogoFile = null;

    function showLogoMsg(text, type) {
        const el = document.getElementById('logo-msg');
        el.textContent = text;
        el.className = 'mb-3 p-2 rounded text-sm ' +
            (type === 'ok' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');
        el.classList.remove('hidden');
        setTimeout(() => el.classList.add('hidden'), 6000);
    }

    function previewLogoFile(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        if (!['image/png','image/jpeg'].includes(file.type)) {
            showLogoMsg('Only PNG and JPG/JPEG files are allowed.', 'err');
            input.value = ''; return;
        }
        if (file.size > 500 * 1024) {
            showLogoMsg('File must be 500 KB or less.', 'err');
            input.value = ''; return;
        }

        pendingLogoFile = file;
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('logo-preview-img').src = e.target.result;
            document.getElementById('logo-preview-img').classList.remove('hidden');
            document.getElementById('logo-drop-hint').classList.add('hidden');
            document.getElementById('logo-file-name').textContent =
                file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)';
            document.getElementById('logo-file-name').classList.remove('hidden');
            document.getElementById('logo-upload-btn').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function uploadLogo() {
        if (!pendingLogoFile) return;
        const btn = document.getElementById('logo-upload-btn');
        btn.disabled = true;
        btn.textContent = '⏳ Processing…';

        const fd = new FormData();
        fd.append('logo', pendingLogoFile);
        fd.append('_token', csrf);

        fetch('{{ route("settings.logo.upload") }}', { method: 'POST', body: fd })
            .then(r => {
                // redirect back means success — just reload to refresh the logo block
                location.reload();
            })
            .catch(() => {
                showLogoMsg('Upload failed. Please try again.', 'err');
                btn.disabled = false;
                btn.textContent = '⬆ Upload & Process Logo';
            });
    }

    function toggleLogo(enabled) {
        fetch('{{ route("settings.logo.toggle") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ enabled: enabled ? '1' : '0' })
        })
        .then(r => r.json())
        .then(d => {
            const cb = document.getElementById('logo-enabled-toggle');
            if (cb) cb.checked = d.enabled === '1';
            updatePreview();
        });
    }

    function removeLogo(btn) {
        if (!confirm('Remove logo from receipts?')) return;
        btn.disabled = true;

        const fd = new FormData();
        fd.append('_token', csrf);
        fd.append('_method', 'DELETE');

        fetch('{{ route("settings.logo.remove") }}', { method: 'POST', body: fd })
            .then(() => location.reload());
    }

    // ── Live receipt preview ──────────────────────────────────────────────────
    const W = 42;
    function gv(id) { const el = document.getElementById(id); return el ? el.value.trim() : ''; }
    function gc(id) { const el = document.getElementById(id); return el ? el.checked : false; }
    function centre(s) { const p = Math.max(0,Math.floor((W-s.length)/2)); return ' '.repeat(p)+s; }
    function twoCol(l,r) { return l+' '.repeat(Math.max(1,W-l.length-r.length))+r; }
    function div(c='-') { return c.repeat(W); }

    function updatePreview() {
        const storeName = gv('f-store-name') || 'STORE NAME';
        const tagline   = gv('f-tagline');
        const address   = gv('f-address');
        const phone     = gv('f-phone');
        const whatsapp  = gv('f-whatsapp');
        const website   = gv('f-website');
        const instagram = gv('f-instagram').replace(/^@/,'');
        const facebook  = gv('f-facebook');
        const footer    = gv('f-footer');
        const showNum   = gc('f-show-number');
        const showDate  = gc('f-show-date');
        const showCash  = gc('f-show-cashier');
        const showBar   = gc('f-show-barcode');
        const showIgQr  = gc('f-show-ig-qr');
        const logoOn    = gc('logo-enabled-toggle');

        let lines = [];

        if (logoOn)    lines.push(centre('[ ▓▓▓▓ LOGO ▓▓▓▓ ]'));
        lines.push(centre('[ ' + storeName + ' ]'));
        if (tagline)   lines.push(centre(tagline));
        lines.push(div());
        if (address)   lines.push(centre(address));
        if (phone)     lines.push(centre('Tel : ' + phone));
        if (website)   lines.push(centre('Web : ' + website));
        if (instagram) lines.push(centre('IG  : @' + instagram));
        if (facebook)  lines.push(centre('FB  : ' + facebook));
        if (whatsapp)  lines.push(centre('WA  : ' + whatsapp));
        lines.push(div());
        lines.push(centre('** CASH RECEIPT **'));

        const now = new Date();
        const d = now.toLocaleDateString('en-GB');
        const t = now.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});
        if (showNum)  lines.push('Receipt No    : 000001');
        if (showDate) lines.push('Date          : ' + d + '  ' + t);
        if (showCash) lines.push('Cashier       : Admin');
        lines.push(div());

        lines.push('Qty  Description                    Amount');
        lines.push(div());
        [['2','Nike Running Shoes','9000.00','4500.00'],
         ['1','Adidas Cap','850.00','850.00'],
         ['3','Sports Socks','750.00','250.00']].forEach(([q,n,sub,unit]) => {
            lines.push((q+'    ').substring(0,5)+n.substring(0,27).padEnd(27)+' '+sub.padStart(9));
            lines.push('     @ LKR '+unit+' each');
        });
        lines.push(div());
        lines.push(twoCol('SUBTOTAL','10600.00'));
        lines.push(twoCol('DISCOUNT','-600.00'));
        lines.push(twoCol('TOTAL','10000.00'));
        lines.push(div());
        lines.push(twoCol('Cash Tendered','10000.00'));
        lines.push(twoCol('Change','0.00'));
        lines.push(div());
        if (footer) lines.push(centre(footer));
        lines.push(centre(d+'  '+t));
        if (showBar) { lines.push(centre('[ ==BARCODE== ]')); lines.push(centre('0000000001')); }
        if (showIgQr && (instagram||facebook)) {
            lines.push(div());
            lines.push(centre('Find us online'));
            if (instagram) { lines.push(centre('Instagram: @'+instagram)); lines.push(centre('[  QR  ]')); }
            if (facebook)  { lines.push(centre('Facebook: '+facebook));    lines.push(centre('[  QR  ]')); }
        }

        document.getElementById('receipt-preview').textContent = lines.join('\n');
    }

    updatePreview();
    </script>
</x-app-layout>
