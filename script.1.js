/* ========================================
   WeBuy - script.1.js
   Interactive JavaScript Functions
   ======================================== */
document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize all components
    initNotificationBar();
    initOrderDetails();
    initDeleteConfirmation();
    initAlertDismiss();
    addMobileDataLabels();
    
});
/* ========================================
   NOTIFICATION BAR
   ======================================== */
function initNotificationBar() {
    const activateBtn = document.querySelector('.btn-activate-notif');
    
    if (activateBtn) {
        activateBtn.addEventListener('click', function() {
            // Check if browser supports notifications
            if (!('Notification' in window)) {
                alert('Ce navigateur ne supporte pas les notifications.');
                return;
            }
            
            // Request permission
            Notification.requestPermission().then(function(permission) {
                if (permission === 'granted') {
                    // Hide the notification bar
                    const notifBar = document.querySelector('.notification-bar');
                    if (notifBar) {
                        notifBar.style.display = 'none';
                    }
                    
                    // Show success notification
                    new Notification('WeBuy', {
                        body: 'Notifications activées ! Vous recevrez des alertes sur vos commandes.',
                        icon: 'images/Photos/Group 5.png'
                    });
                    
                    // Optionally: Send AJAX to update user preference in database
                    updateNotificationPreference(true);
                }
            });
        });
    }
}
// Update notification preference via AJAX
function updateNotificationPreference(isActive) {
    fetch('update_notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notifications_active=' + (isActive ? '1' : '0')
    })
    .then(response => response.json())
    .then(data => {
        console.log('Notification preference updated:', data);
    })
    .catch(error => {
        console.error('Error updating notification preference:', error);
    });
}
/* ========================================
   ORDER DETAILS (Accordion)
   ======================================== */
function initOrderDetails() {
    // Add click listeners to all expand buttons
    const expandButtons = document.querySelectorAll('.btn-expand');
    
    expandButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const row = this.closest('tr');
            const orderId = row.getAttribute('data-order-id');
            toggleOrderDetails(orderId);
            
            // Rotate icon
            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-chevron-down');
                icon.classList.toggle('fa-chevron-up');
            }
        });
    });
}
// Toggle order details visibility
function toggleOrderDetails(orderId) {
    const detailsRow = document.getElementById('details-' + orderId);
    if (detailsRow) {
        if (detailsRow.style.display === 'none' || detailsRow.style.display === '') {
            detailsRow.style.display = 'table-row';
            detailsRow.classList.add('fade-in');
        } else {
            detailsRow.style.display = 'none';
            detailsRow.classList.remove('fade-in');
        }
    }
}
/* ========================================
   DELETE ORDER (AJAX Version)
   ======================================== */
function initDeleteConfirmation() {
    const deleteButtons = document.querySelectorAll('.btn-delete:not(.disabled)');
    
    deleteButtons.forEach(function(btn) {
        // Only if it's a button inside a form, we handle it differently
        const form = btn.closest('form.delete-form');
        
        if (!form) {
            // If no form, use AJAX
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                const row = this.closest('tr');
                const orderId = row.getAttribute('data-order-id');
                
                if (confirm('Êtes-vous sûr de vouloir retirer cette commande de votre liste ?')) {
                    deleteOrderAjax(orderId, row);
                }
            });
        }
    });
}
// Delete order via AJAX
function deleteOrderAjax(orderId, rowElement) {
    // Show loading state
    const btn = rowElement.querySelector('.btn-delete');
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<div class="spinner"></div>';
    btn.disabled = true;
    
    fetch('cancel_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'order_id=' + orderId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Animate row removal
            rowElement.style.transition = 'all 0.3s ease';
            rowElement.style.opacity = '0';
            rowElement.style.transform = 'translateX(-20px)';
            
            // Also hide the details row if exists
            const detailsRow = document.getElementById('details-' + orderId);
            if (detailsRow) {
                detailsRow.style.display = 'none';
            }
            
            setTimeout(function() {
                rowElement.remove();
                if (detailsRow) {
                    detailsRow.remove();
                }
                
                // Update order count
                updateOrderCount();
                
                // Show success message
                showAlert('success', data.message);
            }, 300);
        } else {
            // Restore button
            btn.innerHTML = originalContent;
            btn.disabled = false;
            
            // Show error message
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btn.innerHTML = originalContent;
        btn.disabled = false;
        showAlert('error', 'Une erreur est survenue. Veuillez réessayer.');
    });
}
// Update order count in the UI
function updateOrderCount() {
    const countSpan = document.querySelector('.order-count');
    const rows = document.querySelectorAll('.order-row');
    
    if (countSpan) {
        countSpan.textContent = '(' + rows.length + ')';
    }
    
    // If no more orders, redirect to dashboard
    if (rows.length <= 1) {
        setTimeout(function() {
            window.location.href = 'my-account-without-order.php';
        }, 1000);
    }
}
/* ========================================
   ALERT SYSTEM
   ======================================== */
function showAlert(type, message) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.alert.dynamic-alert');
    existingAlerts.forEach(function(alert) {
        alert.remove();
    });
    
    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type + ' dynamic-alert fade-in';
    
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    alertDiv.innerHTML = '<i class="fa ' + icon + '"></i> ' + message;
    
    // Insert at the top of dashboard content
    const dashboard = document.querySelector('.dashboard-content');
    const tabs = document.querySelector('.tabs-container');
    
    if (dashboard && tabs) {
        dashboard.insertBefore(alertDiv, tabs.nextSibling);
    }
    
    // Auto-dismiss after 5 seconds
    setTimeout(function() {
        alertDiv.style.opacity = '0';
        setTimeout(function() {
            alertDiv.remove();
        }, 300);
    }, 5000);
}
function initAlertDismiss() {
    // Allow clicking on alerts to dismiss them
    document.addEventListener('click', function(e) {
        if (e.target.closest('.alert')) {
            const alert = e.target.closest('.alert');
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }
    });
}
/* ========================================
   MOBILE RESPONSIVE HELPERS
   ======================================== */
function addMobileDataLabels() {
    // Add data-label attributes for mobile card view
    const tableHeaders = document.querySelectorAll('.orders-table thead th');
    const tableRows = document.querySelectorAll('.orders-table tbody tr.order-row');
    
    if (tableHeaders.length > 0 && tableRows.length > 0) {
        const labels = [];
        tableHeaders.forEach(function(th) {
            labels.push(th.textContent.trim());
        });
        
        tableRows.forEach(function(row) {
            const cells = row.querySelectorAll('td');
            cells.forEach(function(cell, index) {
                if (labels[index]) {
                    cell.setAttribute('data-label', labels[index]);
                }
            });
        });
    }
}
/* ========================================
   FETCH ORDERS (For dynamic loading)
   ======================================== */
function fetchOrders() {
    const container = document.querySelector('.orders-list-container tbody');
    
    if (!container) return;
    
    // Show loading
    container.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner" style="margin: 20px auto;"></div></td></tr>';
    
    fetch('fetch_order_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.orders.length > 0) {
                renderOrders(data.orders);
            } else {
                container.innerHTML = '<tr><td colspan="7" class="text-center">Aucune commande trouvée.</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error fetching orders:', error);
            container.innerHTML = '<tr><td colspan="7" class="text-center text-error">Erreur de chargement.</td></tr>';
        });
}
function renderOrders(orders) {
    const tbody = document.querySelector('.orders-list-container tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    orders.forEach(function(order) {
        // Determine status class
        let statusClass = '';
        switch (order.status) {
            case 'Préparation': statusClass = 'status-preparation'; break;
            case 'En transit': statusClass = 'status-transit'; break;
            case 'Livrée': statusClass = 'status-livree'; break;
            case 'Annulée': statusClass = 'status-annulee'; break;
        }
        
        // Create main row
        const row = document.createElement('tr');
        row.className = 'order-row';
        row.setAttribute('data-order-id', order.id);
        
        row.innerHTML = `
            <td><strong>${escapeHtml(order.product_name)}</strong></td>
            <td>${escapeHtml(order.order_code)}</td>
            <td>${order.quantity}</td>
            <td>${order.order_date}</td>
            <td>${order.arrival_date}</td>
            <td><span class="status-badge ${statusClass}">● ${escapeHtml(order.status)}</span></td>
            <td class="actions-cell">
                ${order.can_delete ? 
                    `<button class="btn-delete" onclick="deleteOrderAjax(${order.id}, this.closest('tr'))" title="Retirer de ma liste">
                        <i class="fa fa-trash"></i>
                    </button>` : 
                    `<span class="btn-delete disabled" title="Impossible de supprimer une commande livrée">
                        <i class="fa fa-trash"></i>
                    </span>`
                }
                <button class="btn-expand" onclick="toggleOrderDetails(${order.id})" title="Voir les détails">
                    <i class="fa fa-chevron-down"></i>
                </button>
            </td>
        `;
        
        tbody.appendChild(row);
        
        // Create details row
        const detailsRow = document.createElement('tr');
        detailsRow.className = 'order-details-row';
        detailsRow.id = 'details-' + order.id;
        detailsRow.style.display = 'none';
        
        detailsRow.innerHTML = `
            <td colspan="7">
                <div class="cost-details">
                    <p><strong>Mode de transport :</strong> ${escapeHtml(order.transport_mode)}</p>
                    <p><strong>Ville de livraison :</strong> ${escapeHtml(order.delivery_city)}</p>
                    <p><strong>Adresse :</strong> ${escapeHtml(order.delivery_address)}</p>
                    ${order.notes ? `<p><strong>Notes :</strong> ${escapeHtml(order.notes)}</p>` : ''}
                    <p><strong>Total :</strong> ${order.total_amount}</p>
                </div>
            </td>
        `;
        
        tbody.appendChild(detailsRow);
    });
    
    // Re-add mobile data labels
    addMobileDataLabels();
}
/* ========================================
   UTILITY FUNCTIONS
   ======================================== */
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
// Debounce function for performance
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
/* ========================================
   WINDOW RESIZE HANDLER
   ======================================== */
window.addEventListener('resize', debounce(function() {
    addMobileDataLabels();
}, 250));
