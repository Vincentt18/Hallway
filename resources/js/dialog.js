// The app's own dialogs and toasts, used instead of the browser's window.confirm, alert and
// prompt, which look out of place and can't be styled. Built on <dialog>, so focus stays
// inside while it's open, Escape closes it and screen readers announce it as a dialog. Text is
// always set with textContent, never as HTML.
//
//   if (await confirmDialog({ title: 'Delete this post?', confirmLabel: 'Delete', danger: true })) …
//   await alertDialog({ title: 'That picture is too big', message: 'Please choose one under 2 MB.' });
//   const text = await promptDialog({ title: 'Edit post', label: 'Post', value: body, multiline: true });
//   showToast('Report sent.');  showToast(error.message, 'error');

const ICONS = {
    danger: '<path d="M12 8v5M12 17h.01"/><path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    question: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.1M12 17h.01"/>',
    flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
    success: '<path d="M5 12l5 5L20 7"/>',
    edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
};
const TONES = {
    danger: 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
    info: 'bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300',
    question: 'bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300',
    flag: 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    edit: 'bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300',
};
const INPUT = 'mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';

let counter = 0;

function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;
    return node;
}

function icon(name, className) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', className);
    svg.innerHTML = ICONS[name] || ICONS.info;
    return svg;
}

/**
 * Opens a dialog and resolves when it closes: with the form's values if the main button was
 * pressed, or null if it was cancelled (Cancel, Escape or a click outside).
 */
function openDialog({ title, message = '', tone = 'question', confirmLabel = 'OK', cancelLabel = 'Cancel', danger = false, body = null, focus = 'confirm' }) {
    const id = `app-dialog-${++counter}`;
    const dialog = el('dialog', 'm-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm dark:bg-slate-900 dark:text-slate-100');
    dialog.setAttribute('aria-labelledby', `${id}-title`);
    dialog.dataset.appDialog = '';

    const form = el('form', 'p-6');
    form.method = 'dialog';

    const header = el('div', 'flex items-start gap-4');
    const badge = el('span', `grid h-11 w-11 shrink-0 place-items-center rounded-full ${TONES[danger ? 'danger' : tone] || TONES.info}`);
    badge.append(icon(danger ? 'danger' : tone, 'h-5 w-5'));
    const text = el('div', 'min-w-0 flex-1 pt-1');
    const heading = el('h2', 'text-lg font-bold leading-snug', title);
    heading.id = `${id}-title`;
    text.append(heading);
    if (message) {
        const paragraph = el('p', 'mt-1.5 text-sm text-slate-600 dark:text-slate-300', message);
        paragraph.id = `${id}-message`;
        dialog.setAttribute('aria-describedby', paragraph.id);
        text.append(paragraph);
    }
    header.append(badge, text);
    form.append(header);
    if (body) form.append(body);

    const actions = el('div', 'mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end');
    let cancel = null;
    if (cancelLabel) {
        cancel = el('button', 'rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800', cancelLabel);
        cancel.type = 'submit';
        cancel.value = 'cancel';
        cancel.formNoValidate = true;
        actions.append(cancel);
    }
    const confirm = el('button', `rounded-xl px-5 py-2.5 text-sm font-bold text-white ${danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-primary-500 hover:bg-primary-600'}`, confirmLabel);
    confirm.type = 'submit';
    confirm.value = 'confirm';
    confirm.dataset.dialogConfirm = '';
    actions.append(confirm);
    form.append(actions);
    dialog.append(form);

    // A click on the dimmed area around the box (the dialog element itself) cancels.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close('cancel');
    });

    document.body.append(dialog);
    const previous = document.activeElement;
    dialog.showModal();
    // Destructive choices start on Cancel, so a stray Enter doesn't delete anything.
    const first = focus === 'field' ? form.querySelector('input:not([type="hidden"]), textarea, select') : (danger && cancel ? cancel : confirm);
    first?.focus();

    return new Promise((resolve) => {
        dialog.addEventListener('close', () => {
            const confirmed = dialog.returnValue === 'confirm';
            const values = confirmed ? Object.fromEntries(new FormData(form)) : null;
            dialog.remove();
            if (previous instanceof HTMLElement) previous.focus();
            resolve(values);
        }, { once: true });
    });
}

/** Resolves true if the person confirms, false otherwise. */
export async function confirmDialog({ title, message = '', confirmLabel = 'Confirm', cancelLabel = 'Cancel', danger = false }) {
    return (await openDialog({ title, message, confirmLabel, cancelLabel, danger, tone: 'question' })) !== null;
}

/** A notice with a single button. Resolves when it's closed. */
export async function alertDialog({ title, message = '', confirmLabel = 'OK', tone = 'info' }) {
    await openDialog({ title, message, confirmLabel, cancelLabel: null, tone });
}

/** Asks for one piece of text. Resolves with it (trimmed), or null if cancelled. */
export async function promptDialog({ title, message = '', label, value = '', placeholder = '', multiline = false, required = true, maxLength = null, confirmLabel = 'Save' }) {
    const field = el('div', 'mt-5');
    const labelEl = el('label', 'block text-sm font-semibold text-slate-700 dark:text-slate-200', label);
    labelEl.htmlFor = `app-dialog-field-${counter + 1}`;
    const input = el(multiline ? 'textarea' : 'input', INPUT);
    input.id = labelEl.htmlFor;
    input.name = 'value';
    input.value = value;
    input.placeholder = placeholder;
    input.required = required;
    if (maxLength) input.maxLength = maxLength;
    if (multiline) input.rows = 5;
    field.append(labelEl, input);

    const result = await openDialog({ title, message, confirmLabel, body: field, focus: 'field', tone: 'edit' });
    return result === null ? null : String(result.value ?? '').trim();
}

const REPORT_REASONS = [
    'Bullying or harassment',
    'Hate speech or threats',
    'Inappropriate or explicit content',
    'Spam or scam',
    'Pretending to be someone else',
    'Something else',
];

/** The report form: a reason to choose and optional details. Resolves with both, or null. */
export async function reportDialog(what = 'this') {
    const body = el('div', 'mt-5 space-y-4');
    const fieldset = el('fieldset');
    fieldset.append(el('legend', 'text-sm font-semibold text-slate-700 dark:text-slate-200', 'What is wrong with it?'));
    const options = el('div', 'mt-2 space-y-1.5');
    REPORT_REASONS.forEach((reason, index) => {
        const option = el('label', 'flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm hover:bg-slate-50 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 dark:border-slate-700 dark:hover:bg-slate-800 dark:has-[:checked]:bg-primary-500/15');
        const radio = el('input', 'text-primary-500 focus:ring-primary-500 dark:bg-slate-800');
        radio.type = 'radio';
        radio.name = 'reason';
        radio.value = reason;
        radio.required = true;
        if (index === 0) radio.id = `app-dialog-reason-${counter + 1}`;
        option.append(radio, document.createTextNode(reason));
        options.append(option);
    });
    fieldset.append(options);

    const details = el('div');
    const label = el('label', 'block text-sm font-semibold text-slate-700 dark:text-slate-200');
    label.htmlFor = `app-dialog-details-${counter + 1}`;
    label.append('Anything else we should know? ', el('span', 'font-normal text-slate-500 dark:text-slate-400', '(optional)'));
    const textarea = el('textarea', INPUT);
    textarea.id = label.htmlFor;
    textarea.name = 'details';
    textarea.rows = 3;
    textarea.maxLength = 3000;
    details.append(label, textarea);
    body.append(fieldset, details);

    return openDialog({
        title: `Report ${what}`,
        message: 'Reports are private. A school administrator will look at it; the person isn\'t told who reported them.',
        tone: 'flag',
        confirmLabel: 'Send report',
        body,
        focus: 'field',
    });
}

/** A short message in the corner that goes away by itself, like the one shown after a reload. */
export function showToast(message, tone = 'success') {
    document.querySelector('[data-js-toast]')?.remove();
    const toast = el('div', 'fixed inset-x-3 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-[60] mx-auto flex max-w-md items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm text-white shadow-xl lg:bottom-6 lg:left-auto lg:right-6 lg:mx-0 dark:bg-white dark:text-slate-900');
    toast.dataset.jsToast = '';
    toast.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    const badge = el('span', `grid h-6 w-6 shrink-0 place-items-center rounded-full text-white ${tone === 'error' ? 'bg-rose-500' : 'bg-emerald-500'}`);
    badge.append(icon(tone === 'error' ? 'info' : 'success', 'h-4 w-4'));
    const close = el('button', 'text-slate-300 hover:text-white dark:text-slate-500 dark:hover:text-slate-900', '×');
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss');
    close.addEventListener('click', () => toast.remove());
    toast.append(badge, el('span', 'flex-1', message), close);
    document.body.append(toast);
    setTimeout(() => toast.remove(), tone === 'error' ? 7000 : 5000);
}
