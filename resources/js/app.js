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

function initUi(root = document) {
    animateCounters(root);
}

document.addEventListener('DOMContentLoaded', () => initUi());
document.addEventListener('livewire:navigated', () => initUi());
document.addEventListener('livewire:init', () => {
    if (window.Livewire) {
        window.Livewire.hook('morph.updated', ({ el }) => {
            if (el?.isConnected) {
                animateCounters(el);
            }
        });
    }
});
