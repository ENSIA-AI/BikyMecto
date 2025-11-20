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
      required: true,
      message: "Name is required and should only contain letters",
      regex: /^[A-Za-z\s]+$/ // <-- only letters and spaces
    },
    age: {
      required: true,
      message: "Age must be 16 or older", validateAge: true },
    phone: {
      required: true,
      regex: /^\+?[0-9\s()-]+$/,
      message: "Enter a valid phone number"
    },
    text: {
      required: false,
    }
    
    
  };

  for (const id in fields) {
    const input = document.getElementById(id);
    const value = input.value.trim();
    const rule = fields[id];

    if (rule.validateAge) {
      if (value === "" || Number(value) < 16) {
        setError(id, rule.message);
      } else {
        setSuccess(id);
      }
      continue;
    }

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
  // Select all headings, paragraphs, and cards
  const elements = document.querySelectorAll(
    "h1, h2, h3, p, .trip-details-card, .privacyInformation, .user-info-card"
  );

  // Add 'reveal' class to all elements for initial hidden state
  elements.forEach((el, i) => {
    el.classList.add("reveal");
    el.style.transitionDelay = (i * 0.05) + "s"; // optional stagger effect
  });

  // IntersectionObserver to trigger animation on scroll
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("show");
      }
    });
  }, { threshold: 0.1 });

  elements.forEach(el => observer.observe(el));
});
