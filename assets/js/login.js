// Login Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeLoginPage();
});

function initializeLoginPage() {
    const loginForm = document.querySelector('.login-form');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    
    // Focus on username field when page loads
    if (usernameInput) {
        usernameInput.focus();
    }
    
    // Add form validation
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            if (!validateLoginForm()) {
                e.preventDefault();
            }
        });
    }
    
    // Add input animations
    addInputAnimations();
    
    // Add keyboard shortcuts
    addKeyboardShortcuts();
    
    // Check for remembered credentials
    checkRememberedCredentials();
}

function validateLoginForm() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    let isValid = true;
    
    // Clear previous errors
    clearErrors();
    
    // Validate username
    if (!username) {
        showFieldError('username', 'Please enter your username or email');
        isValid = false;
    } else if (username.length < 3) {
        showFieldError('username', 'Username must be at least 3 characters');
        isValid = false;
    }
    
    // Validate password
    if (!password) {
        showFieldError('password', 'Please enter your password');
        isValid = false;
    } else if (password.length < 6) {
        showFieldError('password', 'Password must be at least 6 characters');
        isValid = false;
    }
    
    if (isValid) {
        // Show loading state
        showLoadingState();
    }
    
    return isValid;
}

function showFieldError(fieldName, message) {
    const field = document.getElementById(fieldName);
    const formGroup = field.closest('.form-group');
    
    // Add error styling
    field.style.borderColor = '#ef4444';
    
    // Create or update error message
    let errorDiv = formGroup.querySelector('.field-error');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.style.cssText = `
            color: #ef4444;
            font-size: 12px;
            margin-top: 5px;
        `;
        formGroup.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    
    // Shake animation
    field.style.animation = 'shake 0.5s';
    setTimeout(() => {
        field.style.animation = '';
    }, 500);
}

function clearErrors() {
    // Clear field errors
    document.querySelectorAll('.field-error').forEach(error => error.remove());
    
    // Clear field styling
    document.querySelectorAll('.form-input').forEach(input => {
        input.style.borderColor = '';
    });
}

function showLoadingState() {
    const submitButton = document.querySelector('.btn-primary');
    const originalText = submitButton.innerHTML;
    
    submitButton.disabled = true;
    submitButton.innerHTML = '<div class="spinner"></div> Signing in...';
    
    // Add spinner styles if not already present
    if (!document.querySelector('#spinner-styles')) {
        const style = document.createElement('style');
        style.id = 'spinner-styles';
        style.textContent = `
            .spinner {
                width: 16px;
                height: 16px;
                border: 2px solid #ffffff;
                border-top: 2px solid transparent;
                border-radius: 50%;
                display: inline-block;
                animation: spin 1s linear infinite;
                margin-right: 8px;
            }
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Reset after 10 seconds (in case of server issues)
    setTimeout(() => {
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
    }, 10000);
}

function addInputAnimations() {
    const inputs = document.querySelectorAll('.form-input');
    
    inputs.forEach(input => {
        // Add focus effects
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
            clearFieldError(this);
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
        
        // Add input event for real-time validation
        input.addEventListener('input', function() {
            if (this.value.trim()) {
                clearFieldError(this);
            }
        });
    });
}

function clearFieldError(field) {
    const formGroup = field.closest('.form-group');
    const errorDiv = formGroup.querySelector('.field-error');
    if (errorDiv) {
        errorDiv.remove();
    }
    field.style.borderColor = '';
}

function addKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Enter key on password field submits form
        if (e.key === 'Enter' && document.activeElement.id === 'password') {
            document.querySelector('.login-form').dispatchEvent(new Event('submit'));
        }
        
        // Ctrl/Cmd + Enter to submit form
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            document.querySelector('.login-form').dispatchEvent(new Event('submit'));
        }
        
        // Escape to clear form
        if (e.key === 'Escape') {
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            clearErrors();
        }
    });
}

function checkRememberedCredentials() {
    // In a real application, you might check for remembered credentials
    // For security reasons, we don't implement this in this demo
    const rememberedUsername = localStorage.getItem('remembered_username');
    if (rememberedUsername) {
        document.getElementById('username').value = rememberedUsername;
        document.getElementById('password').focus();
    }
}

// Add password visibility toggle
function addPasswordToggle() {
    const passwordInput = document.getElementById('password');
    const passwordGroup = passwordInput.closest('.form-group');
    
    // Create toggle button
    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.innerHTML = '👁️';
    toggleBtn.style.cssText = `
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        font-size: 16px;
        padding: 5px;
        border-radius: 4px;
        transition: background-color 0.2s ease;
    `;
    
    // Position the form group relatively
    passwordGroup.style.position = 'relative';
    
    // Add toggle functionality
    toggleBtn.addEventListener('click', function() {
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            this.innerHTML = '🙈';
        } else {
            passwordInput.type = 'password';
            this.innerHTML = '👁️';
        }
    });
    
    // Add hover effect
    toggleBtn.addEventListener('mouseenter', function() {
        this.style.backgroundColor = '#f1f5f9';
    });
    
    toggleBtn.addEventListener('mouseleave', function() {
        this.style.backgroundColor = '';
    });
    
    passwordGroup.appendChild(toggleBtn);
}

// Initialize password toggle when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    addPasswordToggle();
});

// Add form enhancement for better UX
function enhanceLoginForm() {
    const loginCard = document.querySelector('.login-card');
    
    // Add subtle entrance animation
    loginCard.style.opacity = '0';
    loginCard.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
        loginCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        loginCard.style.opacity = '1';
        loginCard.style.transform = 'translateY(0)';
    }, 100);
    
    // Add ripple effect to button
    const submitBtn = document.querySelector('.btn-primary');
    submitBtn.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            left: ${x}px;
            top: ${y}px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            transform: scale(0);
            animation: ripple 0.6s ease-out;
            pointer-events: none;
        `;
        
        this.style.position = 'relative';
        this.style.overflow = 'hidden';
        this.appendChild(ripple);
        
        setTimeout(() => ripple.remove(), 600);
    });
    
    // Add ripple animation
    if (!document.querySelector('#ripple-styles')) {
        const style = document.createElement('style');
        style.id = 'ripple-styles';
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }
}

// Initialize enhancements
document.addEventListener('DOMContentLoaded', function() {
    enhanceLoginForm();
});
