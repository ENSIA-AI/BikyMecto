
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

function checkInputs() {
    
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

    if (fullnameValue === "") {
        setErrorFor(fullname, "Full name cannot be blank");
    } else {
        setSuccessFor(fullname);
    }

    if (emailValue === "") {
        setErrorFor(email, "Email cannot be blank");
    } else if (!isEmail(emailValue)) {
        setErrorFor(email, "Email is not valid");
    } else {
        setSuccessFor(email);
    }

    if (usernameValue === "") {
        setErrorFor(username, "Username cannot be blank");
    } else {
        setSuccessFor(username);
    }

    if (passwordValue === "") {
        setErrorFor(password, "Password cannot be blank");
    } else if (passwordValue.length < 6) {
        setErrorFor(password, "Password must be at least 6 characters");
    } else {
        setSuccessFor(password);
    }

    if (confirmPasswordValue === "") {
        setErrorFor(confirmPassword, "Please confirm your password");
    } else if (confirmPasswordValue !== passwordValue) {
        setErrorFor(confirmPassword, "Passwords do not match");
    } else {
        setSuccessFor(confirmPassword);
    }
}

function setErrorFor(input, message) {
    small.innerText += "\n" + message;
    input.className = "error";
}

function setSuccessFor(input) {
    input.className = "success";
}

function isEmail(email) {
    return /^([a-zA-Z0-9_\-\.]+)@([a-zA-Z0-9_\-\.]+)\.([a-zA-Z]{2,5})$/.test(email);
}
