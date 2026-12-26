// Alpine components. The CSP build of Alpine cannot evaluate code written in HTML
// attributes, so behaviour lives here and the markup only names it (x-data="dropdown",
// @click="toggle").
export function registerComponents(Alpine) {
    Alpine.data('dropdown', () => ({
        open: false,
        toggle() { this.open = !this.open; },
        close() { this.open = false; },
    }));

    Alpine.data('navigation', () => ({
        profileOpen: false,
        toggleProfile() { this.profileOpen = !this.profileOpen; },
        closeProfile() { this.profileOpen = false; },
    }));

    // Phone "Menu" sheet. Locks page scrolling while open.
    Alpine.data('mobileMenu', () => ({
        open: false,
        init() {
            this.$watch('open', (value) => document.body.classList.toggle('overflow-hidden', value));
        },
        toggle() { this.open = !this.open; },
        close() { this.open = false; },
    }));

    // "Saved." messages that fade out after two seconds.
    Alpine.data('flash', () => ({
        show: true,
        init() { setTimeout(() => { this.show = false; }, 2000); },
    }));

    // Success message after an action; disappears after five seconds.
    Alpine.data('toast', () => ({
        show: true,
        init() { setTimeout(() => { this.show = false; }, 5000); },
        close() { this.show = false; },
    }));

    // A button that opens the modal named in its data-modal attribute.
    Alpine.data('modalTrigger', () => ({
        open() { this.$dispatch('open-modal', this.$el.dataset.modal); },
    }));

    Alpine.data('modal', () => ({
        show: false,
        name: '',
        focusable: false,
        init() {
            this.name = this.$el.dataset.modalName;
            this.focusable = this.$el.dataset.modalFocusable === 'true';
            this.show = this.$el.dataset.modalShow === 'true';
            this.$watch('show', (value) => {
                document.body.classList.toggle('overflow-y-hidden', value);
                if (value && this.focusable) {
                    setTimeout(() => this.firstFocusable()?.focus(), 100);
                }
            });
        },
        openFor(event) { if (event.detail === this.name) this.show = true; },
        closeFor(event) { if (event.detail === this.name) this.show = false; },
        close() { this.show = false; },
        focusables() {
            const selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
            return [...this.$root.querySelectorAll(selector)].filter((el) => !el.hasAttribute('disabled'));
        },
        firstFocusable() { return this.focusables()[0]; },
        lastFocusable() { return this.focusables().slice(-1)[0]; },
        focusNext(event) {
            if (event.shiftKey) return;
            const items = this.focusables();
            const next = items[(items.indexOf(document.activeElement) + 1) % (items.length + 1)];
            (next || this.firstFocusable())?.focus();
        },
        focusPrevious() {
            const items = this.focusables();
            const previous = items[Math.max(0, items.indexOf(document.activeElement)) - 1];
            (previous || this.lastFocusable())?.focus();
        },
    }));
}
