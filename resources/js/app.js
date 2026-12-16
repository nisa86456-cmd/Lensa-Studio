// Drawer sidebar untuk layar kecil: buka lewat tombol hamburger, tutup lewat
// tombol silang, klik pada latar belakang, atau tombol Escape.
const sidebar = document.querySelector('[data-sidebar]');

if (sidebar) {
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    const setSidebarOpen = (open) => {
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop?.classList.toggle('hidden', !open);
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => setSidebarOpen(sidebar.classList.contains('-translate-x-full')));
    });

    backdrop?.addEventListener('click', () => setSidebarOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
            setSidebarOpen(false);
        }
    });
}

// Minta konfirmasi sebelum mengirim formulir yang ditandai data-confirm.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Isi kolom harga secara otomatis mengikuti paket yang dipilih pada formulir booking.
const packageSelect = document.querySelector('[data-package-prices]');

if (packageSelect) {
    const prices = JSON.parse(packageSelect.dataset.packagePrices);
    const priceInput = document.querySelector('[data-price-input]');
    const priceDisplay = document.querySelector('[data-price-display]');
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

    const syncPrice = () => {
        const price = prices[packageSelect.value];

        if (price === undefined) {
            return;
        }

        if (priceInput) {
            priceInput.value = price;
        }

        if (priceDisplay) {
            priceDisplay.textContent = rupiah.format(price);
        }
    };

    packageSelect.addEventListener('change', syncPrice);
    syncPrice();
}

const autoLockForm = document.querySelector('[data-auto-lock-form]');

if (autoLockForm) {
    const timeoutMs = Math.max(0, Number(autoLockForm.dataset.autoLockTimeout) * 1000);
    const heartbeatUrl = autoLockForm.dataset.autoLockUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    let lastActivityAt = Date.now();
    let lockTimer = null;
    let locked = false;

    const scheduleLock = () => {
        lastActivityAt = Date.now();
        window.clearTimeout(lockTimer);

        if (timeoutMs <= 0 || locked) {
            return;
        }

        lockTimer = window.setTimeout(() => {
            locked = true;
            autoLockForm.submit();
        }, timeoutMs);
    };

    const sendHeartbeat = async () => {
        if (locked || Date.now() - lastActivityAt >= timeoutMs) {
            return;
        }

        try {
            const response = await fetch(heartbeatUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            if (response.redirected) {
                window.location.assign(response.url);
            }
        } catch {}
    };

    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((eventName) => {
        document.addEventListener(eventName, scheduleLock, { passive: true });
    });

    window.setInterval(sendHeartbeat, 30000);
    scheduleLock();
}
