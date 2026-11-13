/**
 * DompetCerdas - Core App Scripts & PWA Service Worker Registration
 */

// Label sumbu chart rupiah: tanpa notasi ilmiah, tanpa ekor float, satuan ringkas.
window.dcFormatRupiahTick = function (value) {
    const n = Number(value) || 0;
    const abs = Math.abs(n);
    const fmt = (num) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);

    if (abs >= 1e12) return 'Rp ' + fmt(n / 1e12) + ' T';
    if (abs >= 1e9) return 'Rp ' + fmt(n / 1e9) + ' M';
    if (abs >= 1e6) return 'Rp ' + fmt(n / 1e6) + ' Jt';
    if (abs >= 1e3) return 'Rp ' + fmt(n / 1e3) + ' Rb';
    if (abs < 1) return 'Rp 0';

    return 'Rp ' + fmt(n);
};

document.addEventListener('DOMContentLoaded', () => {
    // Registrasi PWA Service Worker. URL diturunkan dari href manifest (sudah
    // absolut terhadap folder instalasi) supaya tetap benar di halaman bersarang
    // seperti /transactions/create dan saat aplikasi dipasang di subfolder.
    const manifestLink = document.querySelector('link[rel="manifest"]');
    if ('serviceWorker' in navigator && manifestLink) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(new URL('sw.js', manifestLink.href).href)
                .then((registration) => {
                    console.log('DompetCerdas: ServiceWorker terdaftar sukses pada scope: ', registration.scope);
                })
                .catch((error) => {
                    console.warn('DompetCerdas: ServiceWorker pendaftaran gagal: ', error);
                });
        });
    }

    // Tombol install: hanya ditampilkan bila browser benar-benar menawarkan
    // pemasangan, lalu disembunyikan lagi setelah terpasang agar tidak ada tombol mati.
    const installBtn = document.getElementById('dcInstallBtn');
    const installHint = document.getElementById('dcInstallHint');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;

    if (!isStandalone) {
        let installPrompt = null;

        if (installBtn) {
            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                installPrompt = event;
                installBtn.hidden = false;
            });

            installBtn.addEventListener('click', async () => {
                if (!installPrompt) {
                    installBtn.hidden = true;
                    return;
                }
                installBtn.disabled = true;
                try {
                    await installPrompt.prompt();
                    await installPrompt.userChoice;
                } catch (error) {
                    console.warn('DompetCerdas: dialog install tidak dapat ditampilkan: ', error);
                }
                // Apa pun hasil dialog, tombol tidak boleh tertinggal dalam keadaan mati.
                installPrompt = null;
                installBtn.disabled = false;
                installBtn.hidden = true;
            });

            window.addEventListener('appinstalled', () => {
                installPrompt = null;
                installBtn.hidden = true;
            });
        }

        // Safari iOS tidak punya beforeinstallprompt; pemasangannya lewat menu Bagikan.
        const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        if (installHint && isIos && !window.MSStream) {
            installHint.hidden = false;
        }
    }

    // Auto dismiss alert flash messages
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach((alert) => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });
});
