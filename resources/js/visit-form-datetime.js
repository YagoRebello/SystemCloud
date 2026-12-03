function pad(value) {
    return String(value).padStart(2, '0');
}

export function formatDateForInput(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function parseUtcToLocalInput(iso) {
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return formatDateForInput(date);
}

export function mountVisitFormDatetime(root) {
    if (!root) {
        return;
    }

    const input = root.querySelector('[data-visited-at-input]');
    const timezoneInput = root.querySelector('[data-client-timezone]');
    const form = root.closest('form');

    if (!input || !timezoneInput) {
        return;
    }

    const utc = input.dataset.utcIso;
    if (utc) {
        input.value = parseUtcToLocalInput(utc);
    } else if (!input.value) {
        input.value = formatDateForInput(new Date());
    }

    const syncTimezone = () => {
        try {
            timezoneInput.value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
        } catch {
            timezoneInput.value = 'UTC';
        }
    };

    syncTimezone();
    form?.addEventListener('submit', syncTimezone);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-visit-datetime-form]').forEach((root) => mountVisitFormDatetime(root));
});