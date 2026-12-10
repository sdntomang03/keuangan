import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse'

Alpine.plugin(collapse)
window.Alpine = Alpine;

const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');

function updateThemeToggle(button, isDark) {
    button.setAttribute('aria-pressed', String(isDark));
    button.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    button.setAttribute('title', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    button.querySelector('[data-theme-toggle-label]').textContent = isDark ? 'Mode terang' : 'Mode gelap';
    button.querySelector('[data-theme-icon="dark"]').classList.toggle('hidden', isDark);
    button.querySelector('[data-theme-icon="light"]').classList.toggle('hidden', !isDark);
}

themeToggleButtons.forEach((button) => {
    updateThemeToggle(button, document.documentElement.classList.contains('dark'));

    button.addEventListener('click', () => {
        const isDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', isDark);

        try {
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        } catch (error) {
            console.error('Preferensi tema tidak dapat disimpan di browser.', error);
        }

        themeToggleButtons.forEach((toggle) => updateThemeToggle(toggle, isDark));
    });
});

window.bkuDescriptions = {
    dibayar({ uraian, sekolah, rekanan }) {
        return `Dibayar ${uraian || ''} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    diterima({ pajak, uraian, sekolah, rekanan }) {
        return `Diterima ${pajak || 'Pajak'} ${uraian || ''} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    disetor({ pajak, uraian }) {
        return `Disetor ${pajak || 'Pajak'} atas SPJ Belanja ${uraian || ''}`;
    },
};

Alpine.start();
