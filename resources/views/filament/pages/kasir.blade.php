<x-filament::page>
<style>
@keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }
.kasir-wrap { color: #e2e8f0; }
.kasir-wrap * { box-sizing: border-box; }
.kasir-card {
    background: rgba(30,41,59,0.9) !important;
    border: 1px solid rgba(255,255,255,0.08) !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3) !important;
    padding: 20px !important;
}
.kasir-th { color:#94a3b8; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; padding:10px 8px; border-bottom:1px solid rgba(255,255,255,0.08); }
.kasir-td { color:#e2e8f0; padding:12px 8px; border-bottom:1px solid rgba(255,255,255,0.05); font-size:13px; }
.kasir-input {
    background:rgba(255,255,255,0.07) !important;
    border:1.5px solid rgba(255,255,255,0.12) !important;
    border-radius:10px !important; color:#f1f5f9 !important;
    padding:10px 16px !important; font-size:14px !important; width:100%;
}
.kasir-input:focus { outline:none; border-color:#38bdf8 !important; box-shadow:0 0 0 3px rgba(56,189,248,0.15) !important; }
.kasir-input::placeholder { color:#475569 !important; }
.kasir-section-title { color:#94a3b8; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:12px; }
.kasir-product-row {
    display:flex; align-items:center; gap:10px; padding:10px;
    border-radius:12px; border:1px solid rgba(255,255,255,0.06);
    background:rgba(255,255,255,0.04); transition:background .15s;
}
.kasir-product-row:hover { background:rgba(255,255,255,0.08) !important; border-color:rgba(255,255,255,0.1) !important; }
</style>

<div class="kasir-wrap" style="padding:16px; min-height:100vh;">

    {{-- Flash messages --}}
    @if(session('message'))
    <div style="position:fixed;top:16px;right:16px;z-index:9999;background:#059669;color:#fff;padding:12px 20px;border-radius:12px;font-weight:600;display:flex;align-items:center;gap:8px;box-shadow:0 4px 20px rgba(0,0,0,.3);">
        ✓ {{ session('message') }}
    </div>
    @endif
    @if(session('error'))
    <div style="position:fixed;top:16px;right:16px;z-index:9999;background:#dc2626;color:#fff;padding:12px 20px;border-radius:12px;font-weight:600;display:flex;align-items:center;gap:8px;box-shadow:0 4px 20px rgba(0,0,0,.3);">
        ✕ {{ session('error') }}
    </div>
    @endif

    {{-- Tidak ada loading overlay global --}}

    <div style="max-width:1280px;margin:0 auto;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <div>
                <h1 style="font-size:24px;font-weight:800;color:#f1f5f9;margin:0;">Kasir POS</h1>
                <p style="font-size:13px;color:#64748b;margin:4px 0 0;">{{ now()->format('l, d F Y - H:i') }}</p>
            </div>
            <a href="/self-checkout" target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#7c3aed,#6d28d9);color:#fff;padding:10px 18px;border-radius:12px;font-weight:600;font-size:14px;text-decoration:none;box-shadow:0 4px 14px rgba(124,58,237,.4);"
               onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                <svg width="18" height="18" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
                </svg>
                Buka Kiosk Self-Checkout
            </a>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr;gap:20px;">

            {{-- KIRI: Scanner + Cart (3 kolom) --}}
            <div style="grid-column:span 3;display:flex;flex-direction:column;gap:16px;">

                {{-- Scanner Card --}}
                <div class="kasir-card">
                    <p class="kasir-section-title">Scan / Input Barcode</p>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div style="display:flex;gap:8px;">
                            <input type="text" id="barcodeInput" wire:model="barcode" wire:keydown.enter="addToCart"
                                placeholder="Scan / Ketik Barcode, tekan Enter"
                                class="kasir-input" style="flex:1;">
                            <button wire:click="addToCart"
                                style="background:linear-gradient(135deg,#0284c7,#38bdf8);color:#fff;border:none;padding:10px 18px;border-radius:10px;font-weight:600;font-size:14px;cursor:pointer;white-space:nowrap;box-shadow:0 3px 10px rgba(56,189,248,.3);">
                                + Tambah
                            </button>
                        </div>
                        <div id="scanner-container" style="position:relative;border-radius:12px;overflow:hidden;background:#000;min-height:130px;">
                            <video id="scanner" style="width:100%;height:100%;object-fit:cover;"></video>
                            <button id="closeScanner" style="position:absolute;top:8px;right:8px;background:rgba(239,68,68,.8);color:#fff;border:none;padding:4px 10px;border-radius:6px;font-size:12px;cursor:pointer;">✕ Tutup</button>
                        </div>
                    </div>
                </div>

                {{-- Cart Card --}}
                <div class="kasir-card" style="flex:1;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                        <p class="kasir-section-title" style="margin:0;">Keranjang Belanja</p>
                        <span style="background:rgba(56,189,248,.15);color:#38bdf8;font-size:12px;font-weight:700;padding:4px 12px;border-radius:999px;border:1px solid rgba(56,189,248,.25);">
                            {{ count($cart) }} item
                        </span>
                    </div>
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;">
                            <thead>
                                <tr>
                                    <th class="kasir-th" style="text-align:left;">Produk</th>
                                    <th class="kasir-th" style="text-align:right;">Harga</th>
                                    <th class="kasir-th" style="text-align:center;">Qty</th>
                                    <th class="kasir-th" style="text-align:right;">Subtotal</th>
                                    <th class="kasir-th"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cart as $index => $item)
                                <tr>
                                    <td class="kasir-td" style="font-weight:600;color:#f1f5f9;">{{ $item['nama'] }}</td>
                                    <td class="kasir-td" style="text-align:right;color:#94a3b8;">Rp{{ number_format($item['harga'],0,',','.') }}</td>
                                    <td class="kasir-td" style="text-align:center;">
                                        <input type="number" wire:model="cart.{{ $index }}.jumlah"
                                            wire:change="updateQuantity({{ $item['id'] }}, $event.target.value)"
                                            min="1" style="width:52px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);border-radius:8px;padding:4px;text-align:center;color:#f1f5f9;font-size:13px;">
                                    </td>
                                    <td class="kasir-td" style="text-align:right;font-weight:700;color:#34d399;">Rp{{ number_format($item['subtotal'],0,',','.') }}</td>
                                    <td class="kasir-td">
                                        <button wire:click="removeItem({{ $item['id'] }})"
                                            style="background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.2);color:#f87171;border-radius:8px;padding:5px 8px;cursor:pointer;font-size:12px;"
                                            onmouseover="this.style.background='rgba(239,68,68,.25)'" onmouseout="this.style.background='rgba(239,68,68,.12)'">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" style="padding:40px;text-align:center;">
                                        <svg style="width:40px;height:40px;color:#334155;margin:0 auto 10px;display:block;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        <p style="color:#475569;font-size:14px;margin:0;">Keranjang belanja kosong</p>
                                        <p style="color:#334155;font-size:12px;margin:4px 0 0;">Scan barcode atau klik ikon keranjang pada produk</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- KANAN: Summary + Produk (2 kolom) --}}
            <div style="grid-column:span 2;display:flex;flex-direction:column;gap:16px;">

                {{-- Order Summary --}}
                <div class="kasir-card">
                    <p class="kasir-section-title">Ringkasan</p>
                    <div style="display:flex;justify-content:space-between;font-size:14px;color:#94a3b8;margin-bottom:8px;">
                        <span>Subtotal ({{ count($cart) }} produk)</span>
                        <span>Rp{{ number_format(collect($cart)->sum('subtotal'),0,',','.') }}</span>
                    </div>
                    <div style="border-top:1px dashed rgba(255,255,255,.1);padding-top:12px;display:flex;justify-content:space-between;font-size:18px;font-weight:800;">
                        <span style="color:#f1f5f9;">Total</span>
                        <span style="color:#38bdf8;">Rp{{ number_format(collect($cart)->sum('subtotal'),0,',','.') }}</span>
                    </div>
                    <button id="checkoutButton" wire:click="checkout"
                        @if(count($cart)==0) disabled @endif
                        style="
                            width:100%;margin-top:18px;padding:14px;border-radius:12px;
                            font-weight:700;font-size:15px;color:#fff;border:none;
                            display:flex;align-items:center;justify-content:center;gap:8px;
                            cursor:{{ count($cart)>0?'pointer':'not-allowed' }};
                            background:{{ count($cart)>0?'linear-gradient(135deg,#10b981,#059669)':'rgba(100,116,139,.4)' }};
                            box-shadow:{{ count($cart)>0?'0 4px 14px rgba(16,185,129,.35)':'none' }};
                        "
                        onmouseover="if(!this.disabled)this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                        <svg width="20" height="20" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Proses Checkout
                    </button>
                </div>

                {{-- Daftar Produk --}}
                <div class="kasir-card" style="flex:1;">
                    <p class="kasir-section-title">Daftar Produk</p>
                    <div style="margin-bottom:12px;">{{ $this->form }}</div>
                    <div style="max-height:420px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;">
                        @forelse($products as $product)
                        <div class="kasir-product-row">
                            <div style="flex-shrink:0;width:46px;height:46px;border-radius:8px;overflow:hidden;background:#1e293b;">
                                <img src="{{ Storage::url($product->gambar) }}"
                                     style="width:46px;height:46px;object-fit:cover;display:block;"
                                     onerror="this.src='https://via.placeholder.com/46/1e293b/475569?text=?'">
                            </div>
                            <div style="flex:1;min-width:0;">
                                <p style="font-weight:600;font-size:13px;color:#f1f5f9;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $product->nama }}</p>
                                <div style="display:flex;align-items:center;gap:8px;margin-top:3px;">
                                    <span style="font-size:13px;font-weight:700;color:#38bdf8;">Rp{{ number_format($product->harga,0,',','.') }}</span>
                                    <span style="font-size:11px;color:#475569;background:rgba(255,255,255,.05);padding:1px 6px;border-radius:4px;">stok: {{ $product->stok }}</span>
                                </div>
                            </div>
                            <button wire:click="addToCart({{ $product->id }})" title="Tambah ke keranjang"
                                style="flex-shrink:0;width:34px;height:34px;border-radius:9px;background:rgba(56,189,248,.15);border:1px solid rgba(56,189,248,.25);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .15s;"
                                onmouseover="this.style.background='rgba(56,189,248,.3)'" onmouseout="this.style.background='rgba(56,189,248,.15)'">
                                <span wire:loading.remove wire:target="addToCart({{ $product->id }})">
                                    <svg width="16" height="16" fill="none" stroke="#38bdf8" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </span>
                                <span wire:loading wire:target="addToCart({{ $product->id }})">
                                    <svg style="animation:spin 1s linear infinite;width:14px;height:14px;" fill="none" viewBox="0 0 24 24">
                                        <circle style="opacity:.2" cx="12" cy="12" r="10" stroke="#38bdf8" stroke-width="4"/>
                                        <path fill="#38bdf8" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                                    </svg>
                                </span>
                            </button>
                        </div>
                        @empty
                        <p style="text-align:center;color:#475569;padding:24px 0;font-size:13px;">
                            {{ empty($search) ? 'Tidak ada produk tersedia' : 'Tidak ada produk: "'.$search.'"' }}
                        </p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>
<script src="{{ asset('js/scanner.js') }}"></script>
</x-filament::page>
