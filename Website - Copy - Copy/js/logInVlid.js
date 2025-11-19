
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
}

function setErrorFor(input, message) {
    small.innerText += "\n" + message;
    input.className = "error";
}

function setSuccessFor(input) {
    input.className = "success";
}
