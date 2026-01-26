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
                phone: userData.phone || '',
                avatar: userData.avatar || null
            },
            expires: Date.now() + (24 * 60 * 60 * 1000)
        };
        localStorage.setItem('bikymecto_session', JSON.stringify(sessionData));
    },

    logout() {
        localStorage.removeItem('bikymecto_session');
    }
};

