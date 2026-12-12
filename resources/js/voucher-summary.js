// Keeps the order summary on /vouchers in step with the picked voucher.
export function initVoucherSummary() {
    const form = document.getElementById('voucher-form');
    if (!form) return;

    const update = () => {
        const picked = form.querySelector('input[name="voucher"]:checked');
        if (!picked) return;
        document.querySelectorAll('[data-summary-name]').forEach((el) => { el.textContent = picked.dataset.name; });
        document.querySelectorAll('[data-summary-price]').forEach((el) => { el.textContent = picked.dataset.price; });
    };

    form.addEventListener('change', update);
    update();
}
