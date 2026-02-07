const AuthManager = {
    isLoggedIn() {
        const session = localStorage.getItem('bikymecto_session');
        if (!session) return false;
        
        try {
            const sessionData = JSON.parse(session);
            if (Date.now() > sessionData.expires) {
                this.logout();
                return false;
            }
            return true;
        } catch (e) {
            return false;
        }
    },

    getUser() {
        const session = localStorage.getItem('bikymecto_session');
        if (!session) return null;
        
        try {
            const sessionData = JSON.parse(session);
            if (Date.now() > sessionData.expires) {
                this.logout();
                return null;
            }
            return sessionData.user;
        } catch (e) {
            return null;
        }
    },

    login(userData) {
        const sessionData = {
            user: {
                username: userData.username || 'User',
                email: userData.email || '',
                fullname: userData.fullname || '',
                avatar: userData.avatar || null,
                user_id: userData.user_id || null,
                phone: userData.phone || ''
            },
            expires: Date.now() + (24 * 60 * 60 * 1000)
        };
        localStorage.setItem('bikymecto_session', JSON.stringify(sessionData));
        
        // Dispatch custom event to notify other components
        window.dispatchEvent(new CustomEvent('authStateChanged', { 
            detail: { isLoggedIn: true, user: sessionData.user } 
        }));
    },

    logout() {
        localStorage.removeItem('bikymecto_session');
        
        // Dispatch custom event to notify other components
        window.dispatchEvent(new CustomEvent('authStateChanged', { 
            detail: { isLoggedIn: false, user: null } 
        }));
    },

    // Sync with PHP session
    async syncWithPHPSession() {
        try {
            const response = await fetch('../php/get-session-data.php');
            const data = await response.json();
            
            if (data.success && data.user) {
                this.login(data.user);
                // Trigger navbar update if available
                if (typeof window.renderNavbar === 'function') {
                    window.renderNavbar();
                }
                return true;
            }
            return false;
        } catch (error) {
            console.error('Error syncing with PHP session:', error);
            return false;
        }
    },

    // Initialize on page load
    async init() {
        const urlParams = new URLSearchParams(window.location.search);
        
        // Check if we just signed up or logged in
        if (urlParams.get('signup') === 'success' || urlParams.get('login') === 'success') {
            // Sync with PHP session and wait for it to complete
            await this.syncWithPHPSession();
            
            // Clean up URL
            const cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
            
            // Force navbar re-render after sync
            if (typeof window.renderNavbar === 'function') {
                // Small delay to ensure everything is ready
                setTimeout(() => {
                    window.renderNavbar();
                }, 100);
            }
        }
        
        // Check if we just logged out
        if (urlParams.get('logout') === 'success') {
            this.logout();
            // Clean up URL
            const cleanUrl = window.location.pathname;
            window.history.replaceState({}, document.title, cleanUrl);
            // Update navbar if available
            if (typeof window.renderNavbar === 'function') {
                window.renderNavbar();
            }
        }
    }
};

// Initialize on page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        AuthManager.init();
    });
} else {
    AuthManager.init();
}

// Listen for custom auth state changes
window.addEventListener('authStateChanged', function(e) {
    if (typeof window.renderNavbar === 'function') {
        window.renderNavbar();
    }
});