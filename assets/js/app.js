// Personal Finance Manager - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    
    // Format currency inputs
    const currencyInputs = document.querySelectorAll('input[type="number"][step="1000"]');
    currencyInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            if (this.value) {
                this.value = parseInt(this.value).toLocaleString('vi-VN');
            }
        });
        
        input.addEventListener('focus', function() {
            if (this.value) {
                this.value = this.value.replace(/\./g, '');
            }
        });
    });
    
    // Confirm before delete
    const deleteButtons = document.querySelectorAll('.btn-danger');
    deleteButtons.forEach(function(button) {
        if (!button.hasAttribute('onclick')) {
            button.addEventListener('click', function(e) {
                if (!confirm('Bạn có chắc chắn muốn xóa?')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Update dashboard summary
    updateDashboardSummary();
    
    // Auto-refresh transactions every 60 seconds
    if (window.location.pathname.includes('transactions.php')) {
        setInterval(function() {
            // Implement auto-refresh logic here
        }, 60000);
    }
});

function updateDashboardSummary() {
    // This function would typically make an AJAX call to update dashboard stats
    // For now, it's a placeholder for future enhancement
}

// Format number as currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(amount);
}

// Date utilities
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN');
}

// Chart utilities
function createChart(ctx, type, data, options) {
    return new Chart(ctx, {
        type: type,
        data: data,
        options: options
    });
}