@props([
    'type' => 'bar',      // bar, line, hbar
    'labels' => [],
    'series' => [],       // [['name' => 'Billed', 'data' => [...], 'slot' => 1], ...]  slot = palette position, fixed per meaning
    'format' => 'number', // money (values in cents), percent, number, days
    'height' => 240,
    'max' => null,
])
{{--
    One chart. Chart.js from cdnjs, drawn in the browser. Colours are the validated reference palette
    (dataviz skill), stepped separately for light and dark, and redrawn when the theme toggles.
    Each series keeps its slot wherever it appears, so "Collected" is always the same colour.
--}}
@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        window.rdCharts = window.rdCharts || {
            palette: {
                light: ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'],
                dark:  ['#338ced', '#e76624', '#00a888', '#d28e05', '#e24d8b', '#0aac23', '#9887ef', '#eb6263'],
            },
            fmt(v, format) {
                if (v === null || v === undefined) return '—';
                if (format === 'money') return 'KES ' + Math.round(v / 100).toLocaleString('en-KE');
                if (format === 'percent') return v + '%';
                if (format === 'days') return v + ' days';
                return Number(v).toLocaleString('en-KE');
            },
            short(v, format) {
                if (format === 'money') { const k = v / 100; return k >= 1e6 ? (k / 1e6).toFixed(1) + 'M' : k >= 1e3 ? Math.round(k / 1e3) + 'K' : Math.round(k); }
                if (format === 'percent') return v + '%';
                return v;
            },
            all: [],
            draw(el) {
                const cfg = JSON.parse(el.dataset.chart);
                const dark = document.documentElement.classList.contains('dark');
                const pal = this.palette[dark ? 'dark' : 'light'];
                const ink = dark ? '#9c9c9c' : '#666666', grid = dark ? 'rgba(255,255,255,.07)' : 'rgba(0,0,0,.06)';
                const surface = dark ? '#18181b' : '#ffffff';
                const horizontal = cfg.type === 'hbar';
                const line = cfg.type === 'line';

                if (el._chart) el._chart.destroy();
                el._chart = new Chart(el.querySelector('canvas'), {
                    type: line ? 'line' : 'bar',
                    data: {
                        labels: cfg.labels,
                        datasets: cfg.series.map(s => {
                            const c = pal[(s.slot || 1) - 1];
                            return line
                                ? { label: s.name, data: s.data, borderColor: c, backgroundColor: c, borderWidth: 2, pointRadius: 3, pointHoverRadius: 5,
                                    pointBorderColor: surface, pointBorderWidth: 2, tension: 0.25, spanGaps: true }
                                : { label: s.name, data: s.data, backgroundColor: c, borderRadius: 4, borderSkipped: 'start',
                                    borderColor: surface, borderWidth: { top: 0, bottom: 0, left: 1, right: 1 }, maxBarThickness: 28 };
                        }),
                    },
                    options: {
                        indexAxis: horizontal ? 'y' : 'x',
                        maintainAspectRatio: false, animation: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: cfg.series.length > 1, position: 'top', align: 'start',
                                labels: { color: ink, boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'rectRounded' } },
                            tooltip: { callbacks: { label: (c) => ' ' + c.dataset.label + ': ' + this.fmt(c.raw, cfg.format) } },
                        },
                        scales: {
                            [horizontal ? 'y' : 'x']: { grid: { display: false }, ticks: { color: ink }, border: { color: grid } },
                            [horizontal ? 'x' : 'y']: { beginAtZero: true, max: cfg.max ?? undefined, grid: { color: grid }, border: { display: false },
                                ticks: { color: ink, maxTicksLimit: 5, callback: (v) => this.short(v, cfg.format) } },
                        },
                    },
                });
            },
            init() {
                document.querySelectorAll('[data-chart]').forEach(el => { this.draw(el); this.all.push(el); });
                new MutationObserver(() => this.all.forEach(el => this.draw(el)))
                    .observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            },
        };
        document.addEventListener('DOMContentLoaded', () => window.Chart && window.rdCharts.init());
    </script>
@endonce
<div {{ $attributes->merge(['class' => 'relative']) }} style="height: {{ $height }}px"
     data-chart="{{ json_encode(['type' => $type, 'labels' => array_values($labels), 'series' => $series, 'format' => $format, 'max' => $max]) }}">
    <canvas role="img" aria-label="{{ collect($series)->pluck('name')->implode(', ') }} chart"></canvas>
</div>
