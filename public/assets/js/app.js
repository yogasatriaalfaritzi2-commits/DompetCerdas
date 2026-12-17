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

    // Foto profil: perkecil & seragamkan gambar di browser sebelum unggah agar
    // foto dari galeri HP (Android/iOS/tablet), termasuk WebP atau file besar,
    // tetap bisa dipakai tanpa terkena batas unggah server.
    const avatarInput = document.getElementById('avatar_file');
    if (avatarInput) {
        const MAX_SIDE = 1600;
        const MAX_BYTES = 1.5 * 1024 * 1024;

        const decodeImage = async (file) => {
            if (typeof createImageBitmap === 'function') {
                try {
                    return await createImageBitmap(file);
                } catch (error) {
                    // Safari lama bisa ada tanpa dukungan HEIC/WebP; coba <img>.
                }
            }
            return await new Promise((resolve, reject) => {
                const url = URL.createObjectURL(file);
                const img = new Image();
                img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
                img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('decode failed')); };
                img.src = url;
            });
        };

        const canvasToJpeg = (canvas) => {
            if (typeof canvas.toBlob === 'function') {
                return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            }
            try {
                const data = canvas.toDataURL('image/jpeg', 0.9);
                const bin = atob(data.split(',')[1] || '');
                const bytes = new Uint8Array(bin.length);
                for (let i = 0; i < bin.length; i++) {
                    bytes[i] = bin.charCodeAt(i);
                }
                return Promise.resolve(new Blob([bytes], { type: 'image/jpeg' }));
            } catch (error) {
                return Promise.resolve(null);
            }
        };

        // Browser tanpa DataTransfer (Safari lama) tetap bisa memakai foto
        // dengan mengirim file hasil konversi langsung lewat form.
        const submitConverted = (file) => {
            const form = avatarInput.form;
            if (!form) {
                return;
            }
            const data = new FormData(form);
            data.set('avatar', file, 'avatar.jpg');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(() => window.location.reload())
                .catch(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                });
        };

        avatarInput.addEventListener('change', async () => {
            const file = avatarInput.files && avatarInput.files[0];
            if (!file || !/^image\//i.test(file.type || '')) {
                return;
            }

            try {
                const image = await decodeImage(file);
                const naturalWidth = image.width || image.naturalWidth || 0;
                const naturalHeight = image.height || image.naturalHeight || 0;
                if (!naturalWidth || !naturalHeight) {
                    return;
                }

                const needsConvert = !/^image\/(jpeg|png)$/i.test(file.type || '')
                    || file.size > MAX_BYTES
                    || Math.max(naturalWidth, naturalHeight) > MAX_SIDE;

                if (!needsConvert) {
                    if (typeof image.close === 'function') {
                        image.close();
                    }
                    return;
                }

                const scale = Math.min(1, MAX_SIDE / Math.max(naturalWidth, naturalHeight));
                const width = Math.max(1, Math.round(naturalWidth * scale));
                const height = Math.max(1, Math.round(naturalHeight * scale));

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(image, 0, 0, width, height);
                if (typeof image.close === 'function') {
                    image.close();
                }

                const blob = await canvasToJpeg(canvas);
                if (!blob) {
                    return;
                }

                const converted = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
                if (typeof DataTransfer === 'function') {
                    const transfer = new DataTransfer();
                    transfer.items.add(converted);
                    avatarInput.files = transfer.files;
                } else {
                    submitConverted(converted);
                }
            } catch (error) {
                // Biarkan file asli; server tetap memvalidasi hasil akhirnya.
            }
        });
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
