import './bootstrap';

import Alpine from 'alpinejs';

const THEME_KEY = 'theme';
const media = window.matchMedia('(prefers-color-scheme: dark)');

const readTheme = () => {
    try {
        return localStorage.getItem(THEME_KEY) || 'system';
    } catch {
        return 'system';
    }
};

const resolveDark = (theme) => theme === 'dark' || (theme === 'system' && media.matches);

const applyTheme = (theme) => {
    document.documentElement.classList.toggle('dark', resolveDark(theme));
    document.documentElement.dataset.theme = theme;
};

const initialTheme = document.documentElement.dataset.theme || readTheme();
applyTheme(initialTheme);

media.addEventListener('change', () => {
    if (readTheme() === 'system') {
        applyTheme('system');
    }
});

Alpine.store('theme', {
    current: initialTheme,

    set(theme) {
        this.current = theme;

        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch {
            // Storage may be unavailable (e.g. private browsing); theme still applies.
        }

        applyTheme(theme);
    },

    get isDark() {
        return resolveDark(this.current);
    },
});

// Dialog konfirmasi: form ber-atribut data-confirm tampil dialog sistem, bukan confirm() bawaan peramban.
Alpine.store('confirm', {
    open: false,
    message: '',
    form: null,

    ask(form) {
        this.message = form.dataset.confirm;
        this.form = form;
        this.open = true;
    },

    accept() {
        const form = this.form;
        this.open = false;
        this.form = null;
        form?.removeAttribute('data-confirm');
        form?.requestSubmit();
    },
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement && form.dataset.confirm) {
        event.preventDefault();
        Alpine.store('confirm').ask(form);
    }
});

// Cegah kirim ganda: tombol kirim dikunci sebentar. Form unduhan dilewati agar tombol tidak macet.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.action.includes('/download')) {
        return;
    }

    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        setTimeout(() => {
            button.disabled = true;
            button.classList.add('opacity-60');
        }, 0);
        setTimeout(() => {
            button.disabled = false;
            button.classList.remove('opacity-60');
        }, 8000);
    });
});

// Form ber-atribut data-track: tombol simpan baru aktif setelah ada perubahan.
document.querySelectorAll('form[data-track]').forEach((form) => {
    const buttons = form.querySelectorAll('button[type="submit"]');
    const set = (disabled) => buttons.forEach((button) => {
        button.disabled = disabled;
        button.classList.toggle('opacity-60', disabled);
    });

    set(true);
    ['input', 'change'].forEach((type) => form.addEventListener(type, () => set(false)));
});

// Halaman dengan data-auto-refresh dimuat ulang berkala (mis. cadangan yang masih diproses).
const refresh = document.querySelector('[data-auto-refresh]');

if (refresh) {
    setTimeout(() => window.location.reload(), Number(refresh.dataset.autoRefresh) * 1000);
}

const loaders = {
    chart: () => import('./ui/chart'),
    'date-picker': () => import('./ui/date-picker'),
    dropzone: () => import('./ui/dropzone'),
    select: () => import('./ui/select'),
    sortable: () => import('./ui/sortable'),
};

const bootUi = (root = document) => {
    root.querySelectorAll('[data-ui]').forEach((el) => {
        if (el.dataset.uiReady) {
            return;
        }

        const load = loaders[el.dataset.ui];

        if (!load) {
            return;
        }

        el.dataset.uiReady = 'true';

        load()
            .then((module) => module.default(el))
            .catch(() => {
                delete el.dataset.uiReady;
            });
    });
};

document.addEventListener('DOMContentLoaded', () => bootUi());

window.Alpine = Alpine;
window.AppUi = { boot: bootUi };

// Isi data-label tiap sel dari judul kolom agar tabel bisa tampil sebagai kartu di layar kecil.
document.querySelectorAll('table.responsive-table').forEach((table) => {
    const labels = [...table.querySelectorAll('thead th')].map((th) => (th.textContent.trim().toLowerCase() === 'aksi' ? '' : th.textContent.trim()));

    table.querySelectorAll('tbody tr').forEach((row) => {
        [...row.children].forEach((cell, index) => {
            if (!cell.hasAttribute('data-label')) {
                cell.dataset.label = labels[index] ?? '';
            }
        });
    });
});

// Angka ringkasan naik singkat dari 0; nilai akhir tetap ada di HTML bagi yang menonaktifkan animasi.
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = Number(el.dataset.count);
        const start = performance.now();
        const format = new Intl.NumberFormat('id-ID');

        const tick = (now) => {
            const progress = Math.min((now - start) / 700, 1);
            el.textContent = format.format(Math.round(target * (1 - (1 - progress) ** 3)));

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    });
}

Alpine.start();

// PWA: service worker hanya meng-cache aset statis dan menyediakan halaman offline.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
