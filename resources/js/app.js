import QRCode from 'qrcode';

// Tema gelap / terang: disimpan di localStorage, default mengikuti sistem.
window.toggleTheme = () => {
    const dark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', dark ? 'dark' : 'light');
};

// Menu mobile
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle]');
    if (t) {
        document.getElementById(t.dataset.toggle)?.classList.toggle('hidden');
    }
    const c = e.target.closest('[data-copy]');
    if (c) {
        navigator.clipboard.writeText(c.dataset.copy).then(() => {
            const old = c.textContent;
            c.textContent = 'Tersalin';
            setTimeout(() => (c.textContent = old), 1500);
        });
    }
});

// Render QRIS dari qr_string
document.querySelectorAll('canvas[data-qr]').forEach((el) => {
    QRCode.toCanvas(el, el.dataset.qr, { width: 280, margin: 1, errorCorrectionLevel: 'M' });
});

// Polling status invoice
const poll = document.querySelector('[data-poll-status]');
if (poll) {
    const url = poll.dataset.pollStatus;
    const timer = setInterval(async () => {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data.status !== 'unpaid') {
                clearInterval(timer);
                window.location.reload();
            }
        } catch (_) {}
    }, 5000);
}
