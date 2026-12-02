import ApexCharts from 'apexcharts';

const isDark = () => document.documentElement.classList.contains('dark');

// Apex membutuhkan warna hex/rgb; token tema bisa berupa oklch(), jadi dikonversi lewat canvas.
const toHex = (cssColor) => {
    const context = document.createElement('canvas').getContext('2d');
    context.fillStyle = '#000';
    context.fillStyle = cssColor;
    context.fillRect(0, 0, 1, 1);
    const [r, g, b] = context.getImageData(0, 0, 1, 1).data;

    return `#${[r, g, b].map((channel) => channel.toString(16).padStart(2, '0')).join('')}`;
};

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const resolveColors = (tokens) => tokens.map((name) => toHex(token(name)));

export default function initChart(el) {
    const options = JSON.parse(el.dataset.options || '{}');
    const tokens = options.colorTokens ?? ['--primary'];
    delete options.colorTokens;

    options.chart = {
        ...options.chart,
        height: '100%',
        background: 'transparent',
        theme: { mode: isDark() ? 'dark' : 'light' },
        fontFamily: 'inherit',
    };

    if (options.xaxis) {
        options.xaxis.labels = { rotate: 0, hideOverlappingLabels: true, ...options.xaxis.labels };
    }

    options.theme = { mode: isDark() ? 'dark' : 'light' };
    options.colors = options.colors ?? resolveColors(tokens);
    options.grid = { ...options.grid, borderColor: toHex(token('--border')) };

    const chart = new ApexCharts(el, options);
    chart.render();

    new MutationObserver(() => {
        chart.updateOptions({
            theme: { mode: isDark() ? 'dark' : 'light' },
            colors: resolveColors(tokens),
            grid: { borderColor: toHex(token('--border')) },
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
}
