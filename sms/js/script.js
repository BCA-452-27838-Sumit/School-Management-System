// School Management System - JavaScript Functions
// Modern, responsive, and user-friendly interactions

// Wait for DOM to be loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all functions
    initializeTooltips();
    initializeFormValidations();
    initializeDatePickers();
    initializeFileUploads();
    initializeSearchFilters();
    initializePrintFunctions();
    initializeExportFunctions();
});

// Tooltips and hover effects
function initializeTooltips() {
    // Add tooltip functionality
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const tooltipText = this.getAttribute('data-tooltip');
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = tooltipText;
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                pointer-events: none;
                white-space: nowrap;
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            
            this.tooltip = tooltip;
        });
        
        element.addEventListener('mouseleave', function() {
            if (this.tooltip) {
                this.tooltip.remove();
                this.tooltip = null;
            }
        });
    });
}

// Form validations
function initializeFormValidations() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = this.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    showError(field, 'This field is required');
                    isValid = false;
                } else {
                    clearError(field);
                }
                
                // Roll number validation
                if (field.name === 'roll_number' && field.value) {
                    const rollNumberRegex = /^[\d\w\-]+$/;
                    if (!rollNumberRegex.test(field.value)) {
                        showError(field, 'Roll number can only contain numbers, letters, and hyphens');
                        isValid = false;
                    }
                }
                
                // Phone validation
                if (field.name === 'phone' && field.value) {
                    const phoneRegex = /^[\d\s\-\+\(\)]+$/;
                    const digitCount = (field.value.match(/\d/g) || []).length; // Count only digits
                    if (!phoneRegex.test(field.value)) {
                        showError(field, 'Phone number can only contain numbers, spaces, and symbols (+ - ( )');
                        isValid = false;
                    } else if (digitCount < 10) {
                        showError(field, 'Phone number must contain exactly 10 digits');
                        isValid = false;
                    } else if (digitCount > 10) {
                        showError(field, 'Phone number must contain exactly 10 digits');
                        isValid = false;
                    }
                }
                
                // Email validation
                if (field.type === 'email' && field.value) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value)) {
                        showError(field, 'Please enter a valid email address (e.g., user@example.com)');
                        isValid = false;
                    } else if (field.value.length > 100) {
                        showError(field, 'Email address is too long (maximum 100 characters)');
                        isValid = false;
                    }
                }
                
                // Number validation
                if (field.type === 'number' && field.value) {
                    const min = parseFloat(field.min);
                    const max = parseFloat(field.max);
                    const value = parseFloat(field.value);
                    
                    if (!isNaN(min) && value < min) {
                        showError(field, `Value must be at least ${min}`);
                        isValid = false;
                    }
                    
                    if (!isNaN(max) && value > max) {
                        showError(field, `Value must be at most ${max}`);
                        isValid = false;
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

// Show error message for form field
function showError(field, message) {
    clearError(field);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    errorDiv.style.cssText = `
        color: #e74c3c;
        font-size: 12px;
        margin-top: 5px;
    `;
    
    field.style.borderColor = '#e74c3c';
    field.parentNode.appendChild(errorDiv);
    field.errorElement = errorDiv;
}

// Clear error message for form field
function clearError(field) {
    field.style.borderColor = '';
    if (field.errorElement) {
        field.errorElement.remove();
        field.errorElement = null;
    }
}

// Date pickers
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    
    dateInputs.forEach(input => {
        // Set max date to today for attendance dates
        if (input.name === 'date' || input.id === 'date') {
            input.max = new Date().toISOString().split('T')[0];
        }
        
        // Add date formatting
        input.addEventListener('change', function() {
            if (this.value) {
                const date = new Date(this.value);
                const formattedDate = date.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                
                // Store formatted date in a data attribute
                this.setAttribute('data-formatted', formattedDate);
            }
        });
    });
}

// File upload handling
function initializeFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const maxSize = 2 * 1024 * 1024; // 2MB
            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            
            if (file) {
                // Check file size
                if (file.size > maxSize) {
                    showError(this, 'File size must be less than 2MB');
                    this.value = '';
                    return;
                }
                
                // Check file type
                if (!allowedTypes.includes(file.type)) {
                    showError(this, 'Only JPG and PNG files are allowed');
                    this.value = '';
                    return;
                }
                
                // Show file preview for images
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        showImagePreview(input, e.target.result);
                    };
                    reader.readAsDataURL(file);
                }
                
                clearError(this);
            }
        });
    });
}

// Show image preview
function showImagePreview(input, src) {
    // Remove existing preview
    const existingPreview = input.parentNode.querySelector('.image-preview');
    if (existingPreview) {
        existingPreview.remove();
    }
    
    // Create preview
    const preview = document.createElement('div');
    preview.className = 'image-preview';
    preview.style.cssText = `
        margin-top: 10px;
        text-align: center;
    `;
    
    const img = document.createElement('img');
    img.src = src;
    img.style.cssText = `
        max-width: 200px;
        max-height: 200px;
        border-radius: 8px;
        border: 1px solid #ddd;
    `;
    
    preview.appendChild(img);
    input.parentNode.appendChild(preview);
}

// Search and filter functionality
function initializeSearchFilters() {
    const searchInputs = document.querySelectorAll('input[data-search]');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const targetId = this.getAttribute('data-search');
            const targetTable = document.getElementById(targetId);
            
            if (targetTable) {
                const rows = targetTable.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            }
        });
    });
    
    // Filter dropdowns
    const filterSelects = document.querySelectorAll('select[data-filter]');
    
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            const filterValue = this.value;
            const filterColumn = this.getAttribute('data-filter');
            const targetId = this.getAttribute('data-target');
            const targetTable = document.getElementById(targetId);
            
            if (targetTable) {
                const rows = targetTable.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    if (filterValue === '') {
                        row.style.display = '';
                    } else {
                        const cellIndex = Array.from(row.parentNode.previousElementSibling.querySelectorAll('th'))
                            .findIndex(th => th.textContent.toLowerCase().includes(filterColumn));
                        
                        if (cellIndex >= 0) {
                            const cellText = row.cells[cellIndex].textContent.toLowerCase();
                            row.style.display = cellText.includes(filterValue.toLowerCase()) ? '' : 'none';
                        }
                    }
                });
            }
        });
    });
}

// Print functionality
function initializePrintFunctions() {
    const printButtons = document.querySelectorAll('[data-print]');
    
    printButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-print');
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                const printWindow = window.open('', '_blank');
                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Print Report</title>
                        <style>
                            body { font-family: Arial, sans-serif; margin: 20px; }
                            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                            th { background-color: #f5f5f5; }
                            .header { text-align: center; margin-bottom: 30px; }
                            .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #666; }
                        </style>
                    </head>
                    <body>
                        <div class="header">
                            <h1>School Management System</h1>
                            <p>Generated on: ${new Date().toLocaleDateString()}</p>
                        </div>
                        ${targetElement.innerHTML}
                        <div class="footer">
                            <p>Confidential - School Management System</p>
                        </div>
                    </body>
                    </html>
                `);
                printWindow.document.close();
                printWindow.print();
            }
        });
    });
}

// Export functionality
function initializeExportFunctions() {
    const exportButtons = document.querySelectorAll('[data-export]');
    
    exportButtons.forEach(button => {
        button.addEventListener('click', function() {
            const exportType = this.getAttribute('data-export');
            const targetId = this.getAttribute('data-target');
            const targetTable = document.getElementById(targetId);
            
            if (targetTable) {
                if (exportType === 'csv') {
                    exportTableToCSV(targetTable);
                } else if (exportType === 'excel') {
                    exportTableToExcel(targetTable);
                }
            }
        });
    });
}

// Export table to CSV
function exportTableToCSV(table) {
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    // Get headers
    const headers = Array.from(rows[0].querySelectorAll('th')).map(th => th.textContent.trim());
    csv.push(headers.join(','));
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = Array.from(row.querySelectorAll('td')).map(td => {
            let text = td.textContent.trim();
            // Escape commas and quotes
            if (text.includes(',') || text.includes('"')) {
                text = `"${text.replace(/"/g, '""')}"`;
            }
            return text;
        });
        csv.push(cells.join(','));
    }
    
    // Create and download CSV file
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `export_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Export table to Excel (simplified version)
function exportTableToExcel(table) {
    // For simplicity, we'll export as CSV which can be opened in Excel
    exportTableToCSV(table);
}

// Auto-resize textareas
function autoResizeTextarea(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
}

// Initialize auto-resize for all textareas
document.addEventListener('DOMContentLoaded', function() {
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        autoResizeTextarea(textarea);
        textarea.addEventListener('input', () => autoResizeTextarea(textarea));
    });
});

// Confirmation dialogs
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Loading states
function showLoading(element) {
    element.disabled = true;
    const originalText = element.textContent;
    element.textContent = 'Loading...';
    element.setAttribute('data-original-text', originalText);
    
    return function hideLoading() {
        element.disabled = false;
        element.textContent = element.getAttribute('data-original-text');
        element.removeAttribute('data-original-text');
    };
}

// Toast notifications
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    `;
    
    // Set background color based on type
    const colors = {
        success: '#27ae60',
        error: '#e74c3c',
        warning: '#f39c12',
        info: '#3498db'
    };
    toast.style.backgroundColor = colors[type] || colors.info;
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .field-error {
        animation: shake 0.3s ease;
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
`;
document.head.appendChild(style);

// Utility functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatNumber(number) {
    return new Intl.NumberFormat('en-US').format(number);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + P for print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        const printButton = document.querySelector('[data-print]');
        if (printButton) {
            printButton.click();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.active');
        modals.forEach(modal => {
            modal.classList.remove('active');
        });
    }
});

// Progress indicators
function updateProgress(element, percent) {
    element.style.width = percent + '%';
    element.setAttribute('aria-valuenow', percent);
    
    // Add color based on percentage
    if (percent >= 80) {
        element.style.backgroundColor = '#27ae60';
    } else if (percent >= 60) {
        element.style.backgroundColor = '#f39c12';
    } else {
        element.style.backgroundColor = '#e74c3c';
    }
}

// Tab functionality
function initializeTabs() {
    const tabButtons = document.querySelectorAll('[data-tab]');
    const tabContents = document.querySelectorAll('[data-tab-content]');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all buttons and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active class to clicked button and corresponding content
            this.classList.add('active');
            const targetContent = document.querySelector(`[data-tab-content="${targetTab}"]`);
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });
}

// Initialize tabs when DOM is ready
document.addEventListener('DOMContentLoaded', initializeTabs);

// Responsive table handling
function handleResponsiveTables() {
    const tables = document.querySelectorAll('.table-container table');
    
    tables.forEach(table => {
        const wrapper = table.parentElement;
        if (wrapper.scrollWidth > wrapper.clientWidth) {
            wrapper.classList.add('scrollable');
        }
    });
}

// Handle responsive tables on resize
window.addEventListener('resize', debounce(handleResponsiveTables, 250));
document.addEventListener('DOMContentLoaded', handleResponsiveTables);

// Global error handler
window.addEventListener('error', function(e) {
    console.error('JavaScript error:', e.error);
    // In production, you might want to send this to an error tracking service
});

// Performance monitoring
function logPerformance() {
    if (window.performance && window.performance.timing) {
        const loadTime = window.performance.timing.loadEventEnd - window.performance.timing.navigationStart;
        console.log(`Page load time: ${loadTime}ms`);
    }
}

// Log performance when page is fully loaded
window.addEventListener('load', logPerformance);

// Service Worker registration (for PWA capabilities)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        // Uncomment this when you have a service worker
        // navigator.serviceWorker.register('/sw.js').then(function(registration) {
        //     console.log('SW registered: ', registration);
        // }).catch(function(registrationError) {
        //     console.log('SW registration failed: ', registrationError);
        // });
    });
}

// Mobile Menu Toggle Functionality
function initializeMobileMenu() {
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (mobileMenuToggle && sidebar) {
        mobileMenuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            
            // Prevent body scroll when menu is open on mobile
            if (sidebar.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });
        
        // Close menu when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 767) {
                if (!sidebar.contains(e.target) && !mobileMenuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                    document.body.style.overflow = '';
                }
            }
        });
        
        // Close menu on window resize if switching to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 767) {
                sidebar.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    }
}

// Initialize mobile menu when DOM is ready
document.addEventListener('DOMContentLoaded', initializeMobileMenu);

// Close mobile menu when clicking on navigation links
function closeMobileMenuOnLinkClick() {
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    const sidebar = document.getElementById('sidebar');
    
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 767) {
                sidebar.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
}

// Initialize link click handlers
document.addEventListener('DOMContentLoaded', closeMobileMenuOnLinkClick);

// Enhanced touch support for mobile devices
function initializeTouchSupport() {
    if ('ontouchstart' in window) {
        document.body.classList.add('touch-device');
        
        // Add touch feedback to interactive elements
        const interactiveElements = document.querySelectorAll('button, .btn, .sidebar-menu a, .card');
        interactiveElements.forEach(element => {
            element.addEventListener('touchstart', function() {
                this.style.transform = 'scale(0.98)';
            });
            
            element.addEventListener('touchend', function() {
                this.style.transform = '';
            });
        });
    }
}

// Initialize touch support
document.addEventListener('DOMContentLoaded', initializeTouchSupport);

// Responsive image handling
function initializeResponsiveImages() {
    const images = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    }
}

// Initialize responsive images
document.addEventListener('DOMContentLoaded', initializeResponsiveImages);

// Responsive navigation enhancements
function enhanceResponsiveNavigation() {
    const header = document.querySelector('.header');
    const headerLeft = document.querySelector('.header-left');
    const headerRight = document.querySelector('.header-right');
    
    if (header && headerLeft && headerRight) {
        // Adjust header layout on small screens
        function adjustHeaderLayout() {
            if (window.innerWidth <= 480) {
                headerLeft.style.flex = '1';
                headerRight.style.gap = '10px';
            } else if (window.innerWidth <= 767) {
                headerLeft.style.flex = '1';
                headerRight.style.gap = '15px';
            } else {
                headerLeft.style.flex = '';
                headerRight.style.gap = '';
            }
        }
        
        adjustHeaderLayout();
        window.addEventListener('resize', debounce(adjustHeaderLayout, 250));
    }
}

// Initialize responsive navigation
document.addEventListener('DOMContentLoaded', enhanceResponsiveNavigation);

// Responsive form enhancements
function enhanceResponsiveForms() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Add floating labels for mobile
        const formGroups = form.querySelectorAll('.form-group');
        formGroups.forEach(group => {
            const input = group.querySelector('input, select, textarea');
            const label = group.querySelector('label');
            
            if (input && label && window.innerWidth <= 767) {
                // Add floating label behavior
                input.addEventListener('focus', () => {
                    label.style.transform = 'translateY(-25px) scale(0.85)';
                    label.style.color = '#667eea';
                });
                
                input.addEventListener('blur', () => {
                    if (!input.value) {
                        label.style.transform = '';
                        label.style.color = '';
                    }
                });
                
                // Check initial state
                if (input.value) {
                    label.style.transform = 'translateY(-25px) scale(0.85)';
                }
            }
        });
    });
}

// Initialize responsive forms
document.addEventListener('DOMContentLoaded', enhanceResponsiveForms);

// Responsive table enhancements
function enhanceResponsiveTables() {
    const tables = document.querySelectorAll('.data-table');
    
    tables.forEach(table => {
        // Add mobile table headers
        if (window.innerWidth <= 767) {
            const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, index) => {
                    if (headers[index]) {
                        cell.setAttribute('data-label', headers[index]);
                    }
                });
            });
        }
    });
}

// Initialize responsive tables
document.addEventListener('DOMContentLoaded', enhanceResponsiveTables);
window.addEventListener('resize', debounce(enhanceResponsiveTables, 250));

// Responsive card grid adjustments
function adjustResponsiveGrids() {
    const grids = document.querySelectorAll('.stats-grid, .card-grid, .form-row');
    
    grids.forEach(grid => {
        const isSmallScreen = window.innerWidth <= 767;
        const isTablet = window.innerWidth > 767 && window.innerWidth <= 1023;
        
        if (grid.classList.contains('stats-grid')) {
            if (isSmallScreen) {
                grid.style.gridTemplateColumns = '1fr';
            } else if (isTablet) {
                grid.style.gridTemplateColumns = 'repeat(2, 1fr)';
            } else {
                grid.style.gridTemplateColumns = ''; // Reset to CSS default
            }
        }
        
        if (grid.classList.contains('form-row') && isSmallScreen) {
            grid.style.flexDirection = 'column';
            grid.style.gap = '0';
        }
    });
}

// Initialize responsive grids
document.addEventListener('DOMContentLoaded', adjustResponsiveGrids);
window.addEventListener('resize', debounce(adjustResponsiveGrids, 250));

// Responsive modal adjustments
function adjustResponsiveModals() {
    const modals = document.querySelectorAll('.modal-content');
    
    modals.forEach(modal => {
        const isSmallScreen = window.innerWidth <= 767;
        
        if (isSmallScreen) {
            modal.style.width = '95%';
            modal.style.margin = '20px';
            modal.style.maxHeight = 'calc(100vh - 40px)';
        } else {
            modal.style.width = ''; // Reset to CSS default
            modal.style.margin = ''; // Reset to CSS default
            modal.style.maxHeight = ''; // Reset to CSS default
        }
    });
}

// Initialize responsive modals
document.addEventListener('DOMContentLoaded', adjustResponsiveModals);
window.addEventListener('resize', debounce(adjustResponsiveModals, 250));

// Responsive sidebar adjustments
function adjustResponsiveSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebar && mainContent) {
        const isSmallScreen = window.innerWidth <= 767;
        const isTablet = window.innerWidth > 767 && window.innerWidth <= 1023;
        
        if (isSmallScreen) {
            sidebar.style.position = 'fixed';
            sidebar.style.transform = 'translateX(-100%)';
            mainContent.style.marginLeft = '0';
        } else if (isTablet) {
            sidebar.style.position = 'fixed';
            sidebar.style.transform = 'translateX(0)';
            sidebar.style.width = '250px';
            mainContent.style.marginLeft = '250px';
        } else {
            sidebar.style.position = 'fixed';
            sidebar.style.transform = 'translateX(0)';
            sidebar.style.width = ''; // Reset to CSS default
            mainContent.style.marginLeft = ''; // Reset to CSS default
        }
    }
}

// Initialize responsive sidebar
document.addEventListener('DOMContentLoaded', adjustResponsiveSidebar);
window.addEventListener('resize', debounce(adjustResponsiveSidebar, 250));

// Responsive typography adjustments
function adjustResponsiveTypography() {
    const isSmallScreen = window.innerWidth <= 767;
    const isTablet = window.innerWidth > 767 && window.innerWidth <= 1023;
    
    // Adjust font sizes based on screen size
    const root = document.documentElement;
    if (isSmallScreen) {
        root.style.fontSize = '14px';
    } else if (isTablet) {
        root.style.fontSize = '15px';
    } else {
        root.style.fontSize = '16px'; // Default
    }
}

// Initialize responsive typography
document.addEventListener('DOMContentLoaded', adjustResponsiveTypography);
window.addEventListener('resize', debounce(adjustResponsiveTypography, 250));

// Performance optimization for responsive features
const responsiveDebounce = debounce(function() {
    adjustResponsiveGrids();
    adjustResponsiveTables();
    adjustResponsiveModals();
    adjustResponsiveSidebar();
    adjustResponsiveTypography();
    enhanceResponsiveNavigation();
}, 100);

window.addEventListener('resize', responsiveDebounce);

// Add responsive CSS classes dynamically
function addResponsiveClasses() {
    const width = window.innerWidth;
    const body = document.body;
    
    // Remove existing responsive classes
    body.classList.remove('mobile', 'tablet', 'desktop', 'large-desktop');
    
    // Add appropriate class based on screen size
    if (width <= 767) {
        body.classList.add('mobile');
    } else if (width <= 1023) {
        body.classList.add('tablet');
    } else if (width <= 1199) {
        body.classList.add('desktop');
    } else {
        body.classList.add('large-desktop');
    }
}

// Initialize responsive classes
document.addEventListener('DOMContentLoaded', addResponsiveClasses);
window.addEventListener('resize', debounce(addResponsiveClasses, 100));
