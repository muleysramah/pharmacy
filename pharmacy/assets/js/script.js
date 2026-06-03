/**
 * PHARMACY POS SYSTEM - MAIN JAVASCRIPT
 * Global functions and utilities
 */

// ============================================
// GLOBAL VARIABLES
// ============================================
let cart = [];
let currentUser = null;

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Show loading spinner
 */
function showLoading() {
    let spinner = document.querySelector('.spinner-overlay');
    if (!spinner) {
        spinner = document.createElement('div');
        spinner.className = 'spinner-overlay';
        spinner.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(spinner);
    }
    spinner.classList.add('show');
}

/**
 * Hide loading spinner
 */
function hideLoading() {
    const spinner = document.querySelector('.spinner-overlay');
    if (spinner) {
        spinner.classList.remove('show');
    }
}

/**
 * Show notification toast
 * @param {string} message - Message to display
 * @param {string} type - Type: success, error, warning, info
 */
function showNotification(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.style.position = 'fixed';
        container.style.bottom = '20px';
        container.style.right = '20px';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0 fade-in-up`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="fas ${getIconForType(type)} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    document.getElementById('toast-container').appendChild(toast);
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

/**
 * Get icon for notification type
 * @param {string} type - Notification type
 * @returns {string} - FontAwesome icon class
 */
function getIconForType(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        case 'info': return 'fa-info-circle';
        default: return 'fa-bell';
    }
}

/**
 * Format currency
 * @param {number} amount - Amount to format
 * @returns {string} - Formatted currency string
 */
function formatCurrency(amount) {
    return 'GHS ' + parseFloat(amount).toFixed(2);
}

/**
 * Format date
 * @param {string} dateString - Date string
 * @returns {string} - Formatted date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-GH', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Generate random invoice number
 * @returns {string} - Invoice number
 */
function generateInvoiceNumber() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const random = Math.floor(Math.random() * 10000);
    return `INV-${year}${month}${day}-${random}`;
}

/**
 * Validate email format
 * @param {string} email - Email to validate
 * @returns {boolean} - Is valid email
 */
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Validate phone number (Ghana format)
 * @param {string} phone - Phone number to validate
 * @returns {boolean} - Is valid phone
 */
function validatePhone(phone) {
    const re = /^(0[2-9]\d{8})$/;
    return re.test(phone);
}

/**
 * Debounce function for search inputs
 * @param {Function} func - Function to debounce
 * @param {number} delay - Delay in milliseconds
 * @returns {Function} - Debounced function
 */
function debounce(func, delay = 300) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), delay);
    };
}

/**
 * Print receipt
 * @param {string} elementId - ID of element to print
 */
function printReceipt(elementId) {
    const printContent = document.getElementById(elementId).innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

/**
 * Export table to CSV
 * @param {string} tableId - Table ID to export
 * @param {string} filename - CSV filename
 */
function exportToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    rows.forEach(row => {
        const rowData = [];
        const cols = row.querySelectorAll('td, th');
        cols.forEach(col => {
            let text = col.innerText;
            text = text.replace(/,/g, ' '); // Remove commas
            rowData.push(`"${text}"`);
        });
        csv.push(rowData.join(','));
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
    showNotification('Export completed!', 'success');
}

/**
 * Copy to clipboard
 * @param {string} text - Text to copy
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copied to clipboard!', 'success');
    }).catch(() => {
        showNotification('Failed to copy', 'error');
    });
}

/**
 * Get URL parameters
 * @returns {Object} - URL parameters object
 */
function getUrlParams() {
    const params = {};
    const queryString = window.location.search.substring(1);
    const pairs = queryString.split('&');
    
    pairs.forEach(pair => {
        const [key, value] = pair.split('=');
        if (key) {
            params[decodeURIComponent(key)] = decodeURIComponent(value || '');
        }
    });
    
    return params;
}

/**
 * Set cookie
 * @param {string} name - Cookie name
 * @param {string} value - Cookie value
 * @param {number} days - Days to expire
 */
function setCookie(name, value, days = 7) {
    const date = new Date();
    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
    document.cookie = `${name}=${value};expires=${date.toUTCString()};path=/`;
}

/**
 * Get cookie
 * @param {string} name - Cookie name
 * @returns {string|null} - Cookie value or null
 */
function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
}

/**
 * Delete cookie
 * @param {string} name - Cookie name
 */
function deleteCookie(name) {
    document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/`;
}

// ============================================
// CART FUNCTIONS (for POS)
// ============================================

/**
 * Add item to cart
 * @param {Object} item - Item to add
 */
function addToCartFunction(item) {
    const existing = cart.find(i => i.id === item.id);
    
    if (existing) {
        existing.quantity += item.quantity;
    } else {
        cart.push(item);
    }
    
    updateCartDisplay();
    showNotification(`${item.name} added to cart`, 'success');
}

/**
 * Update cart display
 */
function updateCartDisplay() {
    const cartContainer = document.getElementById('cartItems');
    if (!cartContainer) return;
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<p class="text-muted text-center">No items in cart</p>';
        updateCartTotals();
        return;
    }
    
    let html = '<div class="cart-items">';
    let subtotal = 0;
    
    cart.forEach((item, index) => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        
        html += `
            <div class="cart-item">
                <div class="row align-items-center">
                    <div class="col-5">
                        <strong>${item.name}</strong>
                    </div>
                    <div class="col-2">
                        <input type="number" class="form-control form-control-sm" 
                               value="${item.quantity}" min="1" 
                               onchange="updateQuantity(${index}, this.value)">
                    </div>
                    <div class="col-2">
                        GHS ${item.price.toFixed(2)}
                    </div>
                    <div class="col-2">
                        GHS ${itemTotal.toFixed(2)}
                    </div>
                    <div class="col-1">
                        <button class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    cartContainer.innerHTML = html;
    updateCartTotals();
}

/**
 * Update cart totals
 */
function updateCartTotals() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.price * item.quantity;
    });
    
    const discount = parseFloat(document.getElementById('discount')?.value) || 0;
    const tax = subtotal * 0.1;
    const total = subtotal + tax - discount;
    
    document.getElementById('subtotal').innerText = subtotal.toFixed(2);
    document.getElementById('tax').innerText = tax.toFixed(2);
    document.getElementById('total').innerText = total.toFixed(2);
    
    if (document.getElementById('discountAmount')) {
        document.getElementById('discountAmount').innerText = discount.toFixed(2);
    }
}

/**
 * Update quantity in cart
 * @param {number} index - Cart index
 * @param {number} quantity - New quantity
 */
function updateQuantity(index, quantity) {
    quantity = parseInt(quantity);
    if (quantity <= 0) {
        cart.splice(index, 1);
    } else {
        cart[index].quantity = quantity;
    }
    updateCartDisplay();
}

/**
 * Remove item from cart
 * @param {number} index - Cart index
 */
function removeFromCart(index) {
    const item = cart[index];
    if (confirm(`Remove ${item.name} from cart?`)) {
        cart.splice(index, 1);
        updateCartDisplay();
        showNotification('Item removed from cart', 'info');
    }
}

/**
 * Clear entire cart
 */
function clearCart() {
    if (confirm('Clear all items from cart?')) {
        cart = [];
        updateCartDisplay();
        showNotification('Cart cleared', 'info');
    }
}

// ============================================
// SEARCH FUNCTIONALITY
// ============================================

/**
 * Search products
 * @param {string} searchTerm - Search term
 * @param {string} searchField - Field to search
 */
function searchProducts(searchTerm, searchField = 'name') {
    const products = document.querySelectorAll('.product-item');
    const term = searchTerm.toLowerCase();
    
    products.forEach(product => {
        const value = product.getAttribute(`data-${searchField}`).toLowerCase();
        if (value.includes(term)) {
            product.style.display = '';
        } else {
            product.style.display = 'none';
        }
    });
}

/**
 * Filter by category
 * @param {number} categoryId - Category ID
 */
function filterByCategory(categoryId) {
    const products = document.querySelectorAll('.product-item');
    
    products.forEach(product => {
        const productCategory = product.getAttribute('data-category');
        if (categoryId === 'all' || productCategory == categoryId) {
            product.style.display = '';
        } else {
            product.style.display = 'none';
        }
    });
    
    // Update active button
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}

// ============================================
// DATA TABLE INITIALIZATION
// ============================================

/**
 * Initialize DataTable
 * @param {string} tableId - Table ID
 * @param {Object} options - DataTable options
 */
function initDataTable(tableId, options = {}) {
    if ($.fn.DataTable) {
        const defaultOptions = {
            pageLength: 25,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        };
        
        const mergedOptions = { ...defaultOptions, ...options };
        return $(`#${tableId}`).DataTable(mergedOptions);
    }
    return null;
}

// ============================================
// FORM VALIDATION
// ============================================

/**
 * Validate form
 * @param {HTMLFormElement} form - Form element
 * @returns {boolean} - Is valid
 */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('[required]');
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
        
        // Email validation
        if (input.type === 'email' && input.value) {
            if (!validateEmail(input.value)) {
                input.classList.add('is-invalid');
                isValid = false;
            }
        }
        
        // Phone validation
        if (input.type === 'tel' && input.value) {
            if (!validatePhone(input.value)) {
                input.classList.add('is-invalid');
                isValid = false;
            }
        }
    });
    
    return isValid;
}

// ============================================
// DOCUMENT READY
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert && alert.remove) {
                alert.remove();
            }
        }, 5000);
    });
    
    // Add fade-in animation to main content
    const mainContent = document.querySelector('.main-content');
    if (mainContent) {
        mainContent.classList.add('fade-in');
    }
    
    // Initialize tooltips
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    if (tooltips.length && bootstrap.Tooltip) {
        tooltips.forEach(tooltip => new bootstrap.Tooltip(tooltip));
    }
    
    // Initialize popovers
    const popovers = document.querySelectorAll('[data-bs-toggle="popover"]');
    if (popovers.length && bootstrap.Popover) {
        popovers.forEach(popover => new bootstrap.Popover(popover));
    }
});

// ============================================
// SERVICE WORKER FOR OFFLINE SUPPORT (Optional)
// ============================================
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').then(registration => {
            console.log('ServiceWorker registered');
        }).catch(err => {
            console.log('ServiceWorker registration failed:', err);
        });
    });
}