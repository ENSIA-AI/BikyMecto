const form = document.querySelector("form");

if (form) {
  form.addEventListener("submit", function (e) {
    e.preventDefault(); // Always prevent default first, then submit manually if valid
    
    let isValid = true;

    // Helper functions
    function setError(id, message) {
      const input = document.getElementById(id);
      if (!input) return;
      
      const group = input.parentElement;
      const small = group.querySelector("small");

      group.classList.add("error");
      group.classList.remove("success");

      if (small) {
        small.innerText = message;
        small.style.color = "#e74c3c";
        small.style.fontWeight = "500";
      }

      isValid = false;
    }

    function setSuccess(id) {
      const input = document.getElementById(id);
      if (!input) return;
      
      const group = input.parentElement;
      const small = group.querySelector("small");

      group.classList.remove("error");
      group.classList.add("success");

      if (small && id !== 'phone' && id !== 'name') { // Keep helper text for phone and name
        small.innerText = "";
      }
    }

    // ===================================================================
    // SECURITY VALIDATION FUNCTIONS
    // ===================================================================
    
    // Check for SQL injection patterns
    function containsSQLInjection(value) {
      const sqlPatterns = [
        /(\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|EXEC|UNION|SCRIPT)\b)/i,
        /(--|;|\/\*|\*\/|xp_|sp_)/i,
        /('|"|;|<|>|\\)/
      ];
      return sqlPatterns.some(pattern => pattern.test(value));
    }

    // Check for XSS patterns
    function containsXSS(value) {
      const xssPatterns = [
        /<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi,
        /javascript:/gi,
        /on\w+\s*=/gi, // onclick, onload, etc.
        /<iframe/gi,
        /<embed/gi,
        /<object/gi
      ];
      return xssPatterns.some(pattern => pattern.test(value));
    }

    // Sanitize input (basic HTML entity encoding)
    function sanitizeInput(value) {
      return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#x27;')
        .replace(/\//g, '&#x2F;');
    }

    // ===================================================================
    // NAME VALIDATION
    // ===================================================================
    const nameInput = document.getElementById("name");
    if (nameInput && !nameInput.hasAttribute('readonly')) {
      const nameValue = nameInput.value.trim();
      
      if (nameValue === "") {
        setError("name", "❌ Name is required");
      } else if (nameValue.length < 2) {
        setError("name", "❌ Name must be at least 2 characters");
      } else if (nameValue.length > 50) {
        setError("name", "❌ Name is too long (max 50 characters)");
      } else if (!/^[A-Za-zÀ-ÿ\s'-]+$/.test(nameValue)) {
        setError("name", "❌ Name can only contain letters, spaces, hyphens, and apostrophes");
      } else if (containsSQLInjection(nameValue) || containsXSS(nameValue)) {
        setError("name", "❌ Invalid characters detected");
      } else {
        setSuccess("name");
      }
    }

    // ===================================================================
    // AGE VALIDATION
    // ===================================================================
    const ageInput = document.getElementById("age");
    if (ageInput) {
      const ageValue = ageInput.value.trim();
      const age = Number(ageValue);
      
      if (ageValue === "") {
        setError("age", "❌ Age is required");
      } else if (isNaN(age)) {
        setError("age", "❌ Age must be a number");
      } else if (age < 16) {
        setError("age", "❌ You must be at least 16 years old");
      } else if (age > 120) {
        setError("age", "❌ Please enter a valid age");
      } else {
        setSuccess("age");
      }
    }

    // ===================================================================
    // ALGERIAN PHONE NUMBER VALIDATION
    // ===================================================================
    const phoneInput = document.getElementById("phone");
    if (phoneInput) {
      let phoneValue = phoneInput.value.trim();
      
      // Remove all spaces, dashes, parentheses for validation
      const cleanPhone = phoneValue.replace(/[\s\-()]/g, '');
      
      if (phoneValue === "") {
        setError("phone", "❌ Phone number is required");
      } else if (!/^\d+$/.test(cleanPhone)) {
        setError("phone", "❌ Phone number can only contain digits");
      } else if (cleanPhone.length !== 10) {
        setError("phone", "❌ Phone number must be exactly 10 digits");
      } else if (!/^(05|06|07)/.test(cleanPhone)) {
        setError("phone", "❌ Phone must start with 05, 06, or 07");
      } else if (containsSQLInjection(phoneValue)) {
        setError("phone", "❌ Invalid phone number format");
      } else {
        // Valid Algerian phone number
        setSuccess("phone");
        // Format it nicely: 05 12 34 56 78
        const formatted = cleanPhone.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5');
        phoneInput.value = formatted;
      }
    }

    // ===================================================================
    // MESSAGE VALIDATION (Optional but needs security check)
    // ===================================================================
    const messageInput = document.getElementById("message");
    if (messageInput) {
      const messageValue = messageInput.value.trim();
      
      if (messageValue !== "") {
        if (messageValue.length > 500) {
          setError("message", "❌ Message is too long (max 500 characters)");
        } else if (containsSQLInjection(messageValue)) {
          setError("message", "❌ Message contains invalid characters");
        } else if (containsXSS(messageValue)) {
          setError("message", "❌ Message contains invalid HTML/scripts");
        } else {
          setSuccess("message");
        }
      } else {
        // Message is optional, so no error if empty
        setSuccess("message");
      }
    }

    // ===================================================================
    // CHECKBOX VALIDATION
    // ===================================================================
    const checkbox = document.getElementById("agree");
    if (checkbox && !checkbox.checked) {
      // Create or update error message near checkbox
      const checkboxGroup = checkbox.closest('.checkbox');
      let errorSpan = checkboxGroup.querySelector('.checkbox-error');
      
      if (!errorSpan) {
        errorSpan = document.createElement('small');
        errorSpan.className = 'checkbox-error';
        errorSpan.style.color = '#e74c3c';
        errorSpan.style.display = 'block';
        errorSpan.style.marginTop = '8px';
        errorSpan.style.fontWeight = '500';
        checkboxGroup.appendChild(errorSpan);
      }
      
      errorSpan.innerText = "❌ You must agree to the conditions";
      isValid = false;
    } else if (checkbox) {
      const errorSpan = checkbox.closest('.checkbox').querySelector('.checkbox-error');
      if (errorSpan) {
        errorSpan.remove();
      }
    }

    // ===================================================================
    // ADDITIONAL SECURITY CHECKS
    // ===================================================================
    
    // Check for honeypot (if you add one)
    const honeypot = document.getElementById("website");
    if (honeypot && honeypot.value !== "") {
      console.warn("Bot detected via honeypot");
      isValid = false;
      return; // Stop silently (don't tell bot what went wrong)
    }

    // Rate limiting check (basic client-side)
    const lastSubmitTime = localStorage.getItem('lastSubmitTime');
    const now = Date.now();
    const minInterval = 3000; // 3 seconds between submissions
    
    if (lastSubmitTime && (now - parseInt(lastSubmitTime)) < minInterval) {
      alert("⏱️ Please wait a moment before submitting again");
      isValid = false;
      return;
    }

    // ===================================================================
    // SUBMIT FORM IF VALID
    // ===================================================================
    if (isValid) {
      console.log("✅ Form validation passed");
      
      // Store submission time
      localStorage.setItem('lastSubmitTime', now.toString());
      
      // Show loading overlay
      const loadingOverlay = document.getElementById('loading-overlay');
      if (loadingOverlay) {
        loadingOverlay.style.display = 'flex';
      }
      
      // Disable submit button to prevent double submission
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Sending...';
      }
      
      // Submit the form
      form.submit();
    } else {
      console.log("❌ Form validation failed");
      
      // Scroll to first error
      const firstError = document.querySelector('.error');
      if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  });

  // ===================================================================
  // REAL-TIME PHONE FORMATTING
  // ===================================================================
  const phoneInput = document.getElementById("phone");
  if (phoneInput) {
    phoneInput.addEventListener('input', function(e) {
      let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
      
      // Limit to 10 digits
      if (value.length > 10) {
        value = value.substring(0, 10);
      }
      
      // Format as: 05 12 34 56 78
      if (value.length >= 2) {
        value = value.match(/.{1,2}/g).join(' ');
      }
      
      e.target.value = value;
    });

    // Validate on blur
    phoneInput.addEventListener('blur', function(e) {
      const cleanPhone = e.target.value.replace(/\s/g, '');
      const small = phoneInput.parentElement.querySelector('small');
      
      if (cleanPhone && cleanPhone.length === 10 && /^(05|06|07)/.test(cleanPhone)) {
        if (small && !phoneInput.hasAttribute('readonly')) {
          small.style.color = '#27ae60';
          small.innerText = '✓ Valid Algerian phone number';
        }
      }
    });
  }

  // ===================================================================
  // REAL-TIME AGE VALIDATION
  // ===================================================================
  const ageInput = document.getElementById("age");
  if (ageInput) {
    ageInput.addEventListener('input', function(e) {
      // Only allow numbers
      e.target.value = e.target.value.replace(/\D/g, '');
      
      // Limit to 3 digits
      if (e.target.value.length > 3) {
        e.target.value = e.target.value.substring(0, 3);
      }
    });
  }

  // ===================================================================
  // CHARACTER COUNTER FOR MESSAGE
  // ===================================================================
  const messageInput = document.getElementById("message");
  if (messageInput) {
    const maxLength = 500;
    
    // Create counter element
    const counter = document.createElement('small');
    counter.style.display = 'block';
    counter.style.textAlign = 'right';
    counter.style.color = '#666';
    counter.style.marginTop = '5px';
    messageInput.parentElement.appendChild(counter);
    
    function updateCounter() {
      const remaining = maxLength - messageInput.value.length;
      counter.textContent = `${remaining} characters remaining`;
      
      if (remaining < 50) {
        counter.style.color = '#e74c3c';
      } else if (remaining < 100) {
        counter.style.color = '#f39c12';
      } else {
        counter.style.color = '#666';
      }
    }
    
    messageInput.addEventListener('input', updateCounter);
    updateCounter();
  }
}

// ===================================================================
// ANIMATION CODE (Keep your existing animations)
// ===================================================================
document.addEventListener("DOMContentLoaded", () => {
  const elements = document.querySelectorAll(
    "h1, h2, h3, p, button, img, .card, .ride-card, form, .section"
  );

  elements.forEach((el, i) => {
    el.classList.add("reveal");
    el.style.transitionDelay = (i * 0.015) + "s";
  });

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("show");
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  elements.forEach(el => observer.observe(el));
});

// ===================================================================
// NAVBAR AUTH STATE
// ===================================================================
function updateNavbarAuthState(isLoggedIn) {
    const loggedOutBtn = document.querySelector('.NavBar_auth-logged-out');
    const loggedInBtn = document.querySelector('.NavBar_auth-logged-in');
    
    if (isLoggedIn) {
        if (loggedOutBtn) loggedOutBtn.style.display = 'none';
        if (loggedInBtn) loggedInBtn.style.display = 'flex';
    } else {
        if (loggedOutBtn) loggedOutBtn.style.display = 'flex';
        if (loggedInBtn) loggedInBtn.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const isUserLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
    updateNavbarAuthState(isUserLoggedIn);
});

function updateNotificationCount(count) {
    const badge = document.querySelector('.NavBar_notification-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count === 0 ? 'none' : 'flex';
    }
}

function updateProfilePicture(imageUrl) {
    const profilePic = document.querySelector('.NavBar_profile-pic');
    if (profilePic) {
        profilePic.src = imageUrl;
    }
}