// signup-verification.js - COMPLETE FIX
// Handles email verification during signup process

document.addEventListener('DOMContentLoaded', function() {
    const signupForm = document.getElementById('signup-form');
    const verificationModal = document.getElementById('verification-modal');
    const verificationEmailSpan = document.getElementById('verification-email');
    const codeInputs = document.querySelectorAll('.code-input');
    const verifyBtn = document.getElementById('verify-code-btn');
    const resendBtn = document.getElementById('resend-code-btn');
    const cancelBtn = document.getElementById('cancel-verification-btn');
    const verificationMessage = document.getElementById('verification-message');
    const timerText = document.getElementById('timer-text');
    const loadingOverlay = document.getElementById('loading-overlay');

    let currentEmail = '';
    let currentFullname = '';
    let verificationTimer = null;
    let timeRemaining = 900; // 15 minutes in seconds

    // Handle form submission
    signupForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const fullname = document.getElementById('fullname').value.trim();
        const email = document.getElementById('email').value.trim();
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm-password').value;

        // Basic validation
        if (!fullname || !email || !username || !password || !confirmPassword) {
            showMessage('All fields are required', 'error');
            return;
        }

        if (!isValidEmail(email)) {
            showMessage('Please enter a valid email address', 'error');
            return;
        }

        if (password !== confirmPassword) {
            showMessage('Passwords do not match', 'error');
            return;
        }

        if (password.length < 6) {
            showMessage('Password must be at least 6 characters long', 'error');
            return;
        }

        // Store data for later use
        currentEmail = email;
        currentFullname = fullname;

        // Send verification code
        await sendVerificationCode(email, fullname);
    });

    // Send verification code to email
    async function sendVerificationCode(email, fullname) {
        showLoading(true);
        clearVerificationInputs();
        verificationMessage.innerHTML = '';

        try {
            const response = await fetch('../php/send_signup_verification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email, fullname })
            });

            const data = await response.json();

            if (data.success) {
                // Show verification modal
                verificationEmailSpan.textContent = email;
                verificationModal.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Focus first input
                codeInputs[0].focus();
                
                // Start timer
                startTimer();
                
                showMessage('Verification code sent! Please check your email.', 'success', verificationMessage);
            } else {
                showMessage(data.message || 'Failed to send verification code', 'error');
            }
        } catch (error) {
            console.error('Error sending verification code:', error);
            showMessage('Network error. Please check your connection and try again.', 'error');
        } finally {
            showLoading(false);
        }
    }

    // Handle code input
    codeInputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
            const value = e.target.value;

            // Only allow digits
            if (!/^\d$/.test(value)) {
                e.target.value = '';
                return;
            }

            // Move to next input
            if (value && index < codeInputs.length - 1) {
                codeInputs[index + 1].focus();
            }
        });

        input.addEventListener('keydown', function(e) {
            // Handle backspace
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                codeInputs[index - 1].focus();
                codeInputs[index - 1].value = '';
            }

            // Handle paste
            if (e.key === 'v' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                navigator.clipboard.readText().then(text => {
                    const digits = text.replace(/\D/g, '').slice(0, 6);
                    digits.split('').forEach((digit, i) => {
                        if (codeInputs[i]) {
                            codeInputs[i].value = digit;
                        }
                    });
                    if (digits.length === 6) {
                        codeInputs[5].focus();
                    }
                });
            }
        });
    });

    // Verify code
    verifyBtn.addEventListener('click', async function() {
        const code = Array.from(codeInputs).map(input => input.value).join('');

        if (code.length !== 6) {
            showMessage('Please enter all 6 digits', 'error', verificationMessage);
            return;
        }

        await verifyCode(code);
    });

    // Verify the code with server
    async function verifyCode(code) {
        showLoading(true);
        verifyBtn.disabled = true;

        try {
            const response = await fetch('../php/verify_signup_code.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: currentEmail, code })
            });

            const data = await response.json();

            if (data.success) {
                showMessage('Email verified successfully! Creating your account...', 'success', verificationMessage);
                stopTimer();
                
                // Submit the actual signup form
                setTimeout(() => {
                    submitSignupForm();
                }, 1500);
            } else {
                showMessage(data.message || 'Invalid verification code', 'error', verificationMessage);
                clearVerificationInputs();
                codeInputs[0].focus();
                verifyBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error verifying code:', error);
            showMessage('Network error. Please try again.', 'error', verificationMessage);
            verifyBtn.disabled = false;
        } finally {
            showLoading(false);
        }
    }

    // Submit the actual signup form - THIS IS THE KEY FIX!
    async function submitSignupForm() {
        console.log('=== STARTING SIGNUP SUBMISSION ===');
        const formData = new FormData(signupForm);

        try {
            const response = await fetch('../php/NewestSignup.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json', // This tells PHP to return JSON
                    'X-Requested-With': 'XMLHttpRequest' // This also indicates AJAX
                },
                body: formData
            });

            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);

            const contentType = response.headers.get('content-type');
            console.log('Content-Type:', contentType);

            if (contentType && contentType.includes('application/json')) {
                const data = await response.json();
                console.log('JSON Response:', data);
                
                if (data.success && data.user) {
                    console.log('Signup successful! User data:', data.user);
                    
                    // CRITICAL FIX: Store user in localStorage IMMEDIATELY
                    if (typeof AuthManager !== 'undefined') {
                        console.log('Storing in AuthManager...');
                        AuthManager.login(data.user);
                        console.log('Stored! Session:', localStorage.getItem('bikymecto_session'));
                    } else {
                        console.error('AuthManager not found! Storing manually...');
                        // Fallback: store manually
                        const sessionData = {
                            user: data.user,
                            expires: Date.now() + (24 * 60 * 60 * 1000)
                        };
                        localStorage.setItem('bikymecto_session', JSON.stringify(sessionData));
                    }
                    
                    // Small delay to ensure storage completes
                    await new Promise(resolve => setTimeout(resolve, 100));
                    
                    console.log('Redirecting to Landing page...');
                    // Redirect with signup flag
                    window.location.href = '../html/Landing.html?signup=success';
                } else {
                    console.error('Signup failed:', data);
                    showMessage(data.message || 'Signup failed', 'error', verificationMessage);
                }
            } else {
                console.error('Non-JSON response received');
                // If we got redirected, just follow it
                if (response.redirected) {
                    console.log('Following redirect to:', response.url);
                    window.location.href = response.url;
                } else {
                    const text = await response.text();
                    console.error('Response text:', text);
                    showMessage('Unexpected response from server', 'error', verificationMessage);
                }
            }
        } catch (error) {
            console.error('ERROR during signup:', error);
            showMessage('Signup error. Please try again.', 'error', verificationMessage);
        }
    }

    // Resend verification code
    resendBtn.addEventListener('click', async function() {
        if (!currentEmail) return;

        resendBtn.disabled = true;
        await sendVerificationCode(currentEmail, currentFullname);
        
        setTimeout(() => {
            resendBtn.disabled = false;
        }, 3000);
    });

    // Cancel verification
    cancelBtn.addEventListener('click', function() {
        closeVerificationModal();
    });

    // Close modal function
    function closeVerificationModal() {
        verificationModal.classList.remove('active');
        document.body.style.overflow = '';
        clearVerificationInputs();
        stopTimer();
    }

    // Clear verification inputs
    function clearVerificationInputs() {
        codeInputs.forEach(input => input.value = '');
    }

    // Timer functions
    function startTimer() {
        timeRemaining = 900; // 15 minutes
        updateTimerDisplay();
        
        verificationTimer = setInterval(() => {
            timeRemaining--;
            updateTimerDisplay();
            
            if (timeRemaining <= 0) {
                stopTimer();
                showMessage('Verification code expired. Please request a new one.', 'error', verificationMessage);
                verifyBtn.disabled = true;
            }
        }, 1000);
    }

    function stopTimer() {
        if (verificationTimer) {
            clearInterval(verificationTimer);
            verificationTimer = null;
        }
    }

    function updateTimerDisplay() {
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        timerText.textContent = `Code expires in ${minutes}:${seconds.toString().padStart(2, '0')}`;
    }

    // Utility functions
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function showMessage(message, type, container = null) {
        const messageDiv = document.createElement('div');
        messageDiv.className = type === 'error' ? 'error-message' : 'success-message';
        messageDiv.textContent = message;

        if (container) {
            container.innerHTML = '';
            container.appendChild(messageDiv);
        } else {
            // Show in form
            const existingMessage = signupForm.querySelector('.error-message, .success-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            signupForm.insertBefore(messageDiv, signupForm.firstChild);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }
    }

    function showLoading(show) {
        if (loadingOverlay) {
            loadingOverlay.style.display = show ? 'flex' : 'none';
        }
    }

    // Close modal when clicking outside
    verificationModal.addEventListener('click', function(e) {
        if (e.target === verificationModal) {
            closeVerificationModal();
        }
    });

    // Handle Enter key on code inputs
    codeInputs.forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                verifyBtn.click();
            }
        });
    });
});