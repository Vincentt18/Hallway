// Keeps what you were writing in the post boxes and chat if the page is refreshed, the
// connection drops or the page times out. <textarea data-draft="name">: saved in this browser
// as you type, for this account only, and put back when the page opens again with the box
// empty. Dropped once the server confirms it was saved (<meta name="cleared-draft">, or
// clearDraft() after a chat message is sent), after a week, and when you log out.

const PREFIX = 'hallway:draft:';
const MAX_AGE_MS = 7 * 24 * 60 * 60 * 1000;
const scope = document.querySelector('meta[name="draft-scope"]')?.content || '';

const keyFor = (name) => `${PREFIX}${scope}:${name}`;

function storage() {
    try {
        return window.localStorage;
    } catch {
        return null; // Private browsing or storage turned off: no drafts, nothing breaks.
    }
}

function read(name) {
    try {
        const saved = JSON.parse(storage()?.getItem(keyFor(name)) || 'null');
        if (!saved || typeof saved.text !== 'string' || Date.now() - saved.at > MAX_AGE_MS) return null;
        return saved.text;
    } catch {
        return null;
    }
}

function write(name, text) {
    try {
        if (text.trim() === '') storage()?.removeItem(keyFor(name));
        else storage()?.setItem(keyFor(name), JSON.stringify({ text, at: Date.now() }));
    } catch {
        // Storage full: keep going without saving.
    }
}

export function clearDraft(name) {
    try {
        storage()?.removeItem(keyFor(name));
    } catch {
        // Nothing to clear.
    }
    document.querySelectorAll(`[data-draft-note="${name}"]`).forEach((note) => note.remove());
}

function clearAll() {
    const store = storage();
    if (!store) return;
    Object.keys(store).filter((key) => key.startsWith(PREFIX)).forEach((key) => store.removeItem(key));
}

function showNote(field, name) {
    const note = document.createElement('p');
    note.dataset.draftNote = name;
    note.className = 'mt-1 text-xs text-slate-500 dark:text-slate-400';
    note.append('Your unsent draft was kept. ');
    const discard = document.createElement('button');
    discard.type = 'button';
    discard.className = 'font-semibold text-primary-700 hover:underline dark:text-primary-300';
    discard.textContent = 'Discard it';
    discard.addEventListener('click', () => {
        field.value = '';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        clearDraft(name);
        field.focus();
    });
    note.append(discard);
    // In a row (avatar beside the box), put the note under the row, lined up with the box.
    const row = field.parentElement;
    const style = row ? window.getComputedStyle(row) : null;
    if (row && style.display === 'flex' && !style.flexDirection.startsWith('column')) {
        note.style.marginLeft = `${field.getBoundingClientRect().left - row.getBoundingClientRect().left}px`;
        row.insertAdjacentElement('afterend', note);
    } else {
        field.insertAdjacentElement('afterend', note);
    }
}

if (scope) {
    const saved = document.querySelector('meta[name="cleared-draft"]')?.content;
    if (saved) clearDraft(saved);

    document.querySelectorAll('textarea[data-draft]').forEach((field) => {
        const name = field.dataset.draft;
        const text = read(name);
        // A box the server filled in again (a form with a mistake) keeps what it shows.
        if (text && field.value.trim() === '') {
            field.value = text;
            field.dispatchEvent(new Event('input', { bubbles: true }));
            // Where a note would crowd the layout (the chat bar), the text alone is enough.
            if (!('draftQuiet' in field.dataset)) showNote(field, name);
        }

        let timer;
        field.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => write(name, field.value), 300);
        });
    });
}

// Someone else may use this browser next.
document.addEventListener('submit', (event) => {
    if (event.target.matches?.('form[action$="/logout"]')) clearAll();
});
