import './bootstrap';

import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import Dropzone from 'dropzone';
import flatpickr from 'flatpickr';
import Sortable from 'sortablejs';
import TomSelect from 'tom-select';

import 'dropzone/dist/dropzone.css';
import 'flatpickr/dist/flatpickr.min.css';
import 'tom-select/dist/css/tom-select.css';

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

const initialTheme = readTheme();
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

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
window.Dropzone = Dropzone;
window.Sortable = Sortable;
window.TomSelect = TomSelect;
window.flatpickr = flatpickr;

Alpine.start();
