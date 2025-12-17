
let fullname = document.querySelector("#fullname"),
    email = document.querySelector("#email"),
    username = document.querySelector("#username"),
    password = document.querySelector("#password"),
    confirmPassword = document.querySelector("#confirm-password"),
    submitBtn = document.querySelector("#submitBtn"),
    small = document.querySelector("small");

submitBtn.addEventListener("click", (event) => {
    event.preventDefault();
    checkInputs();
});

async function checkInputs() {
    
    small.innerText = "";
    fullname.className = "";
    email.className = "";
    username.className = "";
    password.className = "";
    confirmPassword.className = "";

    const fullnameValue = fullname.value.trim();
    const emailValue = email.value.trim();
    const usernameValue = username.value.trim();
    const passwordValue = password.value.trim();
    const confirmPasswordValue = confirmPassword.value.trim();

    let isValid = true;

    if (fullnameValue === "") {
        setErrorFor(fullname, "Full name cannot be blank");
        isValid = false;
    } else {
        setSuccessFor(fullname);
    }

    if (emailValue === "") {
        setErrorFor(email, "Email cannot be blank");
        isValid = false;
    } else if (!isEmail(emailValue)) {
        setErrorFor(email, "Email is not valid");
        isValid = false;
    } else {
        setSuccessFor(email);
    }

    if (usernameValue === "") {
        setErrorFor(username, "Username cannot be blank");
        isValid = false;
    } else {
        setSuccessFor(username);
    }

    if (passwordValue === "") {
        setErrorFor(password, "Password cannot be blank");
        isValid = false;
    } else if (passwordValue.length < 6) {
        setErrorFor(password, "Password must be at least 6 characters");
        isValid = false;
    } else {
        setSuccessFor(password);
    }

    if (confirmPasswordValue === "") {
        setErrorFor(confirmPassword, "Please confirm your password");
        isValid = false;
    } else if (confirmPasswordValue !== passwordValue) {
        setErrorFor(confirmPassword, "Passwords do not match");
        isValid = false;
    } else {
        setSuccessFor(confirmPassword);
    }

    if (!isValid) return;

    try {
        const response = await fetch("../php/NewestSignup.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify({
                fullname: fullnameValue,
                email: emailValue,
                username: usernameValue,
                password: passwordValue,
                confirm_password: confirmPasswordValue
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to sign up. Please try again.");
        }

        if (typeof AuthManager !== 'undefined') {
            AuthManager.login({
                username: result.user.username,
                email: result.user.email,
                fullname: result.user.fullname
            });
            
            setTimeout(() => {
                window.location.href = "./Landing.html";
            }, 100);
        } else {
            window.location.href = "./Landing.html";
        }
    } catch (error) {
        setErrorFor(fullname, "");
        setErrorFor(username, "");
        setErrorFor(password, error.message || "Signup failed");
    }
}

function setErrorFor(input, message) {
    if (message) {
        const prefix = small.innerText ? "\n" : "";
        small.innerText += prefix + message;
    }
    input.className = "error";
}

function setSuccessFor(input) {
    input.className = "success";
}

function isEmail(email) {
    return /^([a-zA-Z0-9_\-\.]+)@([a-zA-Z0-9_\-\.]+)\.([a-zA-Z]{2,5})$/.test(email);
}
