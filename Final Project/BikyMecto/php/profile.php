
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - BikyMecto</title>
    <link rel="icon" href="../assets/icons/Abstract_Green.png" type="image/png">
    <link rel="stylesheet" href="../css/NavBar.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/Footer.css">
    <link rel="stylesheet" href="../css/loading.css">
</head>
<body>
    <!-- Loading Animation -->
    <div id="loading-overlay" class="loading-overlay">
        <div class="loading-container">
            <div class="loading-spinner">
                <svg viewBox="0 0 100 70" xmlns="http://www.w3.org/2000/svg">
                    <circle class="bike-wheel" cx="25" cy="50" r="12" fill="none" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="25" cy="50" r="2" fill="currentColor"/>
                    <circle class="bike-wheel" cx="75" cy="50" r="12" fill="none" stroke="currentColor" stroke-width="2.5"/>
                    <circle cx="75" cy="50" r="2" fill="currentColor"/>
                    <path d="M25 50 L45 30 L65 50 L75 50" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M75 50 L80 40" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <path d="M80 40 L85 38 L85 42 Z" fill="currentColor"/>
                    <path d="M45 30 L40 20" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <path d="M40 20 L50 20" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <circle cx="50" cy="50" r="8" fill="none" stroke="currentColor" stroke-width="2"/>
                    <circle cx="50" cy="50" r="2" fill="currentColor"/>
                    <path d="M50 50 L75 50" stroke="currentColor" stroke-width="1.5" fill="none" stroke-dasharray="2,2"/>
                </svg>
            </div>
            <div class="loading-text">Loading...</div>
        </div>
    </div>

    <!-- Navigation Bar section -->
    <nav class="navbar">
        <div class="NavBar">
            <div class="logo">
                <a href="Landing.html"><img src="../assets/icons/Logo.png" alt="BikyMecto Logo"></a>
            </div>
            <div class="NavBar_toggle" id="mobile-menu">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
            <ul class="NavBar_Menu">
                <li class="NavBar_item">
                    <a href="./Landing.html" class="NavBar_link">Home</a>
                </li>
                <li class="NavBar_item">
                    <a href="./Landing.html#About" class="NavBar_link">About Us</a>
                </li>
                <li class="NavBar_item">
                    <a href="./howitworks.html" class="NavBar_link">How It Works</a>
                </li>
                <li class="NavBar_item">
                    <a href="./services.html" class="NavBar_link">Services</a>
                </li>
                <li class="NavBar_btn">
                    <a href="./NewestLogIn.html" class="Button">Log in</a>
                    <a href="./NewestSignup.html" class="Button2">Sign Up</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="settings-container">
        <div class="settings-wrapper">
            <h1 class="settings-title">Profile</h1>
            <p style="text-align: center; color: var(--muted-foreground); margin-top: 1rem;">Profile page coming soon...</p>
            <h2 class="settings-subtitle">Account Settings</h2>
            <p style="text-align: center; color: var(--muted-foreground);
    margin-top: 1rem;">Account settings coming soon...</p>

        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer__top">
            <div class="footer__brand">
                <a href="Landing.html" class="footer__logo" aria-label="BikyMecto home">
                    <img src="../assets/icons/Logo.png" alt="BikyMecto logo">
                </a>
                <p class="footer__tagline">
                    Your eco-friendly bike rental and ride-sharing platform. Join us in making transportation sustainable and fun!
                </p>
            </div>

            <nav class="footer__nav" aria-label="Footer navigation">
                <ul class="footer__list">
                    <li><a href="./Landing.html">Home</a></li>
                    <li><a href="./howitworks.html">How It Works</a></li>
                    <li><a href="./services.html">Rent a Bike</a></li>
                    <li><a href="./find-ride.html">Co-Op Rides</a></li>
                </ul>
            </nav>

            <div class="footer__contact">
                <h3>Contact Us</h3>
                <ul>
                    <li>
                        <span class="footer__icon" aria-hidden="true">✉</span>
                        <a href="mailto:bikymecto@gmail.com">bikymecto@gmail.com</a>
                    </li>
                    <li>
                        <span class="footer__icon" aria-hidden="true">☎</span>
                        <a href="tel:+15551234567">+1 (555) 123-4567</a>
                    </li>
                    <li>
                        <span class="footer__icon" aria-hidden="true">📍</span>
                        <address>123 Green Street, Eco City</address>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="footer__divider" aria-hidden="true">

        <div class="footer__bottom">
            <p>© 2025 BikyMecto. All rights reserved.</p>
        </div>
    </footer>

    <script src="../js/auth.js"></script>
    <script src="../js/LandingPage/NavBar.js"></script>
    <script src="../js/loading.js"></script>
</body>
</html>

