// Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard
    initializeDashboard();
});

function initializeDashboard() {
    // Auto-refresh dashboard data every 30 seconds
    setInterval(refreshDashboardData, 30000);
    
    // Initialize tooltips and interactions
    initializeInteractions();
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
    
    // Save sidebar state to localStorage
    const isActive = sidebar.classList.contains('active');
    localStorage.setItem('sidebarCollapsed', isActive);
}

// Load sidebar state from localStorage
document.addEventListener('DOMContentLoaded', function() {
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed');
    if (sidebarCollapsed === 'true') {
        document.getElementById('sidebar').classList.add('active');
    }
});

function initializeInteractions() {
    // Test navigation links
    const navLinks = document.querySelectorAll('.nav-item');
    console.log('Found navigation links:', navLinks.length);
    
    navLinks.forEach((link, index) => {
        console.log(`Nav link ${index}:`, link.textContent, link.href);
        link.addEventListener('click', function(e) {
            console.log('Navigation link clicked:', this.textContent, this.href);
        });
    });
    
    // Add click handlers to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.addEventListener('click', function() {
            // Add a subtle animation
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
                this.style.transform = '';
            }, 100);
        });
    });
    
    // Initialize search functionality
    const searchInput = document.querySelector('.search-bar input');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch(this.value);
            }
        });
    }
    
    // Initialize notification bell
    const notificationBell = document.querySelector('.notification-bell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            showNotifications();
        });
    }
    
    // Initialize user menu
    const userMenu = document.querySelector('.user-menu');
    if (userMenu) {
        userMenu.addEventListener('click', function() {
            showUserMenu();
        });
    }
}

function performSearch(query) {
    if (!query.trim()) return;
    
    // Show loading state
    showLoadingState();
    
    // Simulate search (in real app, this would make an API call)
    setTimeout(() => {
        hideLoadingState();
        console.log('Searching for:', query);
        // Implement search functionality
    }, 500);
}

function showNotifications() {
    // Create notification dropdown
    const existingDropdown = document.querySelector('.notification-dropdown');
    if (existingDropdown) {
        existingDropdown.remove();
        return;
    }
    
    const dropdown = document.createElement('div');
    dropdown.className = 'notification-dropdown';
    dropdown.style.cssText = `
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        width: 300px;
        max-height: 400px;
        overflow-y: auto;
        z-index: 1000;
        margin-top: 10px;
    `;
    
    dropdown.innerHTML = `
        <div style="padding: 15px; border-bottom: 1px solid #e2e8f0;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Notifications</h3>
        </div>
        <div style="padding: 15px;">
            <div style="text-align: center; color: #64748b; padding: 20px;">
                No new notifications
            </div>
        </div>
    `;
    
    document.querySelector('.notification-bell').appendChild(dropdown);
    
    // Close dropdown when clicking outside
    setTimeout(() => {
        document.addEventListener('click', function closeDropdown(e) {
            if (!e.target.closest('.notification-bell')) {
                dropdown.remove();
                document.removeEventListener('click', closeDropdown);
            }
        });
    }, 100);
}

function showUserMenu() {
    // Create user menu dropdown
    const existingDropdown = document.querySelector('.user-dropdown');
    if (existingDropdown) {
        existingDropdown.remove();
        return;
    }
    
    const dropdown = document.createElement('div');
    dropdown.className = 'user-dropdown';
    dropdown.style.cssText = `
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        width: 200px;
        z-index: 1000;
        margin-top: 10px;
    `;
    
    dropdown.innerHTML = `
        <a href="logout.php" style="display: block; padding: 12px 16px; color: #ef4444; text-decoration: none; font-size: 14px; transition: background-color 0.2s ease;">
            Logout
        </a>
    `;
    
    // Add hover effects
    dropdown.querySelectorAll('a').forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8fafc';
        });
        link.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });
    
    document.querySelector('.user-menu').appendChild(dropdown);
    
    // Close dropdown when clicking outside
    setTimeout(() => {
        document.addEventListener('click', function closeDropdown(e) {
            if (!e.target.closest('.user-menu')) {
                dropdown.remove();
                document.removeEventListener('click', closeDropdown);
            }
        });
    }, 100);
}

function refreshDashboardData() {
    // In a real application, this would fetch fresh data from the server
    console.log('Refreshing dashboard data...');
    
    // Show subtle loading indicator
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(value => {
        value.style.opacity = '0.5';
    });
    
    // Simulate data refresh
    setTimeout(() => {
        statValues.forEach(value => {
            value.style.opacity = '1';
        });
    }, 1000);
}

function showLoadingState() {
    const searchInput = document.querySelector('.search-bar input');
    searchInput.style.opacity = '0.5';
}

function hideLoadingState() {
    const searchInput = document.querySelector('.search-bar input');
    searchInput.style.opacity = '1';
}

// Utility function to format numbers
function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

// Utility function to format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amount);
}

// Utility function to format date
function formatDate(date) {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    }).format(date);
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        document.querySelector('.search-bar input')?.focus();
    }
    
    // Escape to close dropdowns
    if (e.key === 'Escape') {
        document.querySelectorAll('.notification-dropdown, .user-dropdown').forEach(dropdown => {
            dropdown.remove();
        });
    }
});

// Add smooth scroll behavior
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Auto-hide notifications badge after viewing
document.querySelector('.notification-bell')?.addEventListener('click', function() {
    const badge = this.querySelector('.notification-badge');
    if (badge) {
        setTimeout(() => {
            badge.style.display = 'none';
        }, 2000);
    }
});
