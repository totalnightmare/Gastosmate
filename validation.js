// Form validation JavaScript
document.addEventListener('DOMContentLoaded', function () {

    // Login form validation
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            let isValid = true;

            // Clear previous errors
            clearErrors();

            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (username === '') {
                showError('usernameError', 'Username or email is required');
                isValid = false;
            }

            if (password === '') {
                showError('passwordError', 'Password is required');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // Register form validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            let isValid = true;

            // Clear previous errors
            clearErrors();

            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (username === '') {
                showError('usernameError', 'Username is required');
                isValid = false;
            } else if (username.length < 3) {
                showError('usernameError', 'Username must be at least 3 characters');
                isValid = false;
            }

            if (email === '') {
                showError('emailError', 'Email is required');
                isValid = false;
            } else if (!isValidEmail(email)) {
                showError('emailError', 'Please enter a valid email address');
                isValid = false;
            }

            if (password === '') {
                showError('passwordError', 'Password is required');
                isValid = false;
            } else if (password.length < 6) {
                showError('passwordError', 'Password must be at least 6 characters');
                isValid = false;
            }

            if (confirmPassword === '') {
                showError('confirmPasswordError', 'Please confirm your password');
                isValid = false;
            } else if (password !== confirmPassword) {
                showError('confirmPasswordError', 'Passwords do not match');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // Expense form validation
    const expenseForm = document.getElementById('expenseForm');
    if (expenseForm) {
        expenseForm.addEventListener('submit', function (e) {
            let isValid = true;

            // Clear previous errors
            clearErrors();

            const category = document.getElementById('category_id').value;
            const amount = document.getElementById('amount').value;
            const date = document.getElementById('expense_date').value;

            if (category === '' || category === '0') {
                showError('categoryError', 'Please select a category');
                isValid = false;
            }

            if (amount === '' || parseFloat(amount) <= 0) {
                showError('amountError', 'Please enter a valid amount');
                isValid = false;
            }

            if (date === '') {
                showError('dateError', 'Please select a date');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        // Real-time amount validation
        const amountInput = document.getElementById('amount');
        if (amountInput) {
            amountInput.addEventListener('input', function () {
                const value = parseFloat(this.value);
                if (this.value !== '' && (isNaN(value) || value <= 0)) {
                    showError('amountError', 'Amount must be greater than 0');
                } else {
                    clearError('amountError');
                }
            });
        }
    }

    // Budget form validation
    const budgetForm = document.getElementById('budgetForm');
    if (budgetForm) {
        budgetForm.addEventListener('submit', function (e) {
            let isValid = true;

            // Clear previous errors
            clearErrors();

            const budget = document.getElementById('monthly_budget').value;

            if (budget === '' || parseFloat(budget) < 0) {
                showError('budgetError', 'Please enter a valid budget amount');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }
});

// Helper functions
function showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.style.display = 'block';

        // Add error class to input
        const inputElement = errorElement.previousElementSibling;
        if (inputElement) {
            inputElement.classList.add('input-error');
        }
    }
}

function clearError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
        errorElement.textContent = '';
        errorElement.style.display = 'none';

        // Remove error class from input
        const inputElement = errorElement.previousElementSibling;
        if (inputElement) {
            inputElement.classList.remove('input-error');
        }
    }
}

function clearErrors() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(element => {
        element.textContent = '';
        element.style.display = 'none';
    });

    const inputElements = document.querySelectorAll('.input-error');
    inputElements.forEach(element => {
        element.classList.remove('input-error');
    });
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}
