// Main JavaScript file for Pipe Asset Management System

// Global variables
let currentUser = null;
let notifications = [];

// Initialize application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    loadNotifications();
    setupEventListeners();
    setupFormValidation();
});

// Initialize application
function initializeApp() {
    // Add loading animation to buttons
    setupLoadingButtons();
    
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
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
}

// Setup loading buttons
function setupLoadingButtons() {
    document.querySelectorAll('.btn-loading').forEach(function(btn) {
        btn.addEventListener('click', function() {
            showButtonLoading(this);
        });
    });
}

// Show loading state on button
function showButtonLoading(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="loading-spinner"></span> Loading...';
    button.disabled = true;
    
    // Reset after 3 seconds (failsafe)
    setTimeout(function() {
        button.innerHTML = originalText;
        button.disabled = false;
    }, 3000);
}

// Setup global event listeners
function setupEventListeners() {
    // Confirm delete actions
    document.querySelectorAll('.btn-delete').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                e.preventDefault();
                return false;
            }
        });
    });
    
    // Auto-format number inputs
    document.querySelectorAll('input[type="number"]').forEach(function(input) {
        input.addEventListener('input', function() {
            formatNumberInput(this);
        });
    });
    
    // Auto-uppercase certain inputs
    document.querySelectorAll('.text-uppercase').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    });
    
    // Setup search functionality
    setupSearchFeature();
}

// Format number inputs
function formatNumberInput(input) {
    if (input.classList.contains('currency')) {
        // Format as currency
        let value = input.value.replace(/[^\d]/g, '');
        if (value) {
            input.value = new Intl.NumberFormat('id-ID').format(value);
        }
    }
}

// Setup search feature
function setupSearchFeature() {
    const searchInputs = document.querySelectorAll('.search-input');
    
    searchInputs.forEach(function(input) {
        let searchTimeout;
        
        input.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;
            const target = this.dataset.target;
            
            searchTimeout = setTimeout(function() {
                performSearch(query, target);
            }, 500);
        });
    });
}

// Perform search
function performSearch(query, target) {
    if (query.length < 2) return;
    
    fetch('../api/api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=search&query=${encodeURIComponent(query)}&target=${target}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.results, target);
        }
    })
    .catch(error => {
        console.error('Search error:', error);
    });
}

// Display search results
function displaySearchResults(results, target) {
    const resultsContainer = document.getElementById(target + '-results');
    if (!resultsContainer) return;
    
    let html = '';
    results.forEach(function(item) {
        html += `
            <div class="search-result-item" onclick="selectSearchResult('${target}', '${item.id}', '${item.text}')">
                ${item.text}
            </div>
        `;
    });
    
    resultsContainer.innerHTML = html;
    resultsContainer.style.display = results.length > 0 ? 'block' : 'none';
}

// Select search result
function selectSearchResult(target, id, text) {
    const input = document.querySelector(`.search-input[data-target="${target}"]`);
    if (input) {
        input.value = text;
        input.dataset.selectedId = id;
    }
    
    const resultsContainer = document.getElementById(target + '-results');
    if (resultsContainer) {
        resultsContainer.style.display = 'none';
    }
}

// Form validation setup
function setupFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            form.classList.add('was-validated');
        });
    });
}

// Load notifications
function loadNotifications() {
    fetch('../api/api.php?action=get_notifications')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            notifications = data.notifications;
            displayNotifications();
        }
    })
    .catch(error => {
        console.error('Notification error:', error);
    });
}

// Display notifications
function displayNotifications() {
    const notificationContainer = document.getElementById('notifications');
    if (!notificationContainer || notifications.length === 0) return;
    
    let html = '';
    notifications.forEach(function(notification) {
        html += `
            <div class="alert alert-${notification.type} alert-dismissible fade show" role="alert">
                <i class="fas fa-${notification.icon}"></i> ${notification.message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    });
    
    notificationContainer.innerHTML = html;
}

// Utility functions
function showAlert(message, type = 'info') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    const alertContainer = document.getElementById('alert-container') || document.body;
    alertContainer.insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto-hide after 5 seconds
    setTimeout(function() {
        const alert = alertContainer.querySelector('.alert');
        if (alert) {
            alert.remove();
        }
    }, 5000);
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID');
}

function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('id-ID');
}

// AJAX helper functions
function ajaxPost(url, data, callback) {
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(data)
    })
    .then(response => response.json())
    .then(callback)
    .catch(error => {
        console.error('AJAX Error:', error);
        showAlert('Terjadi kesalahan pada server', 'danger');
    });
}

function ajaxGet(url, callback) {
    fetch(url)
    .then(response => response.json())
    .then(callback)
    .catch(error => {
        console.error('AJAX Error:', error);
        showAlert('Terjadi kesalahan pada server', 'danger');
    });
}

// Local storage helpers
function saveToStorage(key, data) {
    try {
        localStorage.setItem(key, JSON.stringify(data));
    } catch (error) {
        console.error('Storage error:', error);
    }
}

function loadFromStorage(key) {
    try {
        const data = localStorage.getItem(key);
        return data ? JSON.parse(data) : null;
    } catch (error) {
        console.error('Storage error:', error);
        return null;
    }
}

// Export functions for reports
function exportToExcel(tableId, filename = 'export') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    // Simple CSV export
    let csv = '';
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(function(row) {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => 
            '"' + col.textContent.replace(/"/g, '""') + '"'
        ).join(',');
        csv += rowData + '\n';
    });
    
    downloadCSV(csv, filename + '.csv');
}

function downloadCSV(csv, filename) {
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// Print functions
function printTable(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<link href="../assets/css/style.css" rel="stylesheet">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(table.outerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}

// Map integration (if needed)
function initializeMap(lat, lng, containerId) {
    // Basic map implementation
    // You can integrate with Google Maps, Leaflet, or other mapping libraries
    const mapContainer = document.getElementById(containerId);
    if (!mapContainer) return;
    
    mapContainer.innerHTML = `
        <div class="map-placeholder">
            <i class="fas fa-map-marker-alt"></i>
            <p>Koordinat: ${lat}, ${lng}</p>
            <small>Klik untuk membuka di Google Maps</small>
        </div>
    `;
    
    mapContainer.addEventListener('click', function() {
        window.open(`https://maps.google.com/?q=${lat},${lng}`, '_blank');
    });
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+S to save form
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        const form = document.querySelector('form');
        if (form) {
            form.submit();
        }
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(function(modal) {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
    }
});

// Service worker registration (for offline functionality)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('../sw.js')
        .then(function(registration) {
            console.log('ServiceWorker registration successful');
        })
        .catch(function(error) {
            console.log('ServiceWorker registration failed');
        });
    });
}

// Performance monitoring
function measurePageLoad() {
    window.addEventListener('load', function() {
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        console.log(`Page load time: ${loadTime}ms`);
        
        // Send to analytics if needed
        if (loadTime > 3000) {
            console.warn('Slow page load detected');
        }
    });
}

function generateQR(assetId) {
    $.ajax({
        url: '../api/api.php',
        type: 'POST',
        data: {
            action: 'generate_qr',
            asset_id: assetId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('QR Code berhasil dibuat: ' + response.qr_file);
                // Refresh atau update tampilan
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            alert('Terjadi kesalahan saat generate QR code');
        }
    });
}


measurePageLoad();
