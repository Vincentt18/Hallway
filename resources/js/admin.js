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

window.addEventListener('DOMContentLoaded', () => {
    const canvas = document.querySelector('#users-chart');
    if (!canvas || !window.adminChartData) return;
    const data = window.adminChartData;
    const context = canvas.getContext('2d');
    const width = canvas.width = canvas.clientWidth;
    const height = canvas.height = canvas.clientHeight;
    const counts = data.counts.map(Number);
    const max = Math.max(1, ...counts);
    context.clearRect(0, 0, width, height);
    context.strokeStyle = '#4F46E5';
    context.lineWidth = 3;
    context.beginPath();
    counts.forEach((count, index) => {
        const x = counts.length <= 1 ? width / 2 : (index / (counts.length - 1)) * width;
        const y = height - (count / max) * (height - 20) - 10;
        index ? context.lineTo(x, y) : context.moveTo(x, y);
    });
    context.stroke();
});
