/**
 * Pieces shared by the technician screens (S4.7) and the customer portal:
 * busy buttons, tabs, and confirmation dialogs. Plain JavaScript, no
 * jQuery; every screen still works without it.
 */

export const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export const setBusy = (button, busy) => {
    if (!button) {
        return;
    }

    if (busy) {
        button.dataset.idleHtml ??= button.innerHTML;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = `<span class="isp-spinner" aria-hidden="true"></span><span>${button.dataset.busyLabel ?? 'Memproses…'}</span>`;
    } else {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = button.dataset.idleHtml ?? button.innerHTML;
    }
};

export const initMobileUi = () => {
    /* A form sent with a plain submit: one press only, the button shows it is working. */
    document.querySelectorAll('[data-isp-busy-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.sending === '1') {
                event.preventDefault();

                return;
            }

            form.dataset.sending = '1';
            setBusy(event.submitter ?? form.querySelector('[type="submit"]'), true);
        });
    });

    /* Tabs on the ticket detail. Without JavaScript the three panels are stacked. */
    document.querySelectorAll('[data-isp-tabs]').forEach((tablist) => {
        const tabs = [...tablist.querySelectorAll('[role="tab"]')];
        const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

        const select = (index, focus = false) => {
            tabs.forEach((tab, i) => {
                const active = i === index;
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
                panels[i].hidden = !active;
            });

            if (focus) {
                tabs[index].focus();
            }

            window.dispatchEvent(new CustomEvent('isp:tab', { detail: panels[index].id }));
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                select(index);
                history.replaceState(null, '', `#${panels[index].id}`);
            });
            tab.addEventListener('keydown', (event) => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];

                if (step) {
                    event.preventDefault();
                    select((index + step + tabs.length) % tabs.length, true);
                }
            });
        });

        tablist.hidden = false;
        const fromHash = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);
        select(fromHash >= 0 ? fromHash : 0);
    });

    /* Confirmation dialog (reboot). */
    document.querySelectorAll('[data-isp-dialog-open]').forEach((button) => {
        const dialog = document.getElementById(button.dataset.ispDialogOpen);

        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        button.addEventListener('click', () => dialog.showModal());
        dialog.querySelector('[data-isp-dialog-close]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => button.focus());
    });
};
