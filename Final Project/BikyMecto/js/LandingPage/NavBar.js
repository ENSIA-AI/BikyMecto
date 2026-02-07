// NavBar.js
const menu = document.querySelector('#mobile-menu')
const menuLinks = document.querySelector('.NavBar_Menu')

if (menu && menuLinks) {
    menu.addEventListener('click', function() {
        menu.classList.toggle('is-active');
        menuLinks.classList.toggle('active');
    });
}

function renderNavbar() {
    const navBarBtn = document.querySelector('.NavBar_btn');
    if (!navBarBtn) {
        setTimeout(renderNavbar, 100);
        return;
    }

    const currentPage = window.location.pathname;
    const isLoginPage = currentPage.includes('NewestLogIn.html');
    const isSignupPage = currentPage.includes('NewestSignup.html');
    
    if (isLoginPage || isSignupPage) {
        navBarBtn.innerHTML = `
            <a href="./NewestLogIn.html" class="Button">Log in</a>
            <a href="./NewestSignup.html" class="Button2">Sign Up</a>
        `;
        return;
    }

    if (typeof AuthManager === 'undefined') {
        setTimeout(renderNavbar, 100);
        return;
    }

    const isLoggedIn = AuthManager.isLoggedIn();
    const user = AuthManager.getUser();

    if (isLoggedIn && user) {
        navBarBtn.innerHTML = `
            <div class="NavBar_userControls">
                <a href="./notifications.php" class="NavBar_notificationLink" title="Notifications">
                    <div class="NavBar_notification">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25-2.5 7.5-2.5 7.5h19S19 14.25 19 9c0-3.87-3.13-7-7-7zm0 20c-1.1 0-2-.9-2-2h4c0 1.1-.9 2-2 2z"/>
                        </svg>
                        <span class="NavBar_notificationBadge"></span>
                    </div>
                </a>
                <div class="NavBar_avatarWrapper">
                    <div class="NavBar_avatar" title="${user.username}" id="avatarIcon">
                        ${user.avatar ? 
                            `<img src="${user.avatar}" alt="${user.username}">` : 
                            `<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M5 20.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7zm0-5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zm14 5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7zm0-5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z" fill="currentColor"/>
                                <path d="M12 5.5c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-2.5 4.5c-.83 0-1.5.67-1.5 1.5h-2c0-1.93 1.57-3.5 3.5-3.5s3.5 1.57 3.5 3.5h-2c0-.83-.67-1.5-1.5-1.5zm5 0c-.83 0-1.5.67-1.5 1.5h-2c0-1.93 1.57-3.5 3.5-3.5s3.5 1.57 3.5 3.5h-2c0-.83-.67-1.5-1.5-1.5z" fill="currentColor"/>
                                <path d="M12 11c-2.33 0-4.31 1.46-5.11 3.5h10.22c-.8-2.04-2.78-3.5-5.11-3.5z" fill="currentColor"/>
                            </svg>`
                        }
                    </div>
                    <div class="NavBar_avatarDropdown" id="avatarDropdown">
                        <a href="./profile.php" class="NavBar_dropdownItem">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span>Profile</span>
                        </a>
                        <a href="./settings.html" class="NavBar_dropdownItem">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                            <span>Settings</span>
                        </a>
                        <hr class="NavBar_dropdownDivider">
                        <a href="#" class="NavBar_dropdownItem NavBar_logout" id="logoutBtn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            <span>Log out</span>
                        </a>
                    </div>
                </div>
            </div>
        `;
        
        avatarSetupDone = false;
        setTimeout(setupAvatarDropdown, 50);
    } else {
        navBarBtn.innerHTML = `
            <a href="./NewestLogIn.html" class="Button">Log in</a>
            <a href="./NewestSignup.html" class="Button2">Sign Up</a>
        `;
    }
}

let avatarSetupDone = false;

function setupAvatarDropdown() {
    if (avatarSetupDone) return;
    
    const avatarIcon = document.getElementById('avatarIcon');
    const avatarDropdown = document.getElementById('avatarDropdown');
    const logoutBtn = document.getElementById('logoutBtn');
    
    if (!avatarIcon || !avatarDropdown) {
        setTimeout(setupAvatarDropdown, 50);
        return;
    }
    
    avatarIcon.addEventListener('click', function(e) {
        e.stopPropagation();
        avatarDropdown.classList.toggle('show');
    });
    
    document.addEventListener('click', function(e) {
        if (!avatarIcon.contains(e.target) && !avatarDropdown.contains(e.target)) {
            avatarDropdown.classList.remove('show');
        }
    });
    
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Call logout.php to handle server-side logout
            fetch('../php/logout.php')
                .then(response => {
                    // Clear local session
                    if (typeof AuthManager !== 'undefined') {
                        AuthManager.logout();
                    }
                    // Redirect to landing page
                    window.location.href = 'Landing.html';
                })
                .catch(error => {
                    console.error('Logout error:', error);
                    // Even if there's an error, still logout locally and redirect
                    if (typeof AuthManager !== 'undefined') {
                        AuthManager.logout();
                    }
                    window.location.href = 'Landing.html';
                });
        });
    }
    
    avatarSetupDone = true;
}

function initNavbar() {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(renderNavbar, 100);
        });
    } else {
        setTimeout(renderNavbar, 100);
    }
    
    window.addEventListener('load', function() {
        setTimeout(renderNavbar, 50);
    });
}

initNavbar();

// Listen for both cross-tab storage events and manual storage events
window.addEventListener('storage', function(e) {
    if (e.key === 'bikymecto_session' || e.key === null) {
        renderNavbar();
    }
});

// Listen for custom auth state changes
window.addEventListener('authStateChanged', function(e) {
    renderNavbar();
});

window.addEventListener('pageshow', function(e) {
    renderNavbar();
});

if (typeof window.renderNavbar === 'undefined') {
    window.renderNavbar = renderNavbar;
}

// Smooth scroll for About Us link
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.NavBar_link');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            const linkText = this.textContent.trim();
            const currentPage = window.location.pathname;
            const isOnLanding = currentPage.includes('Landing.html') || currentPage.endsWith('/');
            
            // Check if it's an About Us link and we're on the Landing page
            if (linkText === 'About Us' && isOnLanding) {
                e.preventDefault();
                const aboutSection = document.getElementById('About');
                if (aboutSection) {
                    aboutSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });
});