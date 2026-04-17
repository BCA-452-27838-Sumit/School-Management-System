/**
 * JavaScript validation for School Management System
 * Provides instant client-side validation feedback
 */

// Validation patterns
const VALIDATION_PATTERNS = {
    name: {
        pattern: /^[a-zA-Z\s]+$/,
        message: 'Name can only contain letters and spaces (no numbers or special characters)',
        minLength: 2,
        maxLength: 50
    },
    parentName: {
        pattern: /^[a-zA-Z\s]+$/,
        message: 'Parent name can only contain letters and spaces (no numbers, special characters, or negative values)',
        minLength: 2,
        maxLength: 50
    },
    phone: {
        pattern: /^[0-9]{10}$/,
        message: 'Phone number must contain exactly 10 digits',
        startsWith: /^[6-9]/,
        startsWithMessage: 'Phone number must start with 6, 7, 8, or 9'
    },
    email: {
        pattern: /^[a-zA-Z0-9._\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/,
        message: 'Please enter a valid email address (e.g., user@example.com)',
        maxLength: 100
    },
    username: {
        pattern: /^[a-zA-Z0-9_\-]+$/,
        message: 'Username can only contain letters, numbers, underscores, and hyphens',
        minLength: 3,
        maxLength: 20
    },
    password: {
        minLength: 6,
        maxLength: 50,
        message: 'Password must be at least 6 characters long'
    },
    rollNumber: {
        pattern: /^[a-zA-Z0-9\-]+$/,
        message: 'Roll number can only contain letters, numbers, and hyphens',
        maxLength: 20
    },
    qualification: {
        pattern: /^[a-zA-Z0-9\s\.\,\-]+$/,
        message: 'Qualification can only contain letters, numbers, spaces, dots, commas, and hyphens',
        minLength: 2,
        maxLength: 100
    },
    experience: {
        pattern: /^[a-zA-Z0-9\s\+\-]+$/,
        message: 'Experience can only contain letters, numbers, spaces, plus, and hyphens',
        minLength: 1,
        maxLength: 50
    },
    address: {
        minLength: 5,
        maxLength: 200,
        message: 'Address must be between 5 and 200 characters'
    }
};

/**
 * Validate a single field
 */
function validateField(field, value) {
    const fieldName = field.toLowerCase().replace('_', '');
    let rules = null;
    
    // Determine validation rules based on field name
    if (fieldName.includes('first') || fieldName.includes('last') || 
        fieldName.includes('father') || fieldName.includes('mother')) {
        rules = VALIDATION_PATTERNS.name;
    } else if (fieldName === 'phone') {
        rules = VALIDATION_PATTERNS.phone;
    } else if (fieldName === 'email') {
        rules = VALIDATION_PATTERNS.email;
    } else if (fieldName === 'username') {
        rules = VALIDATION_PATTERNS.username;
    } else if (fieldName === 'password') {
        rules = VALIDATION_PATTERNS.password;
    } else if (fieldName.includes('roll')) {
        rules = VALIDATION_PATTERNS.rollNumber;
    } else if (fieldName.includes('qualification')) {
        rules = VALIDATION_PATTERNS.qualification;
    } else if (fieldName.includes('experience')) {
        rules = VALIDATION_PATTERNS.experience;
    } else if (fieldName === 'address') {
        rules = VALIDATION_PATTERNS.address;
    }
    
    if (!rules) {
        return { valid: true, message: '' };
    }
    
    // Check if field is required
    const isRequired = field.includes('first_name') || field.includes('last_name') || 
                      field === 'username' || field === 'password';
    
    // Check if empty
    if (!value.trim()) {
        if (isRequired) {
            return { valid: false, message: 'This field is required' };
        } else {
            return { valid: true, message: '' };
        }
    }
    
    // Check minimum length
    if (rules.minLength && value.length < rules.minLength) {
        return { valid: false, message: rules.message || `Must be at least ${rules.minLength} characters long` };
    }
    
    // Check maximum length
    if (rules.maxLength && value.length > rules.maxLength) {
        return { valid: false, message: `Must not exceed ${rules.maxLength} characters` };
    }
    
    // Check pattern
    if (rules.pattern && !rules.pattern.test(value)) {
        return { valid: false, message: rules.message };
    }
    
    // Check starts with pattern (for phone numbers)
    if (rules.startsWith && !rules.startsWith.test(value)) {
        return { valid: false, message: rules.startsWithMessage };
    }
    
    return { valid: true, message: '' };
}

/**
 * Show validation feedback for a field
 */
function showFieldFeedback(inputElement, isValid, message) {
    // Remove existing feedback
    const existingFeedback = inputElement.parentNode.querySelector('.validation-feedback');
    if (existingFeedback) {
        existingFeedback.remove();
    }
    
    // Remove existing classes
    inputElement.classList.remove('is-valid', 'is-invalid');
    
    if (!isValid) {
        // Add invalid class
        inputElement.classList.add('is-invalid');
        
        // Create error message
        const feedback = document.createElement('div');
        feedback.className = 'validation-feedback invalid-feedback';
        feedback.textContent = message;
        feedback.style.color = '#dc3545';
        feedback.style.fontSize = '0.875rem';
        feedback.style.marginTop = '0.25rem';
        
        inputElement.parentNode.appendChild(feedback);
    } else if (message) {
        // Add valid class
        inputElement.classList.add('is-valid');
        
        // Create success message
        const feedback = document.createElement('div');
        feedback.className = 'validation-feedback valid-feedback';
        feedback.textContent = message;
        feedback.style.color = '#28a745';
        feedback.style.fontSize = '0.875rem';
        feedback.style.marginTop = '0.25rem';
        
        inputElement.parentNode.appendChild(feedback);
    }
}

/**
 * Setup validation for a form
 */
function setupFormValidation(formId) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    // Add input event listeners for real-time validation
    const inputs = form.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        if (input.type === 'file' || input.type === 'hidden') return;
        
        input.addEventListener('blur', function() {
            const validation = validateField(this.name || this.id, this.value);
            showFieldFeedback(this, validation.valid, validation.message);
        });
        
        input.addEventListener('input', function() {
            // Clear validation feedback on input
            const existingFeedback = this.parentNode.querySelector('.validation-feedback');
            if (existingFeedback) {
                existingFeedback.remove();
            }
            this.classList.remove('is-invalid', 'is-valid');
        });
    });
    
    // Add form submit validation
    form.addEventListener('submit', function(e) {
        let isValid = true;
        const errors = [];
        
        inputs.forEach(input => {
            if (input.type === 'file' || input.type === 'hidden') return;
            
            const validation = validateField(input.name || input.id, input.value);
            if (!validation.valid) {
                isValid = false;
                errors.push(`${input.name || input.id}: ${validation.message}`);
                showFieldFeedback(input, false, validation.message);
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            
            // Show overall error message
            showFormError(form, errors.join('<br>'));
            
            // Scroll to first error
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
}

/**
 * Show form-level error message
 */
function showFormError(form, message) {
    // Remove existing form error
    const existingError = form.querySelector('.form-error');
    if (existingError) {
        existingError.remove();
    }
    
    // Create error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'form-error alert alert-danger';
    errorDiv.innerHTML = `
        <strong>Please correct the following errors:</strong><br>
        ${message}
    `;
    errorDiv.style.marginBottom = '1rem';
    
    // Insert at the beginning of the form
    form.insertBefore(errorDiv, form.firstChild);
    
    // Auto-remove after 10 seconds
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.remove();
        }
    }, 10000);
}

/**
 * Format phone number as user types
 */
function formatPhoneNumber(input) {
    // Remove all non-digit characters
    let value = input.value.replace(/\D/g, '');
    
    // Limit to 10 digits
    if (value.length > 10) {
        value = value.substring(0, 10);
    }
    
    input.value = value;
}

/**
 * Setup phone number formatting
 */
function setupPhoneFormatting() {
    const phoneInputs = document.querySelectorAll('input[type="tel"], input[name*="phone"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            formatPhoneNumber(this);
        });
        
        input.addEventListener('keydown', function(e) {
            // Allow backspace, delete, tab, escape, enter
            if ([8, 9, 27, 13].indexOf(e.keyCode) !== -1 ||
                // Allow: Ctrl+A, Command+A
                (e.keyCode === 65 && (e.ctrlKey === true || e.metaKey === true)) ||
                // Allow: home, end, left, right, down, up
                (e.keyCode >= 35 && e.keyCode <= 40)) {
                return;
            }
            
            // Ensure that it is a number and stop the keypress
            if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Initialize all validation when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function() {
    // Setup validation for student forms
    setupFormValidation('studentForm');
    setupFormValidation('addStudentForm');
    setupFormValidation('editStudentForm');
    
    // Setup validation for teacher forms
    setupFormValidation('addTeacherForm');
    setupFormValidation('editTeacherForm');
    
    // Setup phone number formatting
    setupPhoneFormatting();
});

// Export functions for use in other scripts
window.ValidationHelper = {
    validateField,
    showFieldFeedback,
    setupFormValidation,
    formatPhoneNumber
};
