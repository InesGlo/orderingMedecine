/**
 * Frontend Dashboard JavaScript
 * Secure Online Medicine Ordering System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard functionality
    initializeDashboard();
});

function initializeDashboard() {
    // Auto-refresh notifications
    setInterval(loadNotifications, 30000);
    
    // Initialize tooltips
    initializeTooltips();
    
    // Setup search functionality
    setupSearch();
    
    // Setup notification handlers
    setupNotificationHandlers();
}

/**
 * Load notifications via AJAX
 */
function loadNotifications() {
    fetch('backend/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateNotificationBadge(data.count);
                updateNotificationDropdown(data.notifications);
            }
        })
        .catch(error => {
            console.error('Error loading notifications:', error);
        });
}

/**
 * Update notification badge count
 */
function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
        }
    }
}

/**
 * Update notification dropdown content
 */
function updateNotificationDropdown(notifications) {
    const dropdown = document.querySelector('.dropdown-menu');
    if (dropdown && notifications.length > 0) {
        const notificationList = notifications.map(notification => `
            <li class="notification-item ${!notification.is_read ? 'unread' : ''}">
                <small class="text-muted">${formatDate(notification.created_at)}</small>
                <div>${notification.title}</div>
                <small>${notification.message}</small>
            </li>
        `).join('');
        
        dropdown.innerHTML = notificationList + '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="notifications.php">View All</a></li>';
    }
}

/**
 * Initialize Bootstrap tooltips
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Setup search functionality
 */
function setupSearch() {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(this.value);
            }, 500);
        });
    }
}

/**
 * Perform search with debouncing
 */
function performSearch(query) {
    if (query.length < 2) return;
    
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('search', query);
    
    fetch(currentUrl.toString())
        .then(response => response.text())
        .then(html => {
            // Update results without full page reload
            updateSearchResults(html);
        })
        .catch(error => {
            console.error('Search error:', error);
        });
}

/**
 * Update search results dynamically
 */
function updateSearchResults(html) {
    // This would parse the HTML and update only the results section
    // For simplicity, we'll just reload the page
    window.location.reload();
}

/**
 * Setup notification handlers
 */
function setupNotificationHandlers() {
    // Mark notifications as read when clicked
    document.addEventListener('click', function(e) {
        const notificationItem = e.target.closest('.notification-item');
        if (notificationItem && notificationItem.classList.contains('unread')) {
            markNotificationAsRead(notificationItem.dataset.notificationId);
            notificationItem.classList.remove('unread');
        }
    });
}

/**
 * Mark notification as read via AJAX
 */
function markNotificationAsRead(notificationId) {
    fetch('backend/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateNotificationBadge(data.unread_count);
        }
    })
    .catch(error => {
        console.error('Error marking notification as read:', error);
    });
}

/**
 * Format date for display
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 0) {
        return 'Today ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } else if (diffDays === 1) {
        return 'Yesterday ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } else if (diffDays < 7) {
        return date.toLocaleDateString('en-US', { weekday: 'short' }) + ' ' + 
               date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } else {
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }
}

/**
 * Show loading spinner
 */
function showLoading(element) {
    element.innerHTML = '<div class="spinner"></div>';
}

/**
 * Hide loading spinner
 */
function hideLoading(element, originalContent) {
    element.innerHTML = originalContent;
}

/**
 * Handle AJAX errors gracefully
 */
function handleAjaxError(error, defaultMessage = 'An error occurred. Please try again.') {
    console.error('AJAX Error:', error);
    
    // Show user-friendly error message
    const alertHtml = `
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ${defaultMessage}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Insert alert at the top of the main content
    const mainContent = document.querySelector('main .container');
    if (mainContent) {
        mainContent.insertAdjacentHTML('afterbegin', alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            const alert = mainContent.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    }
}

/**
 * Confirm action before proceeding
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Format currency for display
 */
function formatCurrency(amount) {
    return 'RWF ' + parseFloat(amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * Debounce function to limit API calls
 */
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

/**
 * Check internet connection
 */
function checkConnection() {
    if (!navigator.onLine) {
        showConnectionWarning();
        return false;
    }
    return true;
}

/**
 * Show connection warning
 */
function showConnectionWarning() {
    const warningHtml = `
        <div class="alert alert-warning alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 9999;" role="alert">
            <i class="fas fa-exclamation-triangle"></i> No internet connection. Some features may not work properly.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.insertAdjacentHTML('afterbegin', warningHtml);
}

// Listen for connection changes
window.addEventListener('online', function() {
    location.reload(); // Reload when connection is restored
});

window.addEventListener('offline', function() {
    showConnectionWarning();
});

/**
 * Initialize geolocation if needed
 */
function initializeGeolocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                // Store coordinates for pharmacy search
                localStorage.setItem('userLat', position.coords.latitude);
                localStorage.setItem('userLng', position.coords.longitude);
            },
            function(error) {
                console.log('Geolocation error:', error);
                // Don't show error to user as it's optional
            }
        );
    }
}

/**
 * Get user's current location
 */
function getUserLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocation is not supported by this browser'));
            return;
        }
        
        navigator.geolocation.getCurrentPosition(
            function(position) {
                resolve({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude
                });
            },
            function(error) {
                reject(error);
            }
        );
    });
}

/**
 * Calculate distance between two points
 */
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Earth's radius in kilometers
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = 
        Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

// Initialize geolocation on page load
if (window.location.pathname.includes('pharmacies.php')) {
    initializeGeolocation();
}
