(() => {
    document.querySelectorAll('[data-edit-product]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const dialog = document.querySelector(`[data-product-dialog="${link.dataset.editProduct}"]`);
            if (!dialog || typeof dialog.showModal !== 'function') return;
            event.preventDefault();
            dialog.showModal();
        });
    });

    document.querySelectorAll('[data-product-dialog]').forEach((dialog) => {
        dialog.querySelector('[data-close-product]').addEventListener('click', () => dialog.close());
        if (dialog.dataset.reopen === '1' && typeof dialog.showModal === 'function') dialog.showModal();
    });
})();
