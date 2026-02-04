// assets/js/transactions.js
// Simple handling for creating and listing transactions.

async function loadTransactions() {
    const emptyEl = document.getElementById('transactions-empty');
    const table = document.getElementById('transactions-table');
    const tbody = table.querySelector('tbody');

    emptyEl.textContent = 'Loading transactions...';
    table.style.display = 'none';
    tbody.innerHTML = '';

    try {
        const res = await fetch('/src/api/transactions.php?action=list');
        const data = await res.json();
        if (!res.ok || !data.success) {
            emptyEl.textContent = data.message || 'Could not load transactions.';
            return;
        }

        const txs = data.data || [];
        if (!txs.length) {
            emptyEl.textContent = data.message || 'You have not recorded any transactions yet.';
            return;
        }

        emptyEl.textContent = '';
        table.style.display = 'table';

        txs.forEach(t => {
            const tr = document.createElement('tr');
            const sign = t.type === 'expense' ? '-' : '+';
            tr.innerHTML = `
                <td style="padding:0.25rem;">${t.date}</td>
                <td style="padding:0.25rem;">${t.type}</td>
                <td style="padding:0.25rem;">${t.category}</td>
                <td style="padding:0.25rem;">${sign} ${Number(t.amount).toFixed(2)}</td>
                <td style="padding:0.25rem;">${t.description || ''}</td>
            `;
            tbody.appendChild(tr);
        });
    } catch (e) {
        console.error(e);
        emptyEl.textContent = 'Network error while loading transactions.';
    }
}

async function handleTransactionSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const messageEl = document.getElementById('transaction-message');

    messageEl.textContent = '';
    messageEl.className = 'form-message';

    const formData = new FormData(form);
    formData.append('action', 'create');

    try {
        const res = await fetch('/src/api/transactions.php', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();
        if (res.ok && data.success) {
            messageEl.textContent = data.message || 'Transaction saved.';
            messageEl.classList.add('success');
            form.reset();
            await loadTransactions();
        } else {
            messageEl.textContent = data.message || 'Could not save transaction.';
            messageEl.classList.add('error');
        }
    } catch (e) {
        console.error(e);
        messageEl.textContent = 'Network error. Please try again.';
        messageEl.classList.add('error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('transaction-form');
    if (form) {
        form.addEventListener('submit', handleTransactionSubmit);
    }
    loadTransactions();
});

