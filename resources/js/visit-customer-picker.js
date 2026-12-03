function customerLabel(customer) {
    const code = customer.code ? String(customer.code) : '—';
    const name = customer.display_name || customer.trade_name || customer.legal_name || 'Cliente';

    return { code, name };
}

function fillCustomerFields(root, customer) {
    root.querySelectorAll('[data-customer-field]').forEach((input) => {
        const key = input.dataset.customerField;
        const value = customer[key];
        input.value = value === null || value === undefined ? '' : String(value);
    });
}

function setSelectOptions(codeSelect, nameSelect, customers, selectedId) {
    const codeOptions = ['<option value="">Selecione</option>'];
    const nameOptions = ['<option value="">Selecione</option>'];

    customers.forEach((customer) => {
        const { code, name } = customerLabel(customer);
        const selected = String(customer.id) === String(selectedId) ? ' selected' : '';
        codeOptions.push(`<option value="${customer.id}"${selected}>${code}</option>`);
        nameOptions.push(`<option value="${customer.id}"${selected}>${name}</option>`);
    });

    codeSelect.innerHTML = codeOptions.join('');
    nameSelect.innerHTML = nameOptions.join('');
}

function applyCustomer(root, customer, codeSelect, nameSelect, idInput) {
    idInput.value = customer.id;
    fillCustomerFields(root, customer);
    setSelectOptions(codeSelect, nameSelect, [customer], customer.id);

    const attendedBy = root.querySelector('[data-attended-by-input]');
    if (attendedBy && customer.seller_name) {
        attendedBy.value = String(customer.seller_name);
    }
}

export function mountVisitCustomerPicker(root) {
    if (!root) {
        return;
    }

    const searchUrl = root.dataset.searchUrl;
    const customerJsonBase = root.dataset.customerJsonUrl;
    const idInput = root.querySelector('[data-customer-id-input]');
    const searchInput = root.querySelector('[data-customer-search]');
    const codeSelect = root.querySelector('[data-customer-code-select]');
    const nameSelect = root.querySelector('[data-customer-name-select]');

    let searchTimer = null;
    let lastResults = [];

    const runSearch = async (query) => {
        const url = new URL(searchUrl, window.location.origin);
        url.searchParams.set('q', query);
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }
        lastResults = await response.json();
        setSelectOptions(codeSelect, nameSelect, lastResults, idInput.value);
    };

    const pickCustomer = async (customerId) => {
        if (!customerId) {
            return;
        }
        const found = lastResults.find((c) => String(c.id) === String(customerId));
        if (found) {
            applyCustomer(root, found, codeSelect, nameSelect, idInput);

            return;
        }
        const response = await fetch(`${customerJsonBase}/${customerId}/json`, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }
        const customer = await response.json();
        applyCustomer(root, customer, codeSelect, nameSelect, idInput);
    };

    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const query = searchInput.value.trim();
        searchTimer = setTimeout(() => {
            if (query.length < 1) {
                return;
            }
            runSearch(query);
        }, 250);
    });

    const onSelectChange = (event) => {
        const customerId = event.target.value;
        idInput.value = customerId || '';
        const other = event.target === codeSelect ? nameSelect : codeSelect;
        if (other) {
            other.value = customerId;
        }
        if (customerId) {
            pickCustomer(customerId);
        }
    };

    codeSelect?.addEventListener('change', onSelectChange);
    nameSelect?.addEventListener('change', onSelectChange);

    const initialId = root.dataset.initialCustomerId;
    if (initialId) {
        pickCustomer(initialId);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-visit-customer-picker]').forEach((root) => mountVisitCustomerPicker(root));
});