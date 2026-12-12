// "Copy link" buttons on the admin invoices page.
export function initCopyLinks() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const source = button.dataset.copyValue
                ?? button.closest('.admin__link')?.querySelector('[data-copy-source]')?.value;
            if (!source) return;
            const label = button.textContent;
            try {
                await navigator.clipboard.writeText(source);
                button.textContent = 'Copied';
            } catch {
                window.prompt('Copy this link:', source);
            }
            setTimeout(() => { button.textContent = label; }, 1600);
        });
    });
}
