<!-- PWA Install Prompt & Service Worker -->
<div id="pwaInstallBanner" class="hidden fixed bottom-16 lg:bottom-4 right-3 left-3 sm:left-auto sm:w-80 z-30 bg-slate-900 text-white rounded-lg shadow-xl p-3 border border-slate-700 text-xs no-print">
    <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <img src="{{ asset('icons/icon-192.png') }}" alt="Kathua POS" class="w-9 h-9 rounded">
            <div>
                <div class="font-bold text-white">Install Kathua Fresh POS</div>
                <div id="pwaInstallSubtitle" class="text-[11px] text-slate-300">Open full-screen like a mobile app</div>
            </div>
        </div>
        <button type="button" onclick="dismissPwaBanner()" class="text-slate-400 hover:text-white text-base leading-none">&times;</button>
    </div>
    <div id="pwaAndroidActions" class="mt-2.5 hidden">
        <button type="button" onclick="triggerPwaInstall()" class="w-full py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded font-bold">
            Install App Now
        </button>
    </div>
</div>

<script>
    (function () {
        if ('serviceWorker' in navigator && window.isSecureContext) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }

        let deferredPrompt = null;
        const banner = document.getElementById('pwaInstallBanner');
        const androidActions = document.getElementById('pwaAndroidActions');
        const subtitle = document.getElementById('pwaInstallSubtitle');
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

        if (isStandalone || sessionStorage.getItem('pwa_banner_dismissed') === '1') {
            return;
        }

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPrompt = e;
            if (banner && androidActions) {
                banner.classList.remove('hidden');
                androidActions.classList.remove('hidden');
            }
        });

        // iOS Safari Add to Home Screen guide
        const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
        if (isIos && banner && subtitle) {
            subtitle.textContent = 'Tap Safari Share (□↑) → Add to Home Screen';
            banner.classList.remove('hidden');
        }

        window.triggerPwaInstall = async function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (banner) banner.classList.add('hidden');
        };

        window.dismissPwaBanner = function () {
            sessionStorage.setItem('pwa_banner_dismissed', '1');
            if (banner) banner.classList.add('hidden');
        };
    })();
</script>
