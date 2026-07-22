document.addEventListener('DOMContentLoaded', function () {

    // ── Elemen DOM ──────────────────────────────────────
    const scannerContainer = document.getElementById('scanner-container');
    const scannerVideo     = document.getElementById('scanner');
    const closeScannerBtn  = document.getElementById('closeScanner');
    const barcodeInput     = document.getElementById('barcodeInput');

    if (!scannerContainer || !scannerVideo || !barcodeInput) return;

    let scannerActive = false;
    let mediaStream   = null;
    let lastCode      = '';
    let lastScanTime  = 0;
    const COOLDOWN    = 2000; // ms antara scan

    // ── Livewire events ──────────────────────────────────
    document.addEventListener('livewire:initialized', () => {

        // Setelah produk ditambahkan — reset input barcode
        Livewire.on('productAdded', () => {
            if (barcodeInput) barcodeInput.value = '';
            // Resume scanner setelah cooldown
            setTimeout(() => {
                if (scannerActive && typeof Quagga !== 'undefined') {
                    try { Quagga.start(); } catch (e) {}
                }
            }, COOLDOWN);
        });

        // Setelah checkout — buka struk
        Livewire.on('checkoutCompleted', (data) => {
            const id = data?.transactionId ?? data;
            if (id) {
                setTimeout(() => {
                    window.open('/receipt/print/' + id, '_blank', 'width=800,height=700');
                }, 500);
            }
        });

        // Error scan
        Livewire.on('scanError', (msg) => {
            const txt = Array.isArray(msg) ? msg[0] : msg;
            showToast(txt || 'Produk tidak ditemukan', 'error');
            setTimeout(() => {
                if (scannerActive && typeof Quagga !== 'undefined') {
                    try { Quagga.start(); } catch (e) {}
                }
            }, COOLDOWN);
        });
    });

    // ── Toast notifikasi kecil ────────────────────────────
    function showToast(msg, type) {
        let toast = document.getElementById('kasir-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'kasir-toast';
            toast.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);z-index:99999;padding:10px 20px;border-radius:10px;font-weight:600;font-size:14px;color:#fff;pointer-events:none;transition:opacity .3s;';
            document.body.appendChild(toast);
        }
        toast.textContent = msg;
        toast.style.background = type === 'error' ? '#dc2626' : '#059669';
        toast.style.opacity = '1';
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2500);
    }

    // ── Proses barcode yang terdeteksi ────────────────────
    function processBarcode(code) {
        const now = Date.now();
        if (code === lastCode && now - lastScanTime < COOLDOWN) return;
        lastCode     = code;
        lastScanTime = now;

        // Hentikan scanner sementara
        if (typeof Quagga !== 'undefined') {
            try { Quagga.stop(); } catch (e) {}
        }

        // Kirim ke Livewire
        try {
            const wireEl = barcodeInput.closest('[wire\\:id]');
            if (wireEl) {
                const wire = window.Livewire?.find(wireEl.getAttribute('wire:id'));
                if (wire) {
                    wire.set('barcode', code, false);
                    wire.call('addToCart');
                    return;
                }
            }
        } catch (e) {}

        // Fallback: isi input + tekan Enter
        barcodeInput.value = code;
        barcodeInput.dispatchEvent(new Event('input', { bubbles: true }));
        barcodeInput.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, bubbles: true }));
    }

    // ── Quagga init ───────────────────────────────────────
    function initQuagga() {
        if (typeof Quagga === 'undefined') {
            showStatus('Library scanner tidak tersedia');
            return;
        }
        Quagga.init({
            inputStream: {
                name: 'Live', type: 'LiveStream', target: scannerVideo,
                constraints: { width: 640, height: 480 }
            },
            locator: { patchSize: 'medium', halfSample: true },
            numOfWorkers: 2,
            frequency: 8,
            decoder: { readers: ['code_128_reader','ean_reader','ean_8_reader','upc_reader','code_39_reader'] },
            locate: true
        }, (err) => {
            if (err) { showStatus('Scanner gagal dimulai'); return; }
            Quagga.start();
            showStatus('Arahkan barcode ke area tengah');
            Quagga.onDetected((result) => {
                processBarcode(result.codeResult.code);
            });
        });
    }

    // ── Status label di atas video ────────────────────────
    function showStatus(msg) {
        let el = document.getElementById('sc-status-admin');
        if (!el) {
            el = document.createElement('div');
            el.id = 'sc-status-admin';
            el.style.cssText = 'position:absolute;bottom:8px;left:8px;right:8px;background:rgba(0,0,0,.65);color:#fff;font-size:12px;padding:5px 10px;border-radius:6px;text-align:center;pointer-events:none;';
            scannerContainer.appendChild(el);
        }
        el.textContent = msg;
    }

    // ── Mulai kamera ──────────────────────────────────────
    async function startScanner() {
        if (scannerActive) return;
        showStatus('Mengakses kamera...');
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            scannerVideo.srcObject = mediaStream;
            await scannerVideo.play();
            scannerActive = true;
            initQuagga();
        } catch (err) {
            const msgs = {
                NotAllowedError: 'Izin kamera ditolak — gunakan input teks',
                NotFoundError:   'Kamera tidak ditemukan',
                NotReadableError:'Kamera dipakai aplikasi lain',
            };
            showStatus(msgs[err.name] || 'Kamera tidak tersedia');
        }
    }

    // ── Stop kamera ───────────────────────────────────────
    function stopScanner() {
        if (typeof Quagga !== 'undefined') { try { Quagga.stop(); } catch (e) {} }
        if (mediaStream) { mediaStream.getTracks().forEach(t => t.stop()); mediaStream = null; }
        scannerActive = false;
    }

    // ── Tombol tutup ──────────────────────────────────────
    if (closeScannerBtn) {
        closeScannerBtn.addEventListener('click', () => {
            stopScanner();
            scannerContainer.style.display = 'none';
        });
    }

    // ── Cleanup saat navigasi ─────────────────────────────
    window.addEventListener('beforeunload', stopScanner);

    // ── Mulai otomatis ────────────────────────────────────
    setTimeout(startScanner, 600);
});
