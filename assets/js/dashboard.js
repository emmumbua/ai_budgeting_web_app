// assets/js/dashboard.js
// Placeholder for loading dashboard summary via API.

document.addEventListener('DOMContentLoaded', async () => {
    const summaryEl = document.getElementById('summary-text');
    if (!summaryEl) return;

    try {
        const res = await fetch('/src/api/dashboard_summary.php');
        if (!res.ok) {
            summaryEl.textContent = 'Unable to load summary at the moment.';
            return;
        }
        const data = await res.json();
        if (data.success) {
            summaryEl.textContent = data.message;
        } else {
            summaryEl.textContent = data.message || 'No summary available yet.';
        }
    } catch (e) {
        console.error(e);
        summaryEl.textContent = 'Network error while loading summary.';
    }
});

