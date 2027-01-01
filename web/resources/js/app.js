import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Selaraskan navbar pada halaman grup 'publik' (cacheable, 0 cookie) saat
// pengguna sebenarnya sudah login di browser tanpa merusak Cache-Control publik.
const headerStatis = document.querySelector('[data-nav-statis="1"]');
if (headerStatis) {
    fetch('/berita/status-sesi', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    })
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
            if (!data || !data.masuk) return;
            headerStatis.querySelectorAll('[data-nav-guest]').forEach((el) => {
                el.classList.add('hidden');
            });
            headerStatis.querySelectorAll('[data-nav-auth]').forEach((el) => {
                el.classList.remove('hidden');
            });
            headerStatis.querySelectorAll('[data-nav-user]').forEach((el) => {
                el.textContent = data.nama || 'Akun';
            });
        })
        .catch(() => {});
}
