
let username = document.querySelector("#username"),
    password = document.querySelector("#password"),
    submitBtn = document.querySelector("#submitBtn"),
    small = document.querySelector("small");

submitBtn.addEventListener("click", (event) => {
    event.preventDefault();
    checkInputs();
});

async function checkInputs() {
    small.innerText = "";
    username.className = "";
    password.className = "";

    const usernameValue = username.value.trim();
    const passwordValue = password.value.trim();

    let isValid = true;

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

    if (!isValid) return;

    try {
        const response = await fetch("../php/login.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify({ username: usernameValue, password: passwordValue })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to log in. Please try again.");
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
        setErrorFor(username, "");
        setErrorFor(password, error.message || "Login failed");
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
