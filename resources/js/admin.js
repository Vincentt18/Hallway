const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.querySelectorAll('[data-admin-count]').forEach((element) => {
    const target = Number(element.dataset.count || 0);
    if (reducedMotion) {
        element.textContent = target;
        return;
    }
    const duration = 600;
    const started = performance.now();
    const tick = (now) => {
        const progress = Math.min(1, (now - started) / duration);
        element.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3)));
        if (progress < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
});
