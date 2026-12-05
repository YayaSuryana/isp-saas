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
 * options whose data-parent (or data-branch) matches that select: area per
 * branch, PPP profile per router. The
 * server validates the pair again; this only saves a wrong pick.
 */
document.querySelectorAll('select[data-isp-filter-by]').forEach((select) => {
    const source = document.getElementById(select.dataset.ispFilterBy);

    if (!source) {
        return;
    }

    const apply = () => {
        select.querySelectorAll('option[data-branch], option[data-parent]').forEach((option) => {
            const parent = option.dataset.parent ?? option.dataset.branch;
            const visible = source.value !== '' && parent === source.value;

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

/**
 * Modals marked data-isp-autoshow open on load, e.g. to show a form's
 * validation errors after the redirect.
 */
document.querySelectorAll('.modal[data-isp-autoshow]').forEach((modal) => {
    $(modal).modal('show');
});

/**
 * Voucher batch form: shows qty × reseller price of the chosen profile.
 * Display only; the server computes the charged total.
 */
document.querySelectorAll('form[data-isp-batch-total]').forEach((form) => {
    const profile = form.querySelector('select[name="hotspot_profile_id"]');
    const qty = form.querySelector('input[name="qty"]');
    const output = form.querySelector('[data-isp-batch-total-value]');
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

    const update = () => {
        const price = Number(profile.selectedOptions[0]?.dataset.price ?? 0);
        const count = Number.parseInt(qty.value, 10);

        output.textContent = Number.isFinite(count) && count > 0 ? rupiah.format(price * count).replace(/\s/g, '') : '–';
    };

    profile.addEventListener('change', update);
    qty.addEventListener('input', update);
    update();
});

/**
 * Batch progress page: polls the status route every second until the
 * batch is done or failed.
 */
document.querySelectorAll('[data-isp-progress]').forEach((panel) => {
    const labels = { queued: 'Menunggu antrean', processing: 'Sedang dibuat', done: 'Selesai', failed: 'Gagal' };
    const bar = panel.querySelector('[data-isp-progress-bar]');
    const meter = bar.parentElement;

    const render = (data) => {
        panel.querySelector('[data-isp-progress-label]').textContent = labels[data.status];
        panel.querySelector('[data-isp-progress-count]').textContent = `${data.generated} dari ${data.total} voucher`;
        bar.style.width = `${data.percent}%`;
        meter.setAttribute('aria-valuenow', String(data.percent));
        panel.querySelector('[data-isp-progress-hint]').hidden = data.status !== 'queued';

        const error = panel.querySelector('[data-isp-progress-error]');
        error.hidden = data.status !== 'failed';
        error.textContent = data.error ?? '';

        const done = panel.querySelector('[data-isp-progress-done]');
        done.hidden = data.status !== 'done';
        if (data.batch_url) {
            done.href = data.batch_url;
        }
    };

    const poll = async () => {
        try {
            const response = await fetch(panel.dataset.url, { headers: { Accept: 'application/json' } });

            if (response.ok) {
                const data = await response.json();
                render(data);

                if (data.status === 'done' || data.status === 'failed') {
                    return;
                }
            }
        } catch {
            // Network hiccup: try again on the next tick.
        }

        window.setTimeout(poll, 1000);
    };

    poll();
});

/*
 * Cashier modal (Billing): quick amount buttons fill the amount; the line
 * below shows the change, or the remainder when it is a partial payment.
 * The server computes the same and is what counts.
 */
document.querySelectorAll('form[data-isp-cashier]').forEach((form) => {
    const owed = Number(form.dataset.owed);
    const input = form.querySelector('[data-isp-cashier-amount]');
    const output = form.querySelector('[data-isp-cashier-change]');
    const rupiah = (value) => 'Rp' + value.toLocaleString('id-ID');

    const update = () => {
        const raw = input.value.trim();
        const amount = /^\d{1,3}(\.\d{3})+$/.test(raw) ? Number(raw.replaceAll('.', '')) : Number(raw);

        if (!raw || !Number.isFinite(amount) || amount <= 0) {
            output.textContent = '';
        } else if (amount > owed) {
            output.textContent = 'Kembalian ' + rupiah(amount - owed);
        } else if (amount < owed) {
            output.textContent = 'Cicilan; sisa tagihan ' + rupiah(owed - amount);
        } else {
            output.textContent = 'Uang pas; invoice lunas.';
        }
    };

    form.querySelectorAll('[data-isp-cashier-quick]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.dataset.ispCashierQuick;
            update();
            input.focus();
        });
    });
    input.addEventListener('input', update);
    update();
});

/**
 * Export list: while an export is queued or running, ask for the statuses
 * every 3 seconds and reload once one changes, so the download link shows.
 */
const exportPoll = document.querySelector('[data-isp-export-poll]');

if (exportPoll) {
    const known = new Map([...document.querySelectorAll('[data-export-id]')].map((row) => [row.dataset.exportId, row.dataset.exportStatus]));

    const check = async () => {
        try {
            const response = await fetch(exportPoll.dataset.ispExportPoll, { headers: { Accept: 'application/json' } });
            const exports = await response.json();

            if (exports.some((item) => known.get(String(item.id)) !== item.status)) {
                window.location.reload();

                return;
            }
        } catch {
            // Try again on the next tick.
        }

        setTimeout(check, 3000);
    };

    setTimeout(check, 3000);
}

/**
 * Sign-in forms. A password field with data-isp-password-toggle gets a
 * show/hide button (hidden until this script runs, so no dead control
 * without JavaScript). A form with data-isp-busy-form disables its submit
 * button and shows data-busy-label once sent, so a slow sign-in is not
 * pressed twice; returning with the Back button restores it.
 */
document.querySelectorAll('[data-isp-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.ispPasswordToggle);

    if (!input) {
        return;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
});

document.querySelectorAll('form[data-isp-busy-form]').forEach((form) => {
    const submit = form.querySelector('[type="submit"][data-busy-label]');

    if (!submit) {
        return;
    }

    const idleLabel = submit.textContent;

    const setBusy = (busy) => {
        submit.disabled = busy;
        submit.setAttribute('aria-busy', String(busy));
        submit.textContent = busy ? submit.dataset.busyLabel : idleLabel;
    };

    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-isp-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.dataset.ispPasswordToggle);

            if (input) {
                input.type = 'password';
            }
        });
        setBusy(true);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            setBusy(false);
        }
    });
});
