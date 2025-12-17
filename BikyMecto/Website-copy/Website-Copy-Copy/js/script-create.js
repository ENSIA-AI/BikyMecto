const form = document.querySelector("form");

form.addEventListener("submit", function (e) {
  e.preventDefault();
  let isValid = true;

  // Helper functions
  function setError(id, message) {
    const input = document.getElementById(id);
    const group = input.parentElement;
    const small = group.querySelector("small");

    group.classList.add("error");
    group.classList.remove("success");

    if (small) small.innerText = message;

    isValid = false;
  }

  function setSuccess(id) {
    const input = document.getElementById(id);
    const group = input.parentElement;
    const small = group.querySelector("small");

    group.classList.remove("error");
    group.classList.add("success");

    if (small) small.innerText = "";
  }

  // Inputs
  const fields = {
    name: {
      message: "Name is required and should only contain letters",
      regex: /^[A-Za-z\s]+$/ // <-- only letters and spaces
    },
    age: { message: "Age must be 16 or older", validateAge: true },
    phone: {
      message: "Enter a valid phone number",
      regex: /^\+?[0-9\s()-]+$/,
    },
    position: { message: "Starting point required", regex: /^.+$/ },
    destination: { message: "Destination required", regex: /^.+$/ },
    date: {
      message: "Use MM/DD/YYYY format",
      regex: /^\d{2}\/\d{2}\/\d{4}$/,
    },
    time: {
      message: "Use HH:MM AM/PM format",
      regex: /^\d{2}:\d{2}\s?(AM|PM)$/i,
    },
    duration: { message: "Duration required", regex: /^.+$/ },
    spots: { message: "At least 1 spot required", validateSpots: true },
    conditions: { message: "Please describe conditions", regex: /^.+$/ },
  };

  // Validate all fields dynamically
  for (const id in fields) {
    const input = document.getElementById(id);
    const value = input.value.trim();
    const rule = fields[id];

    // SPECIAL AGE RULE
    if (rule.validateAge) {
      if (value === "" || Number(value) < 16) {
        setError(id, rule.message);
      } else {
        setSuccess(id);
      }
      continue;
    }

    // SPECIAL SPOTS RULE
    if (rule.validateSpots) {
      if (value === "" || Number(value) < 1) {
        setError(id, rule.message);
      } else {
        setSuccess(id);
      }
      continue;
    }

    // REGEX VALIDATION
    if (value === "" || (rule.regex && !rule.regex.test(value))) {
      setError(id, rule.message);
    } else {
      setSuccess(id);
    }
  }

  // If everything is OK → submit normally
  if (isValid) {
    console.log("Form valid → submitting...");
    form.submit();
  }
});
document.addEventListener("DOMContentLoaded", () => {
  // Select only meaningful elements (not every single element on the page)
  const elements = document.querySelectorAll(
    "h1, h2, h3, p, button, img, .card, .ride-card, form, .section"
  );

  // Add initial 'reveal' class
  elements.forEach((el, i) => {
    el.classList.add("reveal");
    el.style.transitionDelay = (i * 0.015) + "s"; // faster stagger effect
  });

  // Faster triggering IntersectionObserver
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("show");
        observer.unobserve(entry.target); // stop observing once shown → faster
      }
    });
  }, { threshold: 0.1 }); // slightly higher threshold = quicker reveal

  elements.forEach(el => observer.observe(el));
});
