document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const dialog = document.querySelector('[data-filter-dialog]');
    if (!(dialog instanceof HTMLDialogElement)) return;

    if (event.target.closest('[data-open-filter-dialog]')) {
        if (!dialog.open) dialog.showModal();
        return;
    }

    if (event.target.closest('[data-close-filter-dialog]') || (dialog.open && event.target === dialog)) {
        dialog.close();
    }
});
