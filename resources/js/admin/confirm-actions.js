const initializedRoots = new WeakSet();

// Native listeners work with script-src-attr 'none'; inline onsubmit does not.
export function initAdminConfirmations(root = document) {
    if (initializedRoots.has(root)) return;
    initializedRoots.add(root);

    root.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-message') || event.defaultPrevented) return;

        let confirmed = false;
        try {
            confirmed = window.confirm(form.dataset.confirmMessage);
        } catch {}
        // Also fail closed if the browser cannot display the confirmation.
        if (!confirmed) event.preventDefault();
    }, true);
}
