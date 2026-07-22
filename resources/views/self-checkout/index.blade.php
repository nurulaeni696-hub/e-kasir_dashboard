<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self-Checkout — E-Kasir</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        * { font-family: 'Inter', sans-serif; }
        .scan-line {
            animation: scanLine 2s linear infinite;
        }
        @keyframes scanLine {
            0% { top: 10%; }
            50% { top: 85%; }
            100% { top: 10%; }
        }
        .pulse-ring {
            animation: pulseRing 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        @keyframes pulseRing {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.4); opacity: 0; }
        }
        .slide-up {
            animation: slideUp 0.3s ease-out;
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 2px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }
        #scanner-view video { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 min-h-screen">

    {{-- Top Bar --}}
    <div class="bg-white/5 backdrop-blur-md border-b border-white/10 px-6 py-3 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-400 to-indigo-500 flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-white font-bold text-lg leading-none">SANGKURIANG</h1>
                <p class="text-blue-300 text-xs">Self-Checkout Kiosk</p>
            </div>
        </div>
        <div id="clock" class="text-white/70 text-sm font-mono"></div>
    </div>

    <div class="flex h-[calc(100vh-61px)]">

        {{-- LEFT PANEL: Scanner --}}
        <div class="w-[420px] flex-shrink-0 flex flex-col bg-black/20 border-r border-white/10">

            {{-- Scanner Viewport --}}
            <div class="relative flex-1 bg-black overflow-hidden" id="scanner-view">
                <video id="sc-video" class="w-full h-full object-cover opacity-90"></video>

                {{-- Overlay frame --}}
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                    <div class="relative w-72 h-56">
                        {{-- Corner markers --}}
                        <div class="absolute top-0 left-0 w-8 h-8 border-t-4 border-l-4 border-blue-400 rounded-tl-sm"></div>
                        <div class="absolute top-0 right-0 w-8 h-8 border-t-4 border-r-4 border-blue-400 rounded-tr-sm"></div>
                        <div class="absolute bottom-0 left-0 w-8 h-8 border-b-4 border-l-4 border-blue-400 rounded-bl-sm"></div>
                        <div class="absolute bottom-0 right-0 w-8 h-8 border-b-4 border-r-4 border-blue-400 rounded-br-sm"></div>
                        {{-- Scan line --}}
                        <div id="sc-scanline" class="scan-line absolute left-2 right-2 h-0.5 bg-gradient-to-r from-transparent via-blue-400 to-transparent shadow-lg shadow-blue-400/50"></div>
                    </div>
                </div>

                {{-- Status badge --}}
                <div id="sc-status" class="absolute bottom-4 left-1/2 -translate-x-1/2 bg-black/70 backdrop-blur-sm text-white text-sm px-4 py-2 rounded-full border border-white/20">
                    Memulai kamera...
                </div>
            </div>

            {{-- Manual Input --}}
            <div class="p-4 bg-black/30 border-t border-white/10">
                <p class="text-white/60 text-xs uppercase tracking-wider mb-2">Atau ketik barcode manual</p>
                <div class="flex gap-2">
                    <input type="text" id="sc-barcode-input" placeholder="Ketik kode barcode..."
                        class="flex-1 bg-white/10 border border-white/20 text-white placeholder-white/40 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-blue-400 focus:bg-white/15 transition">
                    <button id="sc-add-btn" class="bg-blue-500 hover:bg-blue-400 text-white px-4 py-3 rounded-xl transition font-medium text-sm">
                        Tambah
                    </button>
                </div>
            </div>
        </div>

        {{-- CENTER: Cart --}}
        <div class="flex-1 flex flex-col overflow-hidden">
            <div class="px-6 pt-5 pb-3 border-b border-white/10 flex items-center justify-between">
                <h2 class="text-white font-bold text-lg">Keranjang Belanja</h2>
                <span id="cart-count" class="bg-blue-500 text-white text-xs font-bold px-2.5 py-1 rounded-full">0 item</span>
            </div>

            <div id="cart-list" class="flex-1 overflow-y-auto px-6 py-4 space-y-2">
                {{-- Cart items rendered by JS --}}
                <div id="cart-empty" class="flex flex-col items-center justify-center h-full gap-4 text-white/30">
                    <svg class="w-20 h-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <p class="text-lg font-medium">Scan produk untuk memulai</p>
                    <p class="text-sm text-center">Arahkan barcode ke kamera atau ketik kode di kolom di bawah</p>
                </div>
            </div>
        </div>

        {{-- RIGHT PANEL: Summary + Pay --}}
        <div class="w-[320px] flex-shrink-0 flex flex-col bg-white/5 border-l border-white/10">
            <div class="p-5 flex-1 flex flex-col">
                <h2 class="text-white/80 text-sm uppercase tracking-wider font-semibold mb-4">Ringkasan Pembayaran</h2>

                <div class="bg-white/10 rounded-2xl p-4 mb-4 space-y-3">
                    <div class="flex justify-between text-sm text-white/70">
                        <span>Jumlah Item</span>
                        <span id="sum-items">0 item</span>
                    </div>
                    <div class="flex justify-between text-sm text-white/70">
                        <span>Subtotal</span>
                        <span id="sum-subtotal">Rp0</span>
                    </div>
                    <div class="border-t border-white/20 pt-3 flex justify-between">
                        <span class="text-white font-bold text-lg">Total</span>
                        <span id="sum-total" class="text-blue-300 font-bold text-2xl">Rp0</span>
                    </div>
                </div>

                {{-- Payment method --}}
                <div class="mb-4">
                    <p class="text-white/60 text-xs uppercase tracking-wider mb-2">Metode Bayar</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button onclick="selectPayment('cash')" id="pay-cash"
                            class="payment-btn active flex items-center justify-center gap-2 bg-emerald-500/30 border-2 border-emerald-400 text-emerald-300 py-3 rounded-xl text-sm font-medium transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            Tunai
                        </button>
                        <button onclick="selectPayment('qris')" id="pay-qris"
                            class="payment-btn flex items-center justify-center gap-2 bg-white/5 border-2 border-white/20 text-white/60 py-3 rounded-xl text-sm font-medium transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            QRIS
                        </button>
                    </div>
                </div>

                {{-- Cash input --}}
                <div id="cash-input-section" class="mb-4">
                    <p class="text-white/60 text-xs uppercase tracking-wider mb-2">Nominal Pembayaran</p>
                    <input type="number" id="cash-amount" placeholder="0"
                        class="w-full bg-white/10 border border-white/20 text-white text-xl font-bold placeholder-white/30 rounded-xl px-4 py-3 focus:outline-none focus:border-blue-400 transition"
                        oninput="updateChange()">
                    <div class="mt-2 flex justify-between text-sm">
                        <span class="text-white/60">Kembalian:</span>
                        <span id="change-amount" class="text-emerald-400 font-semibold">Rp0</span>
                    </div>
                    {{-- Quick cash buttons --}}
                    <div class="grid grid-cols-3 gap-1.5 mt-2">
                        <button onclick="setQuickCash(10000)" class="bg-white/10 hover:bg-white/20 text-white/80 text-xs py-1.5 rounded-lg transition">10rb</button>
                        <button onclick="setQuickCash(20000)" class="bg-white/10 hover:bg-white/20 text-white/80 text-xs py-1.5 rounded-lg transition">20rb</button>
                        <button onclick="setQuickCash(50000)" class="bg-white/10 hover:bg-white/20 text-white/80 text-xs py-1.5 rounded-lg transition">50rb</button>
                        <button onclick="setQuickCash(100000)" class="bg-white/10 hover:bg-white/20 text-white/80 text-xs py-1.5 rounded-lg transition">100rb</button>
                        <button onclick="setQuickCash(500000)" class="bg-white/10 hover:bg-white/20 text-white/80 text-xs py-1.5 rounded-lg transition">500rb</button>
                        <button onclick="setQuickCash('exact')" class="bg-blue-500/30 hover:bg-blue-500/50 text-blue-300 text-xs py-1.5 rounded-lg transition">Pas</button>
                    </div>
                </div>

                {{-- QRIS section (hidden by default) --}}
                <div id="qris-section" class="hidden mb-4 text-center">
                    <p class="text-white/60 text-sm mb-3">Scan QR code untuk membayar</p>
                    <div class="bg-white p-3 rounded-2xl inline-block mx-auto">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=SANGKURIANG-PAYMENT" class="w-44 h-44 rounded-lg" alt="QRIS">
                    </div>
                    <p class="text-white/40 text-xs mt-2">*Gunakan aplikasi dompet digital apapun</p>
                </div>

                <button id="checkout-btn" onclick="processCheckout()"
                    class="mt-auto w-full bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-400 hover:to-indigo-500 disabled:from-gray-600 disabled:to-gray-700 disabled:cursor-not-allowed text-white font-bold py-4 rounded-2xl transition shadow-lg shadow-blue-500/30 text-lg flex items-center justify-center gap-2"
                    disabled>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Bayar Sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 hidden slide-up">
        <div id="toast-inner" class="flex items-center gap-3 px-5 py-3 rounded-2xl shadow-2xl text-white font-medium">
            <span id="toast-icon"></span>
            <span id="toast-msg"></span>
        </div>
    </div>

    {{-- Processing Modal --}}
    <div id="processing-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-3xl p-10 text-center shadow-2xl max-w-sm w-full mx-4">
            <div id="modal-spinner" class="w-20 h-20 border-4 border-blue-100 border-t-blue-500 rounded-full animate-spin mx-auto mb-5"></div>
            <div id="modal-success" class="hidden w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-5">
                <svg class="w-10 h-10 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h3 id="modal-title" class="text-xl font-bold text-gray-800 mb-2">Memproses...</h3>
            <p id="modal-sub" class="text-gray-500 text-sm">Mohon tunggu sebentar</p>
        </div>
    </div>

    {{-- Change modal --}}
    <div id="change-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-3xl p-8 text-center shadow-2xl max-w-sm w-full mx-4">
            <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-1">Transaksi Berhasil!</h3>
            <p class="text-gray-500 text-sm mb-4">Kembalian untuk Anda:</p>
            <div id="change-display" class="text-4xl font-black text-emerald-600 mb-6">Rp0</div>
            <button onclick="closeChangeModal()" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3 rounded-2xl transition">
                Selesai & Cetak Struk
            </button>
        </div>
    </div>

    <script>
    // ─── STATE ────────────────────────────────────────────────────
    let cart = {};
    let selectedPayment = 'cash';
    let lastTransactionId = null;
    let scannerActive = false;
    let mediaStream = null;
    let totalAmount = 0;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // ─── CLOCK ───────────────────────────────────────────────────
    function updateClock() {
        const now = new Date();
        document.getElementById('clock').textContent = now.toLocaleString('id-ID', {
            weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ─── PAYMENT METHOD ──────────────────────────────────────────
    function selectPayment(method) {
        selectedPayment = method;
        document.querySelectorAll('.payment-btn').forEach(btn => {
            btn.classList.remove('border-emerald-400', 'text-emerald-300', 'bg-emerald-500/30',
                                  'border-blue-400', 'text-blue-300', 'bg-blue-500/30');
            btn.classList.add('border-white/20', 'text-white/60', 'bg-white/5');
        });
        const activeBtn = document.getElementById('pay-' + method);
        if (method === 'cash') {
            activeBtn.classList.add('border-emerald-400', 'text-emerald-300', 'bg-emerald-500/30');
            document.getElementById('cash-input-section').classList.remove('hidden');
            document.getElementById('qris-section').classList.add('hidden');
        } else {
            activeBtn.classList.add('border-blue-400', 'text-blue-300', 'bg-blue-500/30');
            document.getElementById('cash-input-section').classList.add('hidden');
            document.getElementById('qris-section').classList.remove('hidden');
        }
        activeBtn.classList.remove('border-white/20', 'text-white/60', 'bg-white/5');
    }

    // ─── QUICK CASH ──────────────────────────────────────────────
    function setQuickCash(amount) {
        if (amount === 'exact') {
            document.getElementById('cash-amount').value = totalAmount;
        } else {
            document.getElementById('cash-amount').value = amount;
        }
        updateChange();
    }
    function updateChange() {
        const paid = parseInt(document.getElementById('cash-amount').value) || 0;
        const change = paid - totalAmount;
        document.getElementById('change-amount').textContent = 'Rp' + formatRp(Math.max(0, change));
    }

    // ─── CART RENDER ─────────────────────────────────────────────
    function renderCart() {
        const list = document.getElementById('cart-list');
        const empty = document.getElementById('cart-empty');
        const keys = Object.keys(cart);
        totalAmount = Object.values(cart).reduce((s, i) => s + i.subtotal, 0);

        if (keys.length === 0) {
            list.innerHTML = '';
            list.appendChild(empty);
            empty.classList.remove('hidden');
            document.getElementById('cart-count').textContent = '0 item';
            document.getElementById('sum-items').textContent = '0 item';
            document.getElementById('sum-subtotal').textContent = 'Rp0';
            document.getElementById('sum-total').textContent = 'Rp0';
            document.getElementById('checkout-btn').disabled = true;
            updateChange();
            return;
        }

        empty.classList.add('hidden');
        list.innerHTML = '';

        keys.forEach(pid => {
            const item = cart[pid];
            const div = document.createElement('div');
            div.className = 'slide-up flex items-center gap-3 bg-white/8 hover:bg-white/12 border border-white/10 rounded-2xl p-3 transition';
            div.innerHTML = `
                <img src="${item.gambar}" class="w-12 h-12 rounded-xl object-cover bg-gray-800 flex-shrink-0" onerror="this.src='https://via.placeholder.com/48/1e293b/64748b?text=?'">
                <div class="flex-1 min-w-0">
                    <p class="text-white font-medium text-sm truncate">${item.nama}</p>
                    <p class="text-blue-300 text-sm">Rp${formatRp(item.harga)}</p>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <button onclick="changeQty(${pid}, -1)" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white text-lg flex items-center justify-center leading-none transition">−</button>
                    <span class="text-white font-bold text-sm w-6 text-center">${item.jumlah}</span>
                    <button onclick="changeQty(${pid}, 1)" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white text-lg flex items-center justify-center leading-none transition">+</button>
                </div>
                <div class="text-right flex-shrink-0 min-w-[80px]">
                    <p class="text-white font-bold text-sm">Rp${formatRp(item.subtotal)}</p>
                    <button onclick="removeItem(${pid})" class="text-red-400/70 hover:text-red-400 text-xs mt-0.5 transition">hapus</button>
                </div>
            `;
            list.appendChild(div);
        });

        const total = keys.length;
        const totalItems = Object.values(cart).reduce((s, i) => s + i.jumlah, 0);
        document.getElementById('cart-count').textContent = totalItems + ' item';
        document.getElementById('sum-items').textContent = totalItems + ' item';
        document.getElementById('sum-subtotal').textContent = 'Rp' + formatRp(totalAmount);
        document.getElementById('sum-total').textContent = 'Rp' + formatRp(totalAmount);
        document.getElementById('checkout-btn').disabled = false;
        updateChange();
    }

    function changeQty(pid, delta) {
        if (!cart[pid]) return;
        cart[pid].jumlah += delta;
        if (cart[pid].jumlah <= 0) { delete cart[pid]; }
        else { cart[pid].subtotal = cart[pid].harga * cart[pid].jumlah; }
        renderCart();
    }
    function removeItem(pid) {
        delete cart[pid];
        renderCart();
    }

    // ─── BARCODE LOOKUP ──────────────────────────────────────────
    async function lookupBarcode(barcode) {
        barcode = String(barcode).trim();
        if (!barcode) return;
        try {
            const res = await fetch('{{ route("self-checkout.lookup") }}?barcode=' + encodeURIComponent(barcode), {
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!data.success) {
                showToast(data.message || 'Produk tidak ditemukan', 'error');
                return;
            }
            const product = data.product;
            if (cart[product.id]) {
                if (cart[product.id].jumlah >= product.stok) {
                    showToast('Stok tidak cukup!', 'error'); return;
                }
                cart[product.id].jumlah++;
                cart[product.id].subtotal = cart[product.id].harga * cart[product.id].jumlah;
            } else {
                cart[product.id] = {
                    id: product.id, nama: product.nama, harga: product.harga,
                    jumlah: 1, subtotal: product.harga, stok: product.stok,
                    gambar: product.gambar_url
                };
            }
            showToast('✓ ' + product.nama + ' ditambahkan', 'success');
            renderCart();
        } catch(e) {
            showToast('Gagal memuat produk', 'error');
        }
    }

    // ─── CHECKOUT ─────────────────────────────────────────────────
    async function processCheckout() {
        if (Object.keys(cart).length === 0) return;
        if (selectedPayment === 'cash') {
            const paid = parseInt(document.getElementById('cash-amount').value) || 0;
            if (paid < totalAmount) { showToast('Nominal pembayaran kurang!', 'error'); return; }
        }
        showModal('Memproses Pembayaran...', 'Mohon tunggu sebentar');
        try {
            const res = await fetch('{{ route("self-checkout.checkout") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ cart: Object.values(cart), payment_method: selectedPayment })
            });
            const data = await res.json();
            if (!data.success) { hideModal(); showToast(data.message || 'Gagal checkout', 'error'); return; }
            lastTransactionId = data.transaction_id;
            showModalSuccess('Pembayaran Berhasil!', 'Mencetak struk...');
            setTimeout(() => {
                hideModal();
                if (selectedPayment === 'cash') {
                    const paid = parseInt(document.getElementById('cash-amount').value) || 0;
                    const change = paid - totalAmount;
                    showChangeModal(change);
                } else {
                    openReceipt(lastTransactionId);
                    resetCart();
                }
            }, 1500);
        } catch(e) {
            hideModal();
            showToast('Terjadi kesalahan koneksi', 'error');
        }
    }

    function showChangeModal(change) {
        document.getElementById('change-display').textContent = 'Rp' + formatRp(change);
        document.getElementById('change-modal').classList.remove('hidden');
    }
    function closeChangeModal() {
        document.getElementById('change-modal').classList.add('hidden');
        openReceipt(lastTransactionId);
        resetCart();
    }
    function openReceipt(id) {
        window.open('/receipt/print/' + id, '_blank', 'width=800,height=700');
    }
    function resetCart() {
        cart = {};
        document.getElementById('cash-amount').value = '';
        renderCart();
    }

    // ─── MODAL HELPERS ───────────────────────────────────────────
    function showModal(title, sub) {
        document.getElementById('modal-spinner').classList.remove('hidden');
        document.getElementById('modal-success').classList.add('hidden');
        document.getElementById('modal-title').textContent = title;
        document.getElementById('modal-sub').textContent = sub;
        document.getElementById('processing-modal').classList.remove('hidden');
    }
    function showModalSuccess(title, sub) {
        document.getElementById('modal-spinner').classList.add('hidden');
        document.getElementById('modal-success').classList.remove('hidden');
        document.getElementById('modal-title').textContent = title;
        document.getElementById('modal-sub').textContent = sub;
    }
    function hideModal() {
        document.getElementById('processing-modal').classList.add('hidden');
    }

    // ─── TOAST ───────────────────────────────────────────────────
    let toastTimer;
    function showToast(msg, type = 'success') {
        const toast = document.getElementById('toast');
        const inner = document.getElementById('toast-inner');
        const icon = document.getElementById('toast-icon');
        const msgEl = document.getElementById('toast-msg');
        inner.className = 'flex items-center gap-3 px-5 py-3 rounded-2xl shadow-2xl text-white font-medium ';
        inner.className += type === 'success' ? 'bg-emerald-600' : 'bg-red-600';
        icon.textContent = type === 'success' ? '✓' : '✕';
        msgEl.textContent = msg;
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 2500);
    }

    // ─── FORMAT ──────────────────────────────────────────────────
    function formatRp(num) {
        return parseInt(num).toLocaleString('id-ID');
    }

    // ─── BARCODE INPUT ───────────────────────────────────────────
    document.getElementById('sc-barcode-input').addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            const val = e.target.value.trim();
            if (val) { lookupBarcode(val); e.target.value = ''; }
        }
    });
    document.getElementById('sc-add-btn').addEventListener('click', () => {
        const input = document.getElementById('sc-barcode-input');
        const val = input.value.trim();
        if (val) { lookupBarcode(val); input.value = ''; }
    });

    // ─── BARCODE SCANNER ─────────────────────────────────────────
    async function startScanner() {
        const video = document.getElementById('sc-video');
        const status = document.getElementById('sc-status');
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = mediaStream;
            await video.play();
            scannerActive = true;
            status.textContent = 'Arahkan barcode ke area biru';
            status.classList.add('hidden');
            initQuagga(video, status);
        } catch(err) {
            status.textContent = err.name === 'NotAllowedError'
                ? 'Izin kamera ditolak — gunakan input manual'
                : 'Kamera tidak tersedia — gunakan input manual';
        }
    }

    function initQuagga(video, status) {
        if (typeof Quagga === 'undefined') return;
        Quagga.init({
            inputStream: { name: 'Live', type: 'LiveStream', target: video,
                constraints: { width: 640, height: 480 } },
            locator: { patchSize: 'medium', halfSample: true },
            numOfWorkers: 2, frequency: 10,
            decoder: { readers: ['code_128_reader','ean_reader','ean_8_reader','code_39_reader','upc_reader'] },
            locate: true
        }, err => {
            if (err) { status.textContent = 'Scanner gagal dimulai'; status.classList.remove('hidden'); return; }
            Quagga.start();
            let lastCode = '', lastTime = 0;
            Quagga.onDetected(result => {
                const code = result.codeResult.code;
                const now = Date.now();
                if (code === lastCode && now - lastTime < 2000) return;
                lastCode = code; lastTime = now;
                Quagga.stop();
                lookupBarcode(code);
                setTimeout(() => { try { Quagga.start(); } catch(e) {} }, 2000);
            });
        });
    }

    // ─── INIT ────────────────────────────────────────────────────
    renderCart();
    setTimeout(startScanner, 600);
    </script>
</body>
</html>
