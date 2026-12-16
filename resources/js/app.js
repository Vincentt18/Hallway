import './bootstrap';

import Alpine from 'alpinejs';
import './animations';
import './feed';
import './friends';
import './notifications';
import './chat';
import './groups';
import './events';
import './polls';
import './admin';
import './reports';

window.Alpine = Alpine;

const savedTheme = localStorage.getItem('schoolconnect-theme');
if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.documentElement.classList.add('dark');
}

document.querySelectorAll('[data-dark-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('schoolconnect-theme', isDark ? 'dark' : 'light');
    });
});

Alpine.start();
