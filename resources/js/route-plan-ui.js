document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('select-all-customers')?.addEventListener('click', () => {
        document.querySelectorAll('.route-customer-check').forEach((node) => {
            node.checked = true;
        });
    });

    document.getElementById('clear-all-customers')?.addEventListener('click', () => {
        document.querySelectorAll('.route-customer-check').forEach((node) => {
            node.checked = false;
        });
    });

    document.getElementById('save-order')?.addEventListener('click', () => {
        const button = document.getElementById('save-order');
        const form = button?.closest('form');
        if (! form) {
            return;
        }
        [...form.querySelectorAll('input[name="ordered_ids[]"]')].forEach((node) => node.remove());
        document.querySelectorAll('#route-stops [data-stop-id]').forEach((li) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ordered_ids[]';
            input.value = li.dataset.stopId;
            form.appendChild(input);
        });
        form.submit();
    });
});