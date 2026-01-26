document.addEventListener('DOMContentLoaded', function() {
    if (typeof AuthManager === 'undefined' || !AuthManager.isLoggedIn()) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    const user = AuthManager.getUser();
    if (!user) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    loadUserData();
    setupForms();
});

async function loadUserData() {
    const user = AuthManager.getUser();
    if (user) {
        document.getElementById('fullname').value = user.fullname || '';
        document.getElementById('email').value = user.email || '';
        document.getElementById('username').value = user.username || '';
        document.getElementById('phone').value = user.phone || '';
        
        try {
            const response = await fetch(`../php/getPreferences.php?username=${encodeURIComponent(user.username)}`);
            if (response.ok) {
                const result = await response.json();
                if (result.success && result.preferences) {
                    document.getElementById('emailNotifications').checked = result.preferences.emailNotifications || false;
                    document.getElementById('smsNotifications').checked = result.preferences.smsNotifications || false;
                    document.getElementById('marketingEmails').checked = result.preferences.marketingEmails || false;
                }
            }
        } catch (error) {
            console.error('Failed to load preferences:', error);
        }
    }
}

function setupForms() {
    const accountForm = document.getElementById('accountForm');
    const passwordForm = document.getElementById('passwordForm');
    const preferencesForm = document.getElementById('preferencesForm');
    const ratingsForm = document.getElementById('ratingsForm');

    accountForm.addEventListener('submit', handleAccountUpdate);
    passwordForm.addEventListener('submit', handlePasswordChange);
    preferencesForm.addEventListener('submit', handlePreferencesUpdate);
    if (ratingsForm) {
        ratingsForm.addEventListener('submit', handleRatingSubmit);
    }
}

async function handleAccountUpdate(e) {
    e.preventDefault();
    const messageEl = document.getElementById('accountMessage');
    messageEl.className = 'form-message';
    messageEl.style.display = 'none';

    const fullname = document.getElementById('fullname').value.trim();
    const email = document.getElementById('email').value.trim();
    const username = document.getElementById('username').value.trim();
    const phone = document.getElementById('phone').value.trim();

    if (!fullname || !email || !username) {
        showMessage(messageEl, 'Full name, email, and username are required.', 'error');
        return;
    }

    if (!/^([a-zA-Z0-9_\-\.]+)@([a-zA-Z0-9_\-\.]+)\.([a-zA-Z]{2,5})$/.test(email)) {
        showMessage(messageEl, 'Please enter a valid email address.', 'error');
        return;
    }

    const user = AuthManager.getUser();
    if (!user) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    try {
        const response = await fetch('../php/updateAccount.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                currentUsername: user.username,
                fullname: fullname,
                email: email,
                username: username,
                phone: phone || null
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to update account.');
        }

        AuthManager.login({
            username: result.user.username,
            email: result.user.email,
            fullname: result.user.fullname,
            phone: result.user.phone || ''
        });

        showMessage(messageEl, 'Account updated successfully!', 'success');
    } catch (error) {
        showMessage(messageEl, error.message || 'Failed to update account. Please try again.', 'error');
    }
}

async function handlePasswordChange(e) {
    e.preventDefault();
    const messageEl = document.getElementById('passwordMessage');
    messageEl.className = 'form-message';
    messageEl.style.display = 'none';

    const user = AuthManager.getUser();
    if (!user) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmNewPassword = document.getElementById('confirmNewPassword').value;

    if (!currentPassword || !newPassword || !confirmNewPassword) {
        showMessage(messageEl, 'All fields are required.', 'error');
        return;
    }

    if (newPassword.length < 6) {
        showMessage(messageEl, 'New password must be at least 6 characters.', 'error');
        return;
    }

    if (newPassword !== confirmNewPassword) {
        showMessage(messageEl, 'New passwords do not match.', 'error');
        return;
    }

    try {
        const response = await fetch('../php/changePassword.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                username: user.username,
                currentPassword: currentPassword,
                newPassword: newPassword
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to change password.');
        }

        document.getElementById('passwordForm').reset();
        showMessage(messageEl, 'Password changed successfully!', 'success');
    } catch (error) {
        showMessage(messageEl, error.message || 'Failed to change password. Please try again.', 'error');
    }
}

async function handlePreferencesUpdate(e) {
    e.preventDefault();
    const messageEl = document.getElementById('preferencesMessage');
    messageEl.className = 'form-message';
    messageEl.style.display = 'none';

    const user = AuthManager.getUser();
    if (!user) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    const preferences = {
        username: user.username,
        emailNotifications: document.getElementById('emailNotifications').checked,
        smsNotifications: document.getElementById('smsNotifications').checked,
        marketingEmails: document.getElementById('marketingEmails').checked
    };

    try {
        const response = await fetch('../php/updatePreferences.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(preferences)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to update preferences.');
        }

        showMessage(messageEl, 'Preferences updated successfully!', 'success');
    } catch (error) {
        showMessage(messageEl, error.message || 'Failed to update preferences. Please try again.', 'error');
    }
}

async function handleRatingSubmit(e) {
    e.preventDefault();
    const messageEl = document.getElementById('ratingsMessage');
    messageEl.className = 'form-message';
    messageEl.style.display = 'none';

    const user = AuthManager.getUser();
    if (!user) {
        window.location.href = './NewestLogIn.html';
        return;
    }

    const tripId = document.getElementById('ratingTrip').value ? parseInt(document.getElementById('ratingTrip').value) : null;
    const stars = parseInt(document.getElementById('ratingStars').value);
    const comment = document.getElementById('ratingComment').value.trim();

    if (!stars || stars < 1 || stars > 5) {
        showMessage(messageEl, 'Please select a valid rating (1-5 stars).', 'error');
        return;
    }

    if (!comment) {
        showMessage(messageEl, 'Please enter a comment.', 'error');
        return;
    }

    try {
        const response = await fetch('../php/submitRating.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                username: user.username,
                trip_id: tripId,
                stars: stars,
                comment: comment
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Failed to submit rating.');
        }

        document.getElementById('ratingsForm').reset();
        showMessage(messageEl, 'Rating submitted successfully!', 'success');
    } catch (error) {
        showMessage(messageEl, error.message || 'Failed to submit rating. Please try again.', 'error');
    }
}

function showMessage(element, message, type) {
    element.textContent = message;
    element.className = `form-message ${type}`;
    element.style.display = 'block';
}

