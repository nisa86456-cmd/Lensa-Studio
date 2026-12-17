(function() {
    const CHANNEL_NAME = 'lensa_studio_single_tab';
    const STORAGE_KEY = 'lensa_studio_active_tab';

    let myTabId = null;
    let blocker = null;

    const showBlockedMessage = () => {
        if (blocker) return;

        const existing = document.getElementById('lensa_single_tab_blocker');
        if (existing) {
            existing.style.display = 'block';
            return;
        }

        blocker = document.createElement('div');
        blocker.id = 'lensa_single_tab_blocker';
        blocker.style.cssText = `
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.85);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999999;
            color: #fff;
            font-family: system-ui, sans-serif;
        `;
        blocker.innerHTML = `
            <div style="
                background: #1f2937;
                padding: 2rem 3rem;
                border-radius: 1rem;
                text-align: center;
                max-width: 400px;
                border: 1px solid #374151;
                animation: fadeIn 0.3s ease-out;
            ">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🚫</div>
                <h3 style="margin-bottom: 0.5rem; font-size: 1.25rem;">Sesi Terbuka di Tab Lain</h3>
                <p style="margin: 0.5rem 0 1rem; font-size: 0.9rem; opacity: 0.8;">Akun ini sedang digunakan di tab lain. Tab ini sekarang tidak aktif.</p>
                <button id="lensa_use_this_tab" style="
                    background: #f59e0b;
                    color: #1a202c;
                    border: none;
                    padding: 0.75rem 1.5rem;
                    border-radius: 0.5rem;
                    font-weight: 600;
                    font-size: 0.95rem;
                    cursor: pointer;
                    transition: background 0.2s;
                ">Gunakan Tab Ini</button>
            </div>
        `;

        blocker.addEventListener('click', (e) => {
            if (e.target.id === 'lensa_use_this_tab' || e.target.parentElement.id === 'lensa_use_this_tab') {
                window.location.reload();
            }
        });

        document.body.appendChild(blocker);
    };

    const hideBlocker = () => {
        if (blocker) {
            blocker.remove();
            blocker = null;
        }
    };

    // BroadcastChannel for newer browsers
    let channel = null;
    try {
        channel = new BroadcastChannel(CHANNEL_NAME);
        channel.onmessage = (e) => {
            if (e.data && e.data.tabId && e.data.tabId > (myTabId || 0)) {
                showBlockedMessage();
            }
        };
    } catch (e) {
        // BroadcastChannel not supported
    }

    // Fallback: storage event listener
    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY && e.newValue) {
            try {
                const data = JSON.parse(e.newValue);
                if (data.tabId && data.tabId > (myTabId || 0)) {
                    showBlockedMessage();
                }
            } catch (e) {}
        }
    });

    // Initialize: claim this tab with unique timestamp
    try {
        myTabId = Date.now();
        if (channel) {
            channel.postMessage({ event: 'claim', tabId: myTabId });
        }
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ event: 'claim', tabId: myTabId }));
    } catch (e) {
        // localStorage fallback
    }

    // Periodic refresh: update timestamp every 30 seconds
    // to keep session alive and detect new tabs
    setInterval(() => {
        try {
            const currentId = Date.now();
            if (channel) {
                channel.postMessage({ event: 'claim', tabId: currentId });
            }
            localStorage.setItem(STORAGE_KEY, JSON.stringify({ event: 'claim', tabId: currentId }));
            myTabId = currentId;
        } catch (e) {}
    }, 30000);
})();