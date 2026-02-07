// js/logInVlid.js
let username = document.querySelector("#username"),
    password = document.querySelector("#password"),
    submitBtn = document.querySelector("#submitBtn"),
    small = document.querySelector("small");

submitBtn.addEventListener("click", (event) => {
    event.preventDefault();
    checkInputs();
});

function checkInputs() {
    small.innerText = "";
    username.className = "";
    password.className = "";

    const usernameValue = username.value.trim();
    const passwordValue = password.value.trim();

    let hasError = false;

    if (usernameValue === "") {
        setErrorFor(username, "Username cannot be blank");
        hasError = true;
    } else {
        setSuccessFor(username);
    }

    if (passwordValue === "") {
        setErrorFor(password, "Password cannot be blank");
        hasError = true;
    } else if (passwordValue.length < 6) {
        setErrorFor(password, "Password must be at least 6 characters");
        hasError = true;
    } else {
        setSuccessFor(password);
    }

    if (!hasError) {
        performLogin(usernameValue, passwordValue);
    }
}

function setErrorFor(input, message) {
    small.innerText += (small.innerText ? "\n" : "") + message;
    small.style.color = "red";
    input.className = "error";
}

function setSuccessFor(input) {
    input.className = "success";
}

function performLogin(usernameValue, passwordValue) {
    submitBtn.textContent = "Logging in...";
    submitBtn.disabled = true;
    small.innerText = "";

    fetch('../php/login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            username: usernameValue,
            password: passwordValue
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            small.innerText = 'Login successful! Redirecting...';
            small.style.color = 'green';
            
            // ✅ Use AuthManager to store session properly
            if (typeof AuthManager !== 'undefined') {
                AuthManager.login(data.user);
            } else {
                // Fallback if AuthManager not loaded
                localStorage.setItem('bikymecto_session', JSON.stringify({
                    user: data.user,
                    expires: Date.now() + (24 * 60 * 60 * 1000)
                }));
            }
            
            // ===== NEW: Check if user was trying to rent a specific bike =====
            const intendedBikeId = sessionStorage.getItem('intended_bike_id');
            const intendedBikePhoto = sessionStorage.getItem('intended_bike_photo');
            
            if (intendedBikeId && intendedBikePhoto) {
                // Clear session storage
                sessionStorage.removeItem('intended_bike_id');
                sessionStorage.removeItem('intended_bike_photo');
                
                // Redirect to bike rental page
                setTimeout(() => {
                    window.location.href = `./RENT.html?bike_id=${intendedBikeId}&photo=${encodeURIComponent(intendedBikePhoto)}`;
                }, 1000);
            } else {
                // Normal redirect to landing page
                setTimeout(() => {
                    window.location.href = './Landing.html?login=success';
                }, 1000);
            }
        } else {
            small.innerText = data.message || 'Login failed. Please try again.';
            small.style.color = 'red';
            submitBtn.textContent = 'Login';
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Login error:', error);
        small.innerText = 'An error occurred. Please check your connection.';
        small.style.color = 'red';
        submitBtn.textContent = 'Login';
        submitBtn.disabled = false;
    });
}