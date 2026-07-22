<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk #{{ $transaction->id }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Courier New', Courier, monospace;
            margin: 0 auto;
            padding: 0;
            font-size: 12px;
            width: 80mm;
            background: #fff;
            color: #111;
        }
        .receipt { padding: 6mm 5mm 10mm; }
        .center { text-align: center; }
        .store-name { font-size: 20px; font-weight: 900; letter-spacing: 2px; text-align: center; margin-bottom: 2px; }
        .store-info { font-size: 10px; text-align: center; color: #555; line-height: 1.5; }
        .badge {
            display: inline-block; margin: 6px auto;
            border: 1px solid #111; border-radius: 3px;
            padding: 2px 10px; font-size: 10px; font-weight: bold; letter-spacing: 1px;
        }
        .divider-solid { border-top: 1px solid #111; margin: 8px 0; }
        .divider { border-top: 1px dashed #555; margin: 8px 0; }
        .meta { font-size: 10px; color: #444; line-height: 1.7; }
        .meta-row { display: flex; justify-content: space-between; }
        .item { margin-bottom: 7px; }
        .item-name { font-weight: bold; font-size: 11px; }
        .item-detail { display: flex; justify-content: space-between; font-size: 10px; color: #444; }
        .totals-row { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 3px; }
        .grand { font-size: 14px; font-weight: 900; }
        .method-badge {
            display: inline-block; padding: 2px 8px; border-radius: 20px;
            font-size: 10px; font-weight: bold; letter-spacing: 0.5px;
            background: #f0f0f0; border: 1px solid #ccc;
        }
        .footer { text-align: center; font-size: 10px; color: #777; margin-top: 12px; line-height: 1.8; }
        .footer b { font-size: 11px; color: #333; display: block; margin-bottom: 2px; }
        .barcode-wrap { text-align: center; margin: 8px 0; }
        .barcode-wrap img { max-width: 100%; height: 40px; }
        .no-print { display: block; }
        @media print {
            body { width: 80mm; margin: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="receipt">

    {{-- Logo / Header --}}
    <div style="text-align:center; margin-bottom:6px;">
        <div style="font-size:10px; letter-spacing:3px; color:#888; text-transform:uppercase;">~ kasir digital ~</div>
        <div class="store-name">SANGKURIANG</div>
        <div class="store-info">
            Jl. Contoh No. 123, Kota<br>
            Telp: 0812-3456-7890<br>
            sangkuriang@email.com
        </div>
        <div style="text-align:center; margin-top:4px;">
            <span class="badge">STRUK PEMBELIAN</span>
        </div>
    </div>

    <div class="divider"></div>

    {{-- Transaction Meta --}}
    <div class="meta">
        <div class="meta-row">
            <span>No. Transaksi</span>
            <span><b>#{{ str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</b></span>
        </div>
        <div class="meta-row">
            <span>Tanggal</span>
            <span>{{ $transaction->created_at->format('d/m/Y') }}</span>
        </div>
        <div class="meta-row">
            <span>Jam</span>
            <span>{{ $transaction->created_at->format('H:i:s') }}</span>
        </div>
        @if($transaction->keterangan)
        <div class="meta-row">
            <span>Jenis</span>
            <span><span class="method-badge">{{ $transaction->keterangan }}</span></span>
        </div>
        @endif
        @if($transaction->pembayaran)
        <div class="meta-row">
            <span>Pembayaran</span>
            <span><span class="method-badge">{{ strtoupper($transaction->pembayaran) }}</span></span>
        </div>
        @endif
    </div>

    <div class="divider"></div>

    {{-- Items --}}
    @foreach($transaction->items as $item)
    <div class="item">
        <div class="item-name">{{ $item->product_name }}</div>
        <div class="item-detail">
            <span>{{ $item->quantity }} x Rp{{ number_format($item->price, 0, ',', '.') }}</span>
            <span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
        </div>
    </div>
    @endforeach

    <div class="divider"></div>

    {{-- Totals --}}
    <div class="totals-row">
        <span>Subtotal</span>
        <span>Rp{{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
    </div>
    <div class="totals-row">
        <span>Diskon</span>
        <span>Rp{{ number_format($transaction->diskon ?? 0, 0, ',', '.') }}</span>
    </div>
    <div class="divider-solid"></div>
    <div class="totals-row grand">
        <span>TOTAL</span>
        <span>Rp{{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
    </div>

    <div class="divider"></div>

    {{-- Barcode of transaction --}}
    <div class="barcode-wrap">
        <img src="https://barcodeapi.org/api/128/{{ str_pad($transaction->id, 8, '0', STR_PAD_LEFT) }}" alt="barcode" onerror="this.style.display='none'">
        <div style="font-size:9px; color:#777; margin-top:2px;">TRX-{{ str_pad($transaction->id, 8, '0', STR_PAD_LEFT) }}</div>
    </div>

    {{-- Footer --}}
    <div class="footer">
        <b>Terima Kasih Atas Kunjungan Anda!</b>
        Barang yang sudah dibeli tidak dapat dikembalikan<br>
        Simpan struk sebagai bukti pembelian<br>
        ✦ ✦ ✦
    </div>
</div>

{{-- Print buttons (hidden when printing) --}}
<div class="no-print" style="text-align:center; padding: 16px; display:flex; gap:8px; justify-content:center;">
    <button onclick="window.print()"
        style="padding:10px 24px; background:#3b82f6; color:white; border:none; border-radius:8px; cursor:pointer; font-size:14px; font-weight:600;">
        🖨️ Cetak Struk
    </button>
    <button onclick="window.close()"
        style="padding:10px 24px; background:#6b7280; color:white; border:none; border-radius:8px; cursor:pointer; font-size:14px; font-weight:600;">
        ✕ Tutup
    </button>
</div>

<script>
    window.onload = function() {
        setTimeout(function() { window.print(); }, 500);
    };
</script>
</body>
</html>
