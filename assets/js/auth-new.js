/**
 * Authentication JavaScript
 * AI Budgeting System - Faulu Microfinance Bank
 */

// Utility Functions
function showLoading() {
    document.getElementById('loadingOverlay').classList.add('show');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.remove('show');
}

function showError(message) {
    // Create or update error notification
    let errorDiv = document.getElementById('errorNotification');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.id = 'errorNotification';
        errorDiv.className = 'notification error';
        document.body.appendChild(errorDiv);
    }
    
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';
    
    setTimeout(() => {
        errorDiv.style.display = 'none';
    }, 5000);
}

function showSuccess(message) {
    // Create or update success notification
    let successDiv = document.getElementById('successNotification');
    if (!successDiv) {
        successDiv = document.createElement('div');
        successDiv.id = 'successNotification';
        successDiv.className = 'notification success';
        document.body.appendChild(successDiv);
    }
    
    successDiv.textContent = message;
    successDiv.style.display = 'block';
    
    setTimeout(() => {
        successDiv.style.display = 'none';
    }, 3000);
}

function showModal(modalId) {
    document.getElementById(modalId).classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

function clearErrors() {
    const errorElements = document.querySelectorAll('.error-message');
    errorElements.forEach(element => {
        element.textContent = '';
    });
}

function showError(fieldId, message) {
    const errorElement = document.getElementById(fieldId);
    if (errorElement) {
        errorElement.textContent = message;
    } else {
        showError(message);
    }
}

function validatePasswordStrength(password) {
    // Minimum 8 characters, at least 1 uppercase, 1 lowercase, 1 number
    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/.test(password);
}

function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Close modals when clicking outside
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
});

// Close modals with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => {
            modal.classList.remove('show');
        });
    }
});

// Form validation helpers
function validateRequired(fieldId, fieldName) {
    const field = document.getElementById(fieldId);
    const value = field.value.trim();
    
    if (value === '') {
        showError(fieldId + '_error', `${fieldName} is required`);
        return false;
    }
    
    return true;
}

function validateEmailField(fieldId) {
    const field = document.getElementById(fieldId);
    const value = field.value.trim();
    
    if (!validateEmail(value)) {
        showError(fieldId + '_error', 'Please enter a valid email address');
        return false;
    }
    
    return true;
}

function validatePhoneField(fieldId) {
    const field = document.getElementById(fieldId);
    const value = field.value.trim();
    
    if (value && !/^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,9}$/.test(value)) {
        showError(fieldId + '_error', 'Please enter a valid phone number');
        return false;
    }
    
    return true;
}

function validatePasswordMatch(passwordId, confirmId) {
    const password = document.getElementById(passwordId).value;
    const confirmPassword = document.getElementById(confirmId).value;
    
    if (password !== confirmPassword) {
        showError(confirmId + '_error', 'Passwords do not match');
        return false;
    }
    
    return true;
}

// Session management
function checkSession() {
    return fetch('../backend/api/auth.php?action=check')
        .then(response => response.json())
        .then(data => {
            return data.success && data.authenticated;
        })
        .catch(error => {
            console.error('Session check failed:', error);
            return false;
        });
}

// Auto-logout on session expiry
function setupSessionTimeout() {
    const sessionTimeout = SESSION_LIFETIME; // 24 hours
    let warningTimer;
    let logoutTimer;
    
    function resetTimers() {
        clearTimeout(warningTimer);
        clearTimeout(logoutTimer);
        
        // Show warning 5 minutes before expiry
        warningTimer = setTimeout(() => {
            showWarning('Your session will expire in 5 minutes. Please save your work.');
        }, sessionTimeout - 300000);
        
        // Auto logout after expiry
        logoutTimer = setTimeout(() => {
            logout();
        }, sessionTimeout);
    }
    
    // Reset timers on user activity
    ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(event => {
        document.addEventListener(event, resetTimers, true);
    });
    
    resetTimers();
}

function logout() {
    fetch('../backend/api/auth.php?action=logout', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        window.location.href = 'login.html';
    })
    .catch(error => {
        console.error('Logout failed:', error);
        window.location.href = 'login.html';
    });
}

function showWarning(message) {
    // Create or update warning notification
    let warningDiv = document.getElementById('warningNotification');
    if (!warningDiv) {
        warningDiv = document.createElement('div');
        warningDiv.id = 'warningNotification';
        warningDiv.className = 'notification warning';
        document.body.appendChild(warningDiv);
    }
    
    warningDiv.textContent = message;
    warningDiv.style.display = 'block';
    
    setTimeout(() => {
        warningDiv.style.display = 'none';
    }, 10000);
}

// Initialize session timeout for authenticated pages
if (window.location.pathname.includes('dashboard') || 
    window.location.pathname.includes('budget') || 
    window.location.pathname.includes('transaction')) {
    setupSessionTimeout();
}

// Notification styles (add to head if not already present)
if (!document.querySelector('#notification-styles')) {
    const style = document.createElement('style');
    style.id = 'notification-styles';
    style.textContent = `
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            max-width: 300px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideInRight 0.3s ease;
        }
        
        .notification.success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }
        
        .notification.error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .notification.warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    `;
    document.head.appendChild(style);
}
