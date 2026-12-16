const selectedIds = new Set();

function formatLocalDatetime(iso) {
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return iso;
    }

    return date.toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function syncDatetimeLabels(root) {
    root.querySelectorAll('[data-visit-datetime]').forEach((el) => {
        const iso = el.dataset.utc;
        if (iso) {
            el.textContent = formatLocalDatetime(iso);
        }
    });
}

function syncRowCheckboxes(root) {
    document.querySelectorAll('[data-visit-select]').forEach((checkbox) => {
        if (!root.contains(checkbox)) {
            return;
        }
        checkbox.checked = selectedIds.has(Number(checkbox.value));
    });
}

function filenameFromContentDisposition(header) {
    if (!header) {
        return null;
    }
    const match = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/i.exec(header);
    if (!match) {
        return null;
    }

    return match[1].replace(/['"]/g, '').trim();
}

async function submitExportForm(form, root) {
    updateExportForms(root);
    if (selectedIds.size === 0) {
        window.alert('Selecione pelo menos uma visita para exportar.');

        return;
    }

    const submitButton = form.querySelector('[type="submit"]');
    if (submitButton) {
        submitButton.disabled = true;
    }

    try {
        const response = await fetch(form.action, {
            method: form.method || 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            let message = 'Não foi possível gerar o relatório. Verifique as datas e as visitas selecionadas.';
            try {
                const payload = await response.json();
                if (payload.message) {
                    message = payload.message;
                } else if (payload.errors) {
                    message = Object.values(payload.errors).flat().join('\n');
                }
            } catch {
                // resposta não é JSON
            }
            window.alert(message);

            return;
        }

        const blob = await response.blob();
        const filename = filenameFromContentDisposition(response.headers.get('Content-Disposition'))
            ?? (form.dataset.exportForm === 'pdf' ? 'relatorio-visitas.pdf' : 'relatorio-visitas.xlsx');
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.rel = 'noopener';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
    } finally {
        updateExportForms(root);
    }
}

function updateExportForms(root) {
    const count = selectedIds.size;
    const countEl = root.querySelector('[data-selection-count]');
    const excelBtn = root.querySelector('[data-export-excel]');
    const pdfBtn = root.querySelector('[data-export-pdf]');
    const from = root.querySelector('[data-export-from]')?.value || '';
    const to = root.querySelector('[data-export-to]')?.value || '';

    if (countEl) {
        countEl.textContent = count === 0
            ? 'Nenhuma visita selecionada para exportar.'
            : `${count} visita(s) selecionada(s) para exportar.`;
    }

    if (excelBtn) {
        excelBtn.disabled = count === 0;
    }
    if (pdfBtn) {
        pdfBtn.disabled = count === 0;
    }

    root.querySelectorAll('[data-export-form]').forEach((form) => {
        const fromInput = form.querySelector('[data-export-form-from]');
        const toInput = form.querySelector('[data-export-form-to]');
        const container = form.querySelector('[data-visit-id-inputs]');

        if (fromInput) {
            fromInput.value = from;
        }
        if (toInput) {
            toInput.value = to;
        }
        if (container) {
            container.innerHTML = '';
            [...selectedIds].sort((a, b) => a - b).forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'visit_ids[]';
                input.value = String(id);
                container.appendChild(input);
            });
        }
    });
}

export function mountVisitsIndex(root) {
    if (!root) {
        return;
    }

    syncDatetimeLabels(document);
    syncRowCheckboxes(root);
    updateExportForms(root);

    const highlightRow = root.querySelector('[data-visit-highlight]');
    if (highlightRow) {
        highlightRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(() => {
            highlightRow.classList.remove('bg-amber-50', 'ring-1', 'ring-inset', 'ring-amber-200');
            highlightRow.removeAttribute('data-visit-highlight');
        }, 5000);
    }

    document.addEventListener('change', (event) => {
        if (!root.contains(event.target)) {
            return;
        }
        const checkbox = event.target.closest('[data-visit-select]');
        if (!checkbox) {
            return;
        }

        const id = Number(checkbox.value);
        if (checkbox.checked) {
            selectedIds.add(id);
        } else {
            selectedIds.delete(id);
        }
        updateExportForms(root);
    });

    root.querySelector('[data-export-from]')?.addEventListener('change', () => updateExportForms(root));
    root.querySelector('[data-export-to]')?.addEventListener('change', () => updateExportForms(root));

    root.querySelector('[data-clear-selection]')?.addEventListener('click', () => {
        selectedIds.clear();
        syncRowCheckboxes(root);
        updateExportForms(root);
    });

    root.querySelectorAll('[data-export-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submitExportForm(form, root);
        });
    });

    root.querySelector('[data-select-all-period]')?.addEventListener('click', async () => {
        const from = root.querySelector('[data-export-from]')?.value;
        const to = root.querySelector('[data-export-to]')?.value;
        if (!from || !to) {
            return;
        }

        const url = new URL(root.dataset.exportIdsUrl, window.location.origin);
        url.searchParams.set('from', from);
        url.searchParams.set('to', to);

        const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }

        const data = await response.json();
        selectedIds.clear();
        (data.ids || []).forEach((id) => selectedIds.add(Number(id)));
        syncRowCheckboxes(root);
        updateExportForms(root);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-visits-index]').forEach((root) => mountVisitsIndex(root));
    document.querySelectorAll('[data-visit-datetime]').forEach((el) => {
        const iso = el.dataset.utc;
        if (iso) {
            el.textContent = formatLocalDatetime(iso);
        }
    });
});