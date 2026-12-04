function syncRouteSequenceInputs() {
    const form = document.querySelector('[data-route-sequence-form]');
    const container = form?.querySelector('[data-ordered-id-inputs]');
    if (!form || !container) {
        return;
    }

    container.replaceChildren();
    document.querySelectorAll('#route-stops [data-stop-id]').forEach((li) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ordered_ids[]';
        input.value = li.dataset.stopId ?? '';
        container.appendChild(input);
    });
}

function bindRoutePlanUi() {
    if (window.__routePlanUiBound) {
        return;
    }

    window.__routePlanUiBound = true;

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
        const form = document.querySelector('[data-route-sequence-form]');
        if (!form) {
            return;
        }

        syncRouteSequenceInputs();

        if (!form.querySelector('input[name="ordered_ids[]"]')) {
            alert('Não há paradas na rota para salvar.');

            return;
        }

        form.submit();
    });

    const storeForm = document.querySelector('[data-route-store-form]');
    const selectionError = document.getElementById('route-customer-selection-error');
    storeForm?.addEventListener('submit', (event) => {
        const anyChecked = storeForm.querySelectorAll('.route-customer-check:checked').length > 0;
        if (anyChecked) {
            selectionError?.classList.add('hidden');

            return;
        }

        event.preventDefault();
        if (selectionError) {
            selectionError.textContent = 'Marque pelo menos um cliente na lista antes de planejar a rota.';
            selectionError.classList.remove('hidden');
            selectionError.focus?.();
        } else {
            alert('Marque pelo menos um cliente na lista antes de planejar a rota.');
        }
    });
}

document.addEventListener('DOMContentLoaded', bindRoutePlanUi);