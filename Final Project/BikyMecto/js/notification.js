// notification.js
// Notification Bell Functionality
document.addEventListener('DOMContentLoaded', function() {
    const notificationBell = document.getElementById('notificationBell');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationList = document.getElementById('notificationList');
    const markAllReadBtn = document.getElementById('markAllRead');

    // Check if elements exist (only run if user is logged in)
    if (!notificationBell || !notificationDropdown) {
        return;
    }

    // Toggle dropdown
    notificationBell.addEventListener('click', function(e) {
        e.stopPropagation();
        notificationDropdown.classList.toggle('show');
        
        if (notificationDropdown.classList.contains('show')) {
            loadNotifications();
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!notificationBell.contains(e.target) && !notificationDropdown.contains(e.target)) {
            notificationDropdown.classList.remove('show');
        }
    });

    // Prevent dropdown from closing when clicking inside it
    notificationDropdown.addEventListener('click', function(e) {
        e.stopPropagation();
    });

    // Load notifications function
    function loadNotifications() {
        fetch('../php/get-notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayNotifications(data.notifications);
                    updateBadge(data.unread_count);
                } else {
                    console.error('Failed to load notifications:', data.message);
                }
            })
            .catch(error => {
                console.error('Error loading notifications:', error);
                notificationList.innerHTML = `
                    <div class="no-notifications">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>Failed to load notifications</p>
                    </div>
                `;
            });
    }

    // Display notifications
    function displayNotifications(notifications) {
        if (notifications.length === 0) {
            notificationList.innerHTML = `
                <div class="no-notifications">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications yet</p>
                    <small style="color: #999; display: block; margin-top: 8px;">
                        You'll be notified about trip requests and updates
                    </small>
                </div>
            `;
            return;
        }

        notificationList.innerHTML = notifications.map(notif => `
            <div class="notification-item ${notif.is_read == 0 ? 'unread' : ''}" 
                 data-id="${notif.notification_id}"
                 onclick="handleNotificationClick(${notif.notification_id}, '${escapeHtml(notif.link)}')">
                <div class="notification-content">
                    <div class="notification-icon">
                        <i class="fas ${getNotificationIcon(notif.type)}"></i>
                    </div>
                    <div class="notification-text">
                        <div class="title">${escapeHtml(notif.title)}</div>
                        <div class="message">${escapeHtml(notif.message)}</div>
                        <div class="notification-time">
                            <i class="far fa-clock"></i>
                            ${formatTime(notif.created_at)}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Get icon based on notification type
    function getNotificationIcon(type) {
        const icons = {
            'request': 'fa-user-plus',
            'accepted': 'fa-check-circle',
            'rejected': 'fa-times-circle',
            'info': 'fa-info-circle',
            'reminder': 'fa-bell'
        };
        return icons[type] || 'fa-bell';
    }

    // Format time
    function formatTime(timestamp) {
        const now = new Date();
        const notifTime = new Date(timestamp);
        const diff = Math.floor((now - notifTime) / 1000); // seconds

        if (diff < 60) return 'Just now';
        if (diff < 3600) {
            const mins = Math.floor(diff / 60);
            return mins + ' minute' + (mins !== 1 ? 's' : '') + ' ago';
        }
        if (diff < 86400) {
            const hours = Math.floor(diff / 3600);
            return hours + ' hour' + (hours !== 1 ? 's' : '') + ' ago';
        }
        if (diff < 604800) {
            const days = Math.floor(diff / 86400);
            return days + ' day' + (days !== 1 ? 's' : '') + ' ago';
        }
        
        // Format as date if older than a week
        return notifTime.toLocaleDateString('en-US', { 
            month: 'short', 
            day: 'numeric',
            year: notifTime.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
        });
    }

    // Update badge count
    function updateBadge(count) {
        if (count > 0) {
            notificationBadge.textContent = count > 99 ? '99+' : count;
            notificationBadge.style.display = 'flex';
        } else {
            notificationBadge.style.display = 'none';
        }
    }

    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    // Mark all as read
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            fetch('../php/mark-notification-read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'mark_all=true'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadNotifications();
                }
            })
            .catch(error => console.error('Error marking all as read:', error));
        });
    }

    // Check for new notifications every 30 seconds
    setInterval(loadNotifications, 30000);

    // Load notifications on page load
    loadNotifications();
});

// Global function to handle notification clicks
function handleNotificationClick(notificationId, link) {
    fetch('../php/mark-notification-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && link && link !== 'null' && link !== '') {
            window.location.href = link;
        }
    })
    .catch(error => console.error('Error marking notification as read:', error));
}