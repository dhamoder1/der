// Admin Panel JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all admin functionality
    initAdmin();
});

function initAdmin() {
    // Handle form submissions
    initForms();
    
    // Handle table actions
    initTables();
    
    // Handle notifications
    initNotifications();
    
    // Handle image previews
    initImagePreviews();
}

function initForms() {
    // Handle all admin form submissions
    const forms = document.querySelectorAll('form[data-ajax]');
    forms.forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            try {
                // Show loading state
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
                submitBtn.disabled = true;
                
                const response = await fetch(this.action, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification(result.message || 'Operation completed successfully!', 'success');
                    if (result.redirect) {
                        setTimeout(() => {
                            window.location.href = result.redirect;
                        }, 1500);
                    } else if (result.reload) {
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    }
                } else {
                    showNotification(result.message || 'Operation failed!', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                
                // Check if it's a network error (failed fetch)
                if (error instanceof TypeError && error.message.includes('fetch')) {
                    showNotification('Network error: Unable to connect to server. Please check your internet connection and try again.', 'error');
                } else {
                    showNotification('An unexpected error occurred. Please try again.', 'error');
                }
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    });
}

function initTables() {
    // Handle delete actions
    document.querySelectorAll('.delete-icon').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const type = this.dataset.type;
            const name = this.dataset.name;
            
            if (confirm(`Are you sure you want to delete ${type} "${name}"? This action cannot be undone.`)) {
                deleteItem(type, id);
            }
        });
    });
    
    // Handle status toggles
    document.querySelectorAll('.status-toggle').forEach(toggle => {
        toggle.addEventListener('change', function() {
            const id = this.dataset.id;
            const type = this.dataset.type;
            const status = this.checked ? 'active' : 'inactive';
            
            updateStatus(type, id, status);
        });
    });
}

function initNotifications() {
    // Auto-hide notifications after 5 seconds
    const notifications = document.querySelectorAll('.notification');
    notifications.forEach(notification => {
        setTimeout(() => {
            notification.remove();
        }, 5000);
    });
}

function initImagePreviews() {
    // Handle image preview for file inputs
    const imageInputs = document.querySelectorAll('input[type="file"][data-preview]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const previewId = this.dataset.preview;
            const preview = document.getElementById(previewId);
            const file = this.files[0];
            
            if (file && preview) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

async function deleteItem(type, id) {
    try {
        const response = await fetch(`actions/delete_${type}.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message || `${type.charAt(0).toUpperCase() + type.slice(1)} deleted successfully!`, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'Delete failed!', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Network error: Please try again', 'error');
    }
}

async function updateStatus(type, id, status) {
    try {
        const response = await fetch(`actions/update_status.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                type: type, 
                id: id, 
                status: status 
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message || 'Status updated successfully!', 'success');
        } else {
            showNotification(result.message || 'Status update failed!', 'error');
            // Revert the toggle
            const toggle = document.querySelector(`.status-toggle[data-id="${id}"]`);
            if (toggle) {
                toggle.checked = !toggle.checked;
            }
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Network error: Please try again', 'error');
        // Revert the toggle
        const toggle = document.querySelector(`.status-toggle[data-id="${id}"]`);
        if (toggle) {
            toggle.checked = !toggle.checked;
        }
    }
}

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Search functionality
function initSearch() {
    const searchInput = document.querySelector('.search-input');
    const table = document.querySelector('.data-table');
    
    if (searchInput && table) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
}

// Export functionality
function exportTable(type) {
    const table = document.querySelector('.data-table');
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length - 1; j++) { // Skip action column
            row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV file
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `${type}_export_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', initAdmin);
