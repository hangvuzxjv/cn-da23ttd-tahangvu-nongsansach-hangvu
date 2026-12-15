(() => {
    'use strict';

    const counters = Array.from(document.querySelectorAll('[data-home-stat-counter]'));
    if (counters.length === 0 || typeof window.matchMedia !== 'function') {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reducedMotion.matches || typeof IntersectionObserver !== 'function') {
        return;
    }

    const formatter = new Intl.NumberFormat('vi-VN');
    const targets = new Map();
    const animationFrames = new Map();
    const duration = 1100;

    counters.forEach((counter) => {
        const target = Number(counter.dataset.homeStatTarget);
        if (!Number.isSafeInteger(target) || target < 0) {
            console.error('Homepage statistic counter requires a non-negative integer.');
            return;
        }

        targets.set(counter, target);
        counter.textContent = formatter.format(0);
    });

    const animateCount = (counter, target) => {
        const startTime = performance.now();
        const update = (timestamp) => {
            const progress = Math.min((timestamp - startTime) / duration, 1);
            const easedProgress = 1 - Math.pow(1 - progress, 3);
            counter.textContent = formatter.format(Math.round(target * easedProgress));

            if (progress < 1) {
                animationFrames.set(counter, requestAnimationFrame(update));
            } else {
                animationFrames.delete(counter);
            }
        };

        animationFrames.set(counter, requestAnimationFrame(update));
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.unobserve(entry.target);
            const target = targets.get(entry.target);
            if (target > 0) {
                animateCount(entry.target, target);
            }
        });
    }, { threshold: 0.35 });

    targets.forEach((target, counter) => {
        if (target > 0) {
            observer.observe(counter);
        }
    });

    const finalizeCountsForReducedMotion = (event) => {
        if (!event.matches) {
            return;
        }

        observer.disconnect();
        animationFrames.forEach((frame) => cancelAnimationFrame(frame));
        animationFrames.clear();
        targets.forEach((target, counter) => {
            counter.textContent = formatter.format(target);
        });
    };

    if (typeof reducedMotion.addEventListener === 'function') {
        reducedMotion.addEventListener('change', finalizeCountsForReducedMotion);
    } else {
        reducedMotion.addListener(finalizeCountsForReducedMotion);
    }
})();
