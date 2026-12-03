const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

function parseAmount(value) {
    if (value === '' || value === null || value === undefined) {
        return 0;
    }
    const n = Number(value);
    return Number.isFinite(n) ? Math.round(n * 100) / 100 : 0;
}

function formatBr(amount) {
    if (!amount || Math.abs(amount) < 0.001) {
        return 'R$ -';
    }
    return `R$ ${amount.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatBrSigned(amount) {
    if (amount === null || amount === undefined || Math.abs(amount) < 0.001) {
        return 'R$ -';
    }
    const sign = amount < 0 ? '-' : '';
    const abs = Math.abs(amount);
    return `R$ ${sign}${abs.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function sumLineInputs(row) {
    let total = 0;
    row.querySelectorAll('[data-expense-day], [data-rate-day]').forEach((input) => {
        total += parseAmount(input.value);
    });
    return Math.round(total * 100) / 100;
}

function collectGrid(form) {
    const dailyTotals = Object.fromEntries(DAYS.map((d) => [d, 0]));

    form.querySelectorAll('[data-expense-lines]').forEach((table) => {
        table.querySelectorAll('tbody tr').forEach((row) => {
            let lineTotal = 0;
            row.querySelectorAll('[data-expense-day]').forEach((input) => {
                const amount = parseAmount(input.value);
                lineTotal += amount;
                const day = input.dataset.day;
                if (day) {
                    dailyTotals[day] += amount;
                }
            });
            const totalCell = row.querySelector('[data-line-total]');
            if (totalCell) {
                totalCell.textContent = formatBr(lineTotal);
            }
        });
    });

    let rateLineTotal = 0;
    form.querySelectorAll('[data-rate-day]').forEach((input) => {
        const amount = parseAmount(input.value);
        rateLineTotal += amount;
        const day = input.dataset.day;
        if (day) {
            dailyTotals[day] += amount;
        }
    });

    const rateTotalCell = form.querySelector('[data-rate-line-total]');
    if (rateTotalCell) {
        rateTotalCell.textContent = formatBr(rateLineTotal);
    }

    let grandTotal = 0;
    DAYS.forEach((day) => {
        dailyTotals[day] = Math.round(dailyTotals[day] * 100) / 100;
        grandTotal += dailyTotals[day];
        const cell = form.querySelector(`[data-daily-total="${day}"]`);
        if (cell) {
            cell.textContent = formatBr(dailyTotals[day]);
        }
    });
    grandTotal = Math.round(grandTotal * 100) / 100;

    const grandCell = form.querySelector('[data-grand-total]');
    if (grandCell) {
        grandCell.textContent = formatBr(grandTotal);
    }

    const initialAdvance = parseAmount(
        form.querySelector('[data-initial-advance-input]')?.value ?? form.dataset.initialAdvance,
    );
    const advanceB = parseAmount(form.querySelector('[data-advance-b]')?.value ?? '');
    const difference = Math.round((grandTotal - initialAdvance - advanceB) * 100) / 100;

    const diffCell = form.querySelector('[data-difference]');
    if (diffCell) {
        diffCell.textContent = formatBrSigned(difference);
    }
}

function bindExpenseReportForm(form) {
    const recalc = () => collectGrid(form);

    form.addEventListener('input', (event) => {
        const target = event.target;
        if (
            target.matches('[data-expense-day], [data-rate-day], [data-initial-advance-input], [data-advance-b]')
        ) {
            recalc();
        }
    });

    recalc();
}

document.querySelectorAll('[data-expense-report-form]').forEach(bindExpenseReportForm);