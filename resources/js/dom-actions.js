// Small page behaviours declared with data attributes instead of inline onclick/onsubmit
// handlers, which the Content-Security-Policy blocks.

// <form data-confirm="Delete this post?">: ask before submitting.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

// <select data-autosubmit>: submit the form as soon as the choice changes.
document.addEventListener('change', (event) => {
    if (event.target.matches?.('select[data-autosubmit]')) {
        event.target.form?.submit();
    }
});

document.addEventListener('click', (event) => {
    // <button data-scroll-to="selector">: scroll that element into view.
    const scroll = event.target.closest?.('[data-scroll-to]');
    if (scroll) {
        document.querySelector(scroll.dataset.scrollTo)?.scrollIntoView({ behavior: 'smooth' });
    }

    // <button data-toggle-target="selector">: show or hide that element.
    const toggle = event.target.closest?.('[data-toggle-target]');
    if (toggle) {
        document.querySelector(toggle.dataset.toggleTarget)?.classList.toggle('hidden');
    }
});
