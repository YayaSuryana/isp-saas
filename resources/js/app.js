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

/**
 * A select with data-isp-filter-by="<id of another select>" only offers the
 * options whose data-branch matches that select (area per branch). The
 * server validates the pair again; this only saves a wrong pick.
 */
document.querySelectorAll('select[data-isp-filter-by]').forEach((select) => {
    const source = document.getElementById(select.dataset.ispFilterBy);

    if (!source) {
        return;
    }

    const apply = () => {
        select.querySelectorAll('option[data-branch]').forEach((option) => {
            const visible = source.value !== '' && option.dataset.branch === source.value;

            option.hidden = !visible;
            option.disabled = !visible;

            if (!visible && option.selected) {
                select.value = '';
            }
        });
    };

    source.addEventListener('change', apply);
    apply();
});

/**
 * A filter select with data-isp-autosubmit sends its form on change, so a
 * table filter needs no extra button (a <noscript> button covers no-JS).
 */
document.querySelectorAll('select[data-isp-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.submit());
});
