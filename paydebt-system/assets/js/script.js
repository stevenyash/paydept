// PayDebt System JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Loan amount calculator
    const amountInput = document.getElementById('amount');
    const termSelect = document.getElementById('term');
    const installmentPreview = document.getElementById('installmentPreview');
    
    if (amountInput && termSelect && installmentPreview) {
        function calculateInstallment() {
            const amount = parseFloat(amountInput.value) || 0;
            const term = parseInt(termSelect.value) || 0;
            
            if (amount > 0 && term > 0) {
                const installment = amount / term;
                installmentPreview.textContent = 'KES ' + installment.toLocaleString('en-KE', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' per month';
            } else {
                installmentPreview.textContent = '';
            }
        }
        
        amountInput.addEventListener('input', calculateInstallment);
        termSelect.addEventListener('change', calculateInstallment);
    }
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Auto-format phone numbers
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('input', function(e) {
            const value = e.target.value.replace(/\D/g, '');
            e.target.value = value;
        });
    });
    
    // Auto-format currency inputs
    const currencyInputs = document.querySelectorAll('input[data-type="currency"]');
    currencyInputs.forEach(function(input) {
        input.addEventListener('input', function(e) {
            // Format currency value
            let value = e.target.value.replace(/\D/g, '');
            value = (value / 100).toFixed(2);
            e.target.value = value ? parseFloat(value).toLocaleString('en-KE', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) : '';
        });
    });
    
    // Collateral details toggle
    const collateralRadios = document.querySelectorAll('input[name="collateral_type"]');
    const collateralDetails = document.getElementById('collateral_details');
    
    if (collateralRadios.length && collateralDetails) {
        function toggleCollateralDetails() {
            const selectedValue = document.querySelector('input[name="collateral_type"]:checked').value;
            collateralDetails.required = selectedValue !== 'salary';
            
            if (selectedValue === 'salary') {
                collateralDetails.placeholder = "Optional details about your employment";
            } else {
                collateralDetails.placeholder = "Please provide details about your collateral";
            }
        }
        
        collateralRadios.forEach(function(radio) {
            radio.addEventListener('change', toggleCollateralDetails);
        });
        
        // Initialize on page load
        toggleCollateralDetails();
    }
    
    // Dashboard charts (placeholder for actual chart implementation)
    const chartElements = document.querySelectorAll('[data-chart]');
    if (chartElements.length && typeof Chart !== 'undefined') {
        chartElements.forEach(function(element) {
            const chartType = element.getAttribute('data-chart-type') || 'bar';
            const chartData = JSON.parse(element.getAttribute('data-chart-data') || '{}');
            
            new Chart(element, {
                type: chartType,
                data: chartData,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: element.getAttribute('data-chart-title') || ''
                        }
                    }
                }
            });
        });
    }
});

// AJAX functions for dynamic content loading
function loadDashboardStats() {
    fetch('../api/stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stats on the page
                document.querySelectorAll('[data-stat]').forEach(element => {
                    const statName = element.getAttribute('data-stat');
                    if (data[statName] !== undefined) {
                        element.textContent = data[statName];
                    }
                });
            }
        })
        .catch(error => console.error('Error loading stats:', error));
}

// Initialize dashboard stats if on dashboard page
if (document.querySelector('[data-stat]')) {
    loadDashboardStats();
    // Refresh stats every 60 seconds
    setInterval(loadDashboardStats, 60000);
}