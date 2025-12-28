// Dashboard JavaScript
function filterByMonth(month) {
    window.location.href = 'index.php?month=' + month;
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });

    // Add smooth transitions to table rows
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach((row, index) => {
        row.style.animationDelay = `${index * 0.05}s`;
        row.classList.add('fade-in');
    });
});

// Confirm delete action
function confirmDelete(expenseId) {
    if (confirm('Are you sure you want to delete this expense?')) {
        window.location.href = 'delete_expense.php?id=' + expenseId;
    }
    return false;
}

// Format currency inputs
document.addEventListener('DOMContentLoaded', function () {
    const currencyInputs = document.querySelectorAll('input[type="number"][step="0.01"]');
    currencyInputs.forEach(input => {
        input.addEventListener('blur', function () {
            if (this.value !== '') {
                const value = parseFloat(this.value);
                if (!isNaN(value)) {
                    this.value = value.toFixed(2);
                }
            }
        });
    });
});
