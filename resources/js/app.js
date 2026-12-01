import $ from 'jquery';
import 'popper.js';
import 'bootstrap';

window.$ = window.jQuery = $;

/**
 * Off-canvas sidebar below the lg breakpoint: toggle button, backdrop click
 * and Escape close it, and focus returns to the toggle button.
 */
const app = document.querySelector('.isp-app');
const toggle = document.querySelector('[data-isp-sidebar-toggle]');

if (app && toggle) {
    const sidebar = document.getElementById(toggle.getAttribute('aria-controls'));

    const setOpen = (open) => {
        app.classList.toggle('is-sidebar-open', open);
        toggle.setAttribute('aria-expanded', String(open));

        if (open) {
            sidebar.querySelector('a')?.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(!app.classList.contains('is-sidebar-open')));

    document.querySelector('[data-isp-sidebar-close]')?.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && app.classList.contains('is-sidebar-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
}
