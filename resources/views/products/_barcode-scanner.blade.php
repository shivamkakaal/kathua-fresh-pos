<!-- Product Camera Barcode Scanner Modal -->
<div id="productCameraModal"
     class="fixed inset-0 bg-slate-900/75 backdrop-blur-xs hidden items-center justify-center z-50 p-3">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full overflow-hidden border border-slate-200">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <h4 class="text-xs font-bold text-slate-900 uppercase">Scan Product Barcode</h4>
            </div>
            <button type="button" onclick="closeProductCameraScanner()" class="px-2 py-1 text-slate-500 hover:text-slate-900 text-base font-bold">&times;</button>
        </div>

        <div class="p-4 space-y-3">
            <div id="productCameraReader" class="w-full rounded overflow-hidden bg-slate-900 min-h-[200px] flex items-center justify-center text-xs text-slate-300">
                Starting camera...
            </div>

            <div id="productCameraStatus" class="text-xs text-slate-600 text-center"></div>

            <div class="pt-2 border-t border-slate-100 space-y-2">
                <input type="file" id="productBarcodePhotoInput" accept="image/*" capture="environment" class="hidden" onchange="scanProductBarcodeFromPhoto(this)">
                <button type="button" onclick="document.getElementById('productBarcodePhotoInput').click()"
                        class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded text-xs font-bold flex items-center justify-center gap-2 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Take Photo of Barcode (HTTP / iOS / Android)
                </button>
                <p class="text-[11px] text-slate-400 text-center">
                    Tip: Live video scan needs HTTPS; "Take Photo of Barcode" works directly on Wi-Fi HTTP.
                </p>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script>
    (function () {
        const enableLookup = {{ ($enableLookup ?? false) ? 'true' : 'false' }};
        const lookupUrl = "{{ route('products.barcode-lookup') }}";
        let html5Scanner = null;
        let scannerRunning = false;
        let nameAutoFilled = false;
        let brandAutoFilled = false;
        let categoryAutoFilled = false;
        let unitAutoFilled = false;
        let lastLookedUpCode = '';
        let lookupTimer = null;

        function playBeep() {
            try {
                if (navigator.vibrate) navigator.vibrate(80);
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1040, ctx.currentTime);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.09);
            } catch (e) {}
        }

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = String(value ?? '');
            return div.innerHTML;
        }

        window.lookupProductBarcode = async function (rawCode, force = false) {
            if (!enableLookup) return;
            const barcodeInput = document.getElementById('barcodeInput');
            const box = document.getElementById('barcodeLookupResult');
            if (!box) return;

            const code = (rawCode !== undefined ? String(rawCode) : (barcodeInput ? barcodeInput.value : '')).trim();
            if (!code) {
                lastLookedUpCode = '';
                box.classList.add('hidden');
                box.innerHTML = '';
                return;
            }

            if (!force && code === lastLookedUpCode) {
                return;
            }
            lastLookedUpCode = code;

            box.className = 'mt-1.5 p-2 rounded border border-slate-200 bg-slate-50 text-[11px] text-slate-600';
            box.textContent = 'Checking barcode in store & India product catalog...';

            try {
                const res = await fetch(`${lookupUrl}?barcode=${encodeURIComponent(code)}`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) {
                    throw new Error('Lookup failed');
                }
                const data = await res.json();

                if (data.found_local && data.product) {
                    const p = data.product;
                    const minInfo = p.min_selling_price ? ` &bull; Min Bargain: ₹${escapeHtml(p.min_selling_price)}` : '';
                    box.className = 'mt-1.5 p-2.5 rounded border border-amber-300 bg-amber-50 text-xs text-amber-900 space-y-1.5';
                    box.innerHTML = `
                        <div class="font-bold">Already in Store: ${escapeHtml(p.name)}</div>
                        <div class="font-mono text-[11px]">
                            Sell: ₹${escapeHtml(p.selling_price)} &bull; MRP: ₹${escapeHtml(p.mrp)}${minInfo} &bull; Stock: ${escapeHtml(p.current_stock)} ${escapeHtml(p.unit)}
                        </div>
                        <div>
                            <a href="${escapeHtml(p.edit_url)}" class="inline-block px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-[11px] font-semibold">
                                Edit Existing Product &rarr;
                            </a>
                        </div>
                    `;
                    return;
                }

                if (data.found_online && data.suggestion) {
                    const s = data.suggestion;
                    const nameInput = document.getElementById('productNameInput');
                    const brandSelect = document.getElementById('productBrandSelect');
                    const categorySelect = document.getElementById('productCategorySelect');
                    const unitSelect = document.getElementById('productUnitSelect');

                    let filledParts = [];
                    if (nameInput && s.name && (nameInput.value.trim() === '' || nameAutoFilled)) {
                        nameInput.value = s.name;
                        nameAutoFilled = true;
                        filledParts.push('Name');
                    }
                    if (categorySelect && s.category_id && (categorySelect.value === '' || categoryAutoFilled)) {
                        categorySelect.value = String(s.category_id);
                        categoryAutoFilled = true;
                        filledParts.push('Category');
                    }
                    if (brandSelect && s.brand_id && (brandSelect.value === '' || brandAutoFilled)) {
                        brandSelect.value = String(s.brand_id);
                        brandAutoFilled = true;
                        filledParts.push('Brand');
                    }
                    if (unitSelect && s.suggested_unit && (unitSelect.value === 'pc' || unitAutoFilled)) {
                        unitSelect.value = s.suggested_unit;
                        unitAutoFilled = true;
                        filledParts.push('Unit');
                    }

                    const sourceLabel = s.source === 'india_catalog'
                        ? 'India Catalog match'
                        : 'Open Food Facts match';
                    const hints = [];
                    if (s.brand_name && !s.brand_id) {
                        hints.push(`Brand: ${s.brand_name}`);
                    }
                    if (s.category_name && !s.category_id) {
                        hints.push(`Category: ${s.category_name}`);
                    }
                    const hintSuffix = hints.length > 0 ? ` (${hints.join(' • ')})` : '';
                    const filledMsg = filledParts.length > 0
                        ? `Auto-filled (${filledParts.join(', ')}).`
                        : 'Suggested match found.';

                    box.className = 'mt-1.5 p-2.5 rounded border border-emerald-200 bg-emerald-50 text-[11px] text-emerald-900 space-y-0.5';
                    box.innerHTML = `
                        <div class="font-bold">${escapeHtml(sourceLabel)}: ${escapeHtml(s.name)}</div>
                        <div>${escapeHtml(filledMsg + hintSuffix)} Ab Purchase Price, Selling Price aur MRP daal dein.</div>
                    `;
                    return;
                }

                box.className = 'mt-1.5 p-2 rounded border border-slate-200 bg-slate-50 text-[11px] text-slate-600';
                box.textContent = 'Naya barcode scan hua hai (catalog mein nahi mila) — Product Name aur Price neeche daalein.';
            } catch (e) {
                box.className = 'mt-1.5 p-2 rounded border border-slate-200 bg-slate-50 text-[11px] text-slate-500';
                box.textContent = 'Barcode scanned. Enter product name and prices below.';
            }
        };

        function onBarcodeDecoded(decodedText) {
            playBeep();
            const barcodeInput = document.getElementById('barcodeInput');
            if (barcodeInput) {
                barcodeInput.value = decodedText.trim();
            }
            window.closeProductCameraScanner();
            if (enableLookup) {
                window.lookupProductBarcode(decodedText.trim(), true);
            }
        }

        window.openProductCameraScanner = async function () {
            const modal = document.getElementById('productCameraModal');
            const readerEl = document.getElementById('productCameraReader');
            const statusEl = document.getElementById('productCameraStatus');
            if (!modal || !readerEl) return;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            statusEl.className = 'text-xs text-slate-600 text-center';

            if (!window.Html5Qrcode) {
                readerEl.innerHTML = '<div class="p-4 text-center text-red-300">Scanner script failed to load.</div>';
                return;
            }

            if (!window.isSecureContext) {
                readerEl.innerHTML = '<div class="p-4 text-center text-amber-200 space-y-1"><p class="font-bold">Live camera blocked on HTTP</p><p class="text-[11px] text-slate-300">Tap "Take Photo of Barcode" below to scan with your phone camera over Wi-Fi.</p></div>';
                statusEl.textContent = 'Ready for camera photo scan.';
                return;
            }

            try {
                readerEl.innerHTML = '';
                html5Scanner = new Html5Qrcode('productCameraReader');
                statusEl.textContent = 'Point camera at barcode...';
                await html5Scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 140 } },
                    (decodedText) => onBarcodeDecoded(decodedText),
                    () => {}
                );
                scannerRunning = true;
            } catch (err) {
                readerEl.innerHTML = '<div class="p-4 text-center text-amber-200 space-y-1"><p class="font-bold">Live camera unavailable</p><p class="text-[11px] text-slate-300">Allow camera permission or use "Take Photo of Barcode" below.</p></div>';
                statusEl.textContent = (err && err.message) ? err.message : 'Could not start live camera.';
            }
        };

        window.closeProductCameraScanner = async function () {
            const modal = document.getElementById('productCameraModal');
            if (html5Scanner && scannerRunning) {
                try {
                    await html5Scanner.stop();
                    await html5Scanner.clear();
                } catch (e) {}
            }
            scannerRunning = false;
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        };

        window.scanProductBarcodeFromPhoto = async function (input) {
            const file = input.files && input.files[0];
            if (!file) return;

            const statusEl = document.getElementById('productCameraStatus');
            statusEl.textContent = 'Reading barcode from photo...';
            statusEl.className = 'text-xs text-slate-700 font-medium text-center';

            try {
                if ('BarcodeDetector' in window) {
                    const bitmap = await createImageBitmap(file);
                    const detector = new BarcodeDetector({
                        formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code']
                    });
                    const barcodes = await detector.detect(bitmap);
                    if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                        input.value = '';
                        onBarcodeDecoded(barcodes[0].rawValue);
                        return;
                    }
                }

                const tempScanner = new Html5Qrcode('productCameraReader');
                const decodedText = await tempScanner.scanFile(file, true);
                input.value = '';
                onBarcodeDecoded(decodedText);
            } catch (err) {
                input.value = '';
                statusEl.textContent = 'Could not detect barcode. Try a clearer, closer photo with good lighting.';
                statusEl.className = 'text-xs text-red-600 font-semibold text-center';
            }
        };

        const barcodeEl = document.getElementById('barcodeInput');
        if (barcodeEl && enableLookup) {
            barcodeEl.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(lookupTimer);
                    window.lookupProductBarcode(barcodeEl.value, true);
                }
            });

            barcodeEl.addEventListener('input', () => {
                clearTimeout(lookupTimer);
                const val = barcodeEl.value.trim();
                if (val.length >= 8) {
                    lookupTimer = setTimeout(() => {
                        window.lookupProductBarcode(val);
                    }, 250);
                }
            });
        }

        const nameInput = document.getElementById('productNameInput');
        if (nameInput) {
            nameInput.addEventListener('input', () => {
                nameAutoFilled = false;
            });
        }
        const brandSelect = document.getElementById('productBrandSelect');
        if (brandSelect) {
            brandSelect.addEventListener('change', () => {
                brandAutoFilled = false;
            });
        }
        const categorySelect = document.getElementById('productCategorySelect');
        if (categorySelect) {
            categorySelect.addEventListener('change', () => {
                categoryAutoFilled = false;
            });
        }
        const unitSelect = document.getElementById('productUnitSelect');
        if (unitSelect) {
            unitSelect.addEventListener('change', () => {
                unitAutoFilled = false;
            });
        }
    })();
</script>
