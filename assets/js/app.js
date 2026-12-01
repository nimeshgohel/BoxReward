(() => {
    'use strict';

    const toasts = document.querySelector('.toasts');

    window.BoxReward = {
        toast(message, type = 'info') {
            const el = document.createElement('div');
            el.className = `toast toast-${type}`;
            el.setAttribute('role', 'status');
            const text = document.createElement('span');
            text.textContent = message;
            const close = document.createElement('button');
            close.type = 'button';
            close.dataset.dismiss = '';
            close.setAttribute('aria-label', 'Dismiss');
            close.textContent = '×';
            el.append(text, close);
            toasts.append(el);
            setTimeout(() => el.remove(), 6000);
        },
    };

    document.addEventListener('click', (event) => {
        const dismiss = event.target.closest('[data-dismiss]');
        if (dismiss) dismiss.parentElement.remove();
        const closer = event.target.closest('[data-close]');
        if (closer) closer.closest('dialog').close();
    });
    document.querySelectorAll('.toast').forEach((el) => setTimeout(() => el.remove(), 6000));
    document.querySelectorAll('dialog[data-autoopen]').forEach((d) => d.showModal());

    const loading = (form) => {
        const button = form.querySelector('button:not([type="button"])');
        if (button) {
            button.classList.add('is-loading');
            // Disable after the browser has collected the form data.
            setTimeout(() => { button.disabled = true; }, 0);
        }
    };

    const confirmDialog = (message, label) => new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        const title = document.createElement('h3');
        title.textContent = message;
        const actions = document.createElement('div');
        actions.className = 'dialog-actions';
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-plain';
        cancel.textContent = 'Cancel';
        const ok = document.createElement('button');
        ok.type = 'button';
        ok.className = 'btn btn-green';
        ok.textContent = label;
        actions.append(cancel, ok);
        dialog.append(title, actions);
        document.body.append(dialog);
        let answer = false;
        cancel.addEventListener('click', () => dialog.close());
        ok.addEventListener('click', () => { answer = true; dialog.close(); });
        dialog.addEventListener('close', () => { dialog.remove(); resolve(answer); });
        dialog.showModal();
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (await confirmDialog(form.dataset.confirm, form.dataset.confirmLabel || 'Confirm')) {
                loading(form);
                form.submit();
            }
        });
    });

    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => loading(form));
    });

    // Restore buttons when the page returns from the back/forward cache.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
})();
