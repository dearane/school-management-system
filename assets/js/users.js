// User Management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeUserManagement();
});

function initializeUserManagement() {
    // Show/hide teacher fields based on role selection
    const roleSelect = document.querySelector('select[name="role"]');
    const teacherFields = document.getElementById('teacherFields');
    
    if (roleSelect && teacherFields) {
        roleSelect.addEventListener('change', function() {
            if (this.value === 'teacher') {
                teacherFields.style.display = 'block';
                // Note: employee_id is auto-generated, no need to make it required
            } else {
                teacherFields.style.display = 'none';
            }
        });
        
        // Initial check
        if (roleSelect.value === 'teacher') {
            teacherFields.style.display = 'block';
        }
    }
    
    // Form validation
    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', function(e) {
            if (!validateUserForm()) {
                e.preventDefault();
            }
        });
    }
    
    // Search functionality
    const searchInput = document.querySelector('.search-bar input');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performUserSearch(this.value);
            }
        });
    }
    
    // Filter functionality
    const roleFilter = document.querySelector('select[name="role"]');
    if (roleFilter) {
        roleFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
}

function validateUserForm() {
    const form = document.getElementById('userForm');
    const action = document.querySelector('input[name="form_action"]').value;
    let isValid = true;
    
    // Clear previous errors
    clearFormErrors();
    
    // Basic validation
    const requiredFields = ['first_name', 'last_name', 'email', 'role'];
    if (action === 'update_user') {
        requiredFields.push('username'); // Username is required for updates
    }
    // For create_user, username is auto-generated so not required
    requiredFields.forEach(fieldName => {
        const field = form.querySelector(`[name="${fieldName}"]`);
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        }
    });
    
    // Password validation
    const passwordField = form.querySelector('[name="password"]');
    if (action === 'create_user' && !passwordField.value.trim()) {
        showFieldError(passwordField, 'Password is required for new users');
        isValid = false;
    } else if (passwordField.value.trim() && passwordField.value.trim().length < 6) {
        showFieldError(passwordField, 'Password must be at least 6 characters long');
        isValid = false;
    }
    
    // Email validation
    const emailField = form.querySelector('[name="email"]');
    if (emailField.value.trim() && !isValidEmail(emailField.value.trim())) {
        showFieldError(emailField, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Phone validation (optional but if provided, should be valid)
    const phoneField = form.querySelector('[name="phone"]');
    if (phoneField.value.trim() && !isValidPhone(phoneField.value.trim())) {
        showFieldError(phoneField, 'Please enter a valid phone number');
        isValid = false;
    }
    
    // Teacher-specific validation
    const roleField = form.querySelector('[name="role"]');
    if (roleField.value === 'teacher') {
        // Note: employee_id is auto-generated, no validation needed
        const salaryField = form.querySelector('[name="salary"]');
        if (salaryField.value && (isNaN(salaryField.value) || parseFloat(salaryField.value) < 0)) {
            showFieldError(salaryField, 'Please enter a valid salary amount');
            isValid = false;
        }
    }
    
    if (isValid) {
        showFormLoading();
    }
    
    return isValid;
}

function showFieldError(field, message) {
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

function clearFormErrors() {
    document.querySelectorAll('.field-error').forEach(error => error.remove());
    document.querySelectorAll('.form-input, .form-select, .form-textarea').forEach(input => {
        input.style.borderColor = '';
    });
}

function showFormLoading() {
    const submitBtn = document.querySelector('#userForm button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<div class="spinner"></div> Processing...';
    
    // Reset after 10 seconds (in case of server issues)
    setTimeout(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }, 10000);
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidPhone(phone) {
    const phoneRegex = /^[\d\s\-\+\(\)]+$/;
    return phoneRegex.test(phone) && phone.replace(/\D/g, '').length >= 10;
}

function performUserSearch(query) {
    if (!query.trim()) return;
    
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('search', query);
    currentUrl.searchParams.delete('page'); // Reset to first page
    
    window.location.href = currentUrl.toString();
}

function applyFilters() {
    const roleSelect = document.querySelector('select[name="role"]');
    const searchInput = document.querySelector('input[name="search"]');
    
    const currentUrl = new URL(window.location);
    
    if (roleSelect.value) {
        currentUrl.searchParams.set('role', roleSelect.value);
    } else {
        currentUrl.searchParams.delete('role');
    }
    
    if (searchInput.value.trim()) {
        currentUrl.searchParams.set('search', searchInput.value.trim());
    } else {
        currentUrl.searchParams.delete('search');
    }
    
    currentUrl.searchParams.delete('page'); // Reset to first page
    
    window.location.href = currentUrl.toString();
}

function confirmDelete(userId, userName) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('deleteUserName').textContent = userName;
    openModal('deleteModal');
}

function showPasswordResetModal(userId) {
    document.getElementById('resetUserId').value = userId;
    openModal('passwordResetModal');
    
    // Focus on password field
    setTimeout(() => {
        document.querySelector('#passwordResetModal input[name="new_password"]').focus();
    }, 100);
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.add('active');
    
    // Add click outside to close
    setTimeout(() => {
        modal.addEventListener('click', function closeModalOnOutside(e) {
            if (e.target === modal) {
                closeModal(modalId);
                modal.removeEventListener('click', closeModalOnOutside);
            }
        });
    }, 100);
    
    // Add escape key to close
    document.addEventListener('keydown', function handleEscape(e) {
        if (e.key === 'Escape') {
            closeModal(modalId);
            document.removeEventListener('keydown', handleEscape);
        }
    });
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('active');
    
    // Clear form if it's password reset modal
    if (modalId === 'passwordResetModal') {
        modal.querySelector('form').reset();
    }
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + N for new user
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = '?action=create';
    }
    
    // Ctrl/Cmd + F for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.querySelector('.search-bar input');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.active').forEach(modal => {
            closeModal(modal.id);
        });
    }
});

// Add table row hover effects
document.addEventListener('DOMContentLoaded', function() {
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8fafc';
        });
        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });
});

// Add button ripple effects
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (this.classList.contains('btn-sm') && this.textContent.includes('Delete')) return; // Skip delete buttons
            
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
    });
});

// Add CSS for animations if not already present
if (!document.querySelector('#user-management-styles')) {
    const style = document.createElement('style');
    style.id = 'user-management-styles';
    style.textContent = `
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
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
        
        .form-group {
            position: relative;
        }
        
        .field-error {
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    `;
    document.head.appendChild(style);
}

// Auto-save draft functionality
let autoSaveTimer;
document.addEventListener('DOMContentLoaded', function() {
    const userForm = document.getElementById('userForm');
    if (userForm) {
        const inputs = userForm.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    saveFormData();
                }, 2000); // Auto-save after 2 seconds of inactivity
            });
        });
        
        // Load saved form data on page load
        loadFormData();
    }
});

function saveFormData() {
    const userForm = document.getElementById('userForm');
    if (!userForm) return;
    
    const formData = new FormData(userForm);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    localStorage.setItem('userFormDraft', JSON.stringify(data));
    
    // Show subtle save indicator
    showSaveIndicator();
}

function loadFormData() {
    const savedData = localStorage.getItem('userFormDraft');
    if (!savedData) return;
    
    try {
        const data = JSON.parse(savedData);
        const userForm = document.getElementById('userForm');
        
        Object.keys(data).forEach(key => {
            const field = userForm.querySelector(`[name="${key}"]`);
            if (field) {
                if (field.type === 'checkbox') {
                    field.checked = data[key] === '1';
                } else {
                    field.value = data[key];
                }
            }
        });
    } catch (e) {
        console.error('Error loading saved form data:', e);
    }
}

function showSaveIndicator() {
    // Remove existing indicator
    const existingIndicator = document.querySelector('.save-indicator');
    if (existingIndicator) {
        existingIndicator.remove();
    }
    
    // Create and show indicator
    const indicator = document.createElement('div');
    indicator.className = 'save-indicator';
    indicator.textContent = 'Draft saved';
    indicator.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #10b981;
        color: white;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 12px;
        z-index: 9999;
        animation: slideInRight 0.3s ease-out;
    `;
    
    document.body.appendChild(indicator);
    
    // Remove after 2 seconds
    setTimeout(() => {
        indicator.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => indicator.remove(), 300);
    }, 2000);
}

// Add slide animations
if (!document.querySelector('#slide-animations')) {
    const style = document.createElement('style');
    style.id = 'slide-animations';
    style.textContent = `
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slideOutRight {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(100px);
            }
        }
    `;
    document.head.appendChild(style);
}

// Clear saved form data when form is successfully submitted
document.addEventListener('DOMContentLoaded', function() {
    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', function() {
            localStorage.removeItem('userFormDraft');
        });
    }
});
