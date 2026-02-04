// assets/js/budgets.js
// Simple handling for creating and listing budgets.

async function loadBudgets() {
    const emptyEl = document.getElementById('budgets-empty');
    const table = document.getElementById('budgets-table');
    const tbody = table.querySelector('tbody');

    emptyEl.textContent = 'Loading budgets...';
    table.style.display = 'none';
    tbody.innerHTML = '';

    try {
        const res = await fetch('/src/api/budgets.php?action=list');
        const data = await res.json();
        if (!res.ok || !data.success) {
            emptyEl.textContent = data.message || 'Could not load budgets.';
            return;
        }

        const budgets = data.data || [];
        if (!budgets.length) {
            emptyEl.textContent = data.message || 'You have not created any budgets yet.';
            return;
        }

        emptyEl.textContent = '';
        table.style.display = 'table';

        budgets.forEach(b => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding:0.25rem;">${b.name}</td>
                <td style="padding:0.25rem;">${b.duration}</td>
                <td style="padding:0.25rem;">${Number(b.total_allocated).toFixed(2)}</td>
                <td style="padding:0.25rem;">${b.start_date || ''} - ${b.end_date || ''}</td>
                <td style="padding:0.25rem;">${b.status}</td>
            `;
            tbody.appendChild(tr);
        });
    } catch (e) {
        console.error(e);
        emptyEl.textContent = 'Network error while loading budgets.';
    }
}

async function handleBudgetSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const messageEl = document.getElementById('budget-message');

    messageEl.textContent = '';
    messageEl.className = 'form-message';

    const formData = new FormData(form);
    formData.append('action', 'create');

    try {
        const res = await fetch('/src/api/budgets.php', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();
        if (res.ok && data.success) {
            messageEl.textContent = data.message || 'Budget saved.';
            messageEl.classList.add('success');
            form.reset();
            await loadBudgets();
        } else {
            messageEl.textContent = data.message || 'Could not save budget.';
            messageEl.classList.add('error');
        }
    } catch (e) {
        console.error(e);
        messageEl.textContent = 'Network error. Please try again.';
        messageEl.classList.add('error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('budget-form');
    if (form) {
        form.addEventListener('submit', handleBudgetSubmit);
    }
    loadBudgets();
});

