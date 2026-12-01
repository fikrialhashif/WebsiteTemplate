import ApexCharts from 'apexcharts';

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const isDark = () => document.documentElement.classList.contains('dark');

export default function initChart(el) {
    const options = JSON.parse(el.dataset.options || '{}');

    options.chart = {
        ...options.chart,
        theme: { mode: isDark() ? 'dark' : 'light' },
        fontFamily: 'inherit',
    };

    options.colors = options.colors ?? [token('--primary')];

    if (options.grid) {
        options.grid.borderColor = options.grid.borderColor ?? token('--border');
    }

    const chart = new ApexCharts(el, options);
    chart.render();

    new MutationObserver(() => {
        chart.updateOptions({
            theme: { mode: isDark() ? 'dark' : 'light' },
            colors: [token('--primary')],
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
}
