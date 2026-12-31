import Chart from 'chart.js/auto';

const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

const formatNumber = (value, decimals) =>
    Number(value).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

function animateCounters(root = document) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    root.querySelectorAll('[data-count-to]:not([data-counted])').forEach((el) => {
        el.dataset.counted = '1';

        const to = Number.parseFloat(el.dataset.countTo ?? '0') || 0;
        const decimals = Number.parseInt(el.dataset.countDecimals ?? '0', 10) || 0;
        const prefix = el.dataset.countPrefix ?? '';
        const suffix = el.dataset.countSuffix ?? '';
        const duration = Number.parseInt(el.dataset.countDuration ?? '1100', 10) || 1100;

        const paint = (value) => {
            el.textContent = prefix + formatNumber(value, decimals) + suffix;
        };

        if (reduced || document.hidden) {
            paint(to);
            return;
        }

        paint(0);
        let startedAt = null;

        const step = (timestamp) => {
            if (startedAt === null) {
                startedAt = timestamp;
            }

            const progress = Math.min((timestamp - startedAt) / duration, 1);
            paint(to * easeOutCubic(progress));

            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                paint(to);
            }
        };

        window.requestAnimationFrame(step);
    });
}

function buildDonut(el) {
    const canvas = el.querySelector('canvas');
    if (!canvas) {
        return null;
    }

    const completed = Number.parseInt(el.dataset.completed ?? '0', 10) || 0;
    const remaining = Number.parseInt(el.dataset.remaining ?? '0', 10) || 0;
    const total = completed + remaining;
    const hasData = total > 0;
    const color = el.dataset.color || '#5a8b7a';
    const track = '#e4eee9';
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    return new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: hasData ? ['منجز', 'متبقي'] : ['لا توجد طلبات'],
            datasets: [
                {
                    data: hasData ? [completed, remaining] : [1],
                    backgroundColor: hasData ? [color, track] : [track],
                    hoverBackgroundColor: hasData ? [color, '#d2e2d9'] : [track],
                    borderWidth: 0,
                    hoverOffset: hasData ? 6 : 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '76%',
            animation: reduced
                ? false
                : { animateRotate: true, animateScale: false, duration: 900, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: hasData,
                    rtl: true,
                    backgroundColor: '#16251f',
                    padding: 10,
                    cornerRadius: 10,
                    displayColors: false,
                    callbacks: {
                        label: (ctx) => {
                            const value = Number(ctx.raw) || 0;
                            const pct = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                            return `${ctx.label}: ${value.toLocaleString('en-US')} (${pct}%)`;
                        },
                    },
                },
            },
        },
    });
}

function refreshCompletionCharts(root = document) {
    const targets = [];

    if (root.matches?.('[data-donut]')) {
        targets.push(root);
    }
    root.querySelectorAll?.('[data-donut]').forEach((el) => targets.push(el));

    targets.forEach((el) => {
        const canvas = el.querySelector('canvas');
        if (!canvas) {
            return;
        }

        const signature = `${el.dataset.completed}|${el.dataset.remaining}|${el.dataset.color}`;
        if (el._donutChart && el._donutChart.canvas === canvas && el.dataset.donutSignature === signature) {
            return;
        }

        el._donutChart?.destroy();
        el._donutChart = buildDonut(el);
        el.dataset.donutSignature = signature;
    });
}

function destroyCompletionCharts() {
    document.querySelectorAll('[data-donut]').forEach((el) => {
        el._donutChart?.destroy();
        el._donutChart = null;
    });
}

function initUi(root = document) {
    animateCounters(root);
    refreshCompletionCharts(root);
}

document.addEventListener('DOMContentLoaded', () => initUi());
document.addEventListener('livewire:navigated', () => initUi());
document.addEventListener('livewire:navigating', () => destroyCompletionCharts());
document.addEventListener('livewire:init', () => {
    if (window.Livewire) {
        window.Livewire.hook('morph.updated', ({ el }) => {
            if (el?.isConnected) {
                animateCounters(el);
                refreshCompletionCharts(el);
            }
        });
    }
});
