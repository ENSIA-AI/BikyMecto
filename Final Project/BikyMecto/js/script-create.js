// Simplified JavaScript - UI Formatting Only (No Validation)
// All validation is handled by PHP on the server side

/* =========================
   AGE INPUT - LIMIT TO 100
========================= */
const ageInput = document.getElementById("age");
if (ageInput) {
  ageInput.addEventListener("input", () => {
    let value = parseInt(ageInput.value);
    if (value > 100) {
      ageInput.value = 100;
    }
  });
}

/* =========================
   DATE - SMART INPUT FORMATTING
========================= */
const dateInput = document.getElementById("date");
if (dateInput) {
  dateInput.addEventListener("input", (e) => {
    let v = dateInput.value.replace(/\D/g, "");
    v = v.slice(0, 8);
    
    if (v.length >= 1) {
      let month = v.slice(0, 2);
      if (month.length === 2) {
        let monthNum = parseInt(month);
        if (monthNum > 12) {
          v = '12' + v.slice(2);
        } else if (monthNum < 1 && month.length === 2) {
          v = '01' + v.slice(2);
        }
      }
      
      if (v.length >= 3) {
        let day = v.slice(2, 4);
        if (day.length === 2) {
          let dayNum = parseInt(day);
          let monthNum = parseInt(v.slice(0, 2));
          
          const daysInMonth = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
          let maxDays = monthNum >= 1 && monthNum <= 12 ? daysInMonth[monthNum - 1] : 31;
          
          if (dayNum > maxDays) {
            v = v.slice(0, 2) + maxDays.toString().padStart(2, '0') + v.slice(4);
          } else if (dayNum < 1 && day.length === 2) {
            v = v.slice(0, 2) + '01' + v.slice(4);
          }
        }
      }
    }
    
    if (v.length >= 5) {
      dateInput.value = v.slice(0, 2) + '/' + v.slice(2, 4) + '/' + v.slice(4);
    } else if (v.length >= 3) {
      dateInput.value = v.slice(0, 2) + '/' + v.slice(2);
    } else {
      dateInput.value = v;
    }
  });
}

/* =========================
   TIME - COMPACT AM/PM BUTTONS (INLINE)
========================= */
const timeInput = document.getElementById("time");
if (timeInput) {
  timeInput.placeholder = "00:00";
  
  // Create compact inline AM/PM buttons
  const timeGroup = timeInput.closest('.input-group');
  const inputWrapper = document.createElement('div');
  inputWrapper.style.cssText = `
    display: flex;
    align-items: center;
    gap: 8px;
  `;
  
  // Move input into wrapper
  timeInput.parentNode.insertBefore(inputWrapper, timeInput);
  inputWrapper.appendChild(timeInput);
  timeInput.style.flex = '1';
  
  // Create compact button container
  const ampmContainer = document.createElement('div');
  ampmContainer.style.cssText = `
    display: flex;
    gap: 4px;
    flex-shrink: 0;
  `;
  
  const amButton = document.createElement('button');
  amButton.type = 'button';
  amButton.textContent = 'AM';
  amButton.style.cssText = `
    padding: 8px 12px;
    border: 2px solid #ddd;
    background: white;
    border-radius: 5px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    min-width: 45px;
  `;
  
  const pmButton = document.createElement('button');
  pmButton.type = 'button';
  pmButton.textContent = 'PM';
  pmButton.style.cssText = amButton.style.cssText;
  
  ampmContainer.appendChild(amButton);
  ampmContainer.appendChild(pmButton);
  inputWrapper.appendChild(ampmContainer);
  
  let selectedPeriod = '';
  
  // Check if there's a pre-filled value with AM/PM
  if (timeInput.value) {
    const match = timeInput.value.match(/(AM|PM)$/i);
    if (match) {
      selectedPeriod = match[1].toUpperCase();
      if (selectedPeriod === 'AM') {
        amButton.style.background = '#00552d';
        amButton.style.color = 'white';
        amButton.style.borderColor = '#00552d';
      } else {
        pmButton.style.background = '#00552d';
        pmButton.style.color = 'white';
        pmButton.style.borderColor = '#00552d';
      }
    }
  }
  
  // AM button click
  amButton.addEventListener('click', () => {
    selectedPeriod = 'AM';
    amButton.style.background = '#00552d';
    amButton.style.color = 'white';
    amButton.style.borderColor = '#00552d';
    pmButton.style.background = 'white';
    pmButton.style.color = 'black';
    pmButton.style.borderColor = '#ddd';
    updateTimeValue();
  });
  
  // PM button click
  pmButton.addEventListener('click', () => {
    selectedPeriod = 'PM';
    pmButton.style.background = '#00552d';
    pmButton.style.color = 'white';
    pmButton.style.borderColor = '#00552d';
    amButton.style.background = 'white';
    amButton.style.color = 'black';
    amButton.style.borderColor = '#ddd';
    updateTimeValue();
  });
  
  function updateTimeValue() {
    const timeOnly = timeInput.value.replace(/\s?(AM|PM)$/i, '').trim();
    if (timeOnly && selectedPeriod) {
      timeInput.value = timeOnly + ' ' + selectedPeriod;
    }
  }
  
  // Time input formatting
  timeInput.addEventListener("input", (e) => {
    let v = timeInput.value.replace(/[^\d:]/g, '');
    v = v.replace(/\s?(AM|PM)$/i, '');
    
    const numbers = v.replace(/:/g, '');
    
    if (numbers.length >= 1) {
      let hours = numbers.slice(0, 2);
      let minutes = numbers.slice(2, 4);
      
      if (hours.length === 2) {
        let h = parseInt(hours);
        if (h > 12) hours = '12';
        if (h < 0) hours = '00';
      }
      
      if (minutes.length === 2) {
        let m = parseInt(minutes);
        if (m > 59) minutes = '59';
        if (m < 0) minutes = '00';
      }
      
      if (minutes.length > 0) {
        v = hours.padStart(2, '0') + ':' + minutes.padStart(2, '0');
      } else if (hours.length > 0) {
        v = hours.padStart(2, '0');
        if (numbers.length > 2) v += ':';
      }
    }
    
    timeInput.value = v;
    
    if (selectedPeriod && v.match(/^\d{2}:\d{2}$/)) {
      timeInput.value = v + ' ' + selectedPeriod;
    }
  });
  
  timeInput.addEventListener("blur", () => {
    const value = timeInput.value.trim();
    
    if (value && /^\d{2}:\d{2}$/.test(value)) {
      if (selectedPeriod) {
        timeInput.value = value + ' ' + selectedPeriod;
      }
    }
  });
}

/* =========================
   DURATION - HOUR FORMAT (HH:MM)
========================= */
const durationInput = document.getElementById("duration");
if (durationInput) {
  durationInput.placeholder = "00:00";
  
  durationInput.addEventListener("input", (e) => {
    let v = durationInput.value.replace(/[^\d:]/g, '');
    const numbers = v.replace(/:/g, '');
    
    if (numbers.length >= 1) {
      let hours = numbers.slice(0, 2);
      let minutes = numbers.slice(2, 4);
      
      // Cap hours at 23
      if (hours.length === 2) {
        let h = parseInt(hours);
        if (h > 23) hours = '23';
      }
      
      // Cap minutes at 59
      if (minutes.length === 2) {
        let m = parseInt(minutes);
        if (m > 59) minutes = '59';
      }
      
      // Format
      if (minutes.length > 0) {
        v = hours.padStart(2, '0') + ':' + minutes.padStart(2, '0');
      } else if (hours.length > 0) {
        v = hours.padStart(2, '0');
        if (numbers.length > 2) v += ':';
      }
    }
    
    durationInput.value = v;
  });
}

/* =========================
   PHONE AUTO FORMAT
========================= */
const phoneInput = document.getElementById("phone");
if (phoneInput) {
  phoneInput.addEventListener("input", () => {
    let v = phoneInput.value.replace(/\D/g, "").slice(0, 10);
    
    if (v.length >= 8) {
      phoneInput.value = v.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d+)/, "$1 $2 $3 $4 $5");
    } else if (v.length >= 6) {
      phoneInput.value = v.replace(/(\d{2})(\d{2})(\d{2})(\d+)/, "$1 $2 $3 $4");
    } else if (v.length >= 4) {
      phoneInput.value = v.replace(/(\d{2})(\d{2})(\d+)/, "$1 $2 $3");
    } else if (v.length >= 2) {
      phoneInput.value = v.replace(/(\d{2})(\d+)/, "$1 $2");
    } else {
      phoneInput.value = v;
    }
  });
}

/* =========================
   REMOVE ERROR CLASS ON INPUT - CLEAR ERRORS WHEN USER TYPES
========================= */
document.querySelectorAll('.input-group input').forEach(input => {
  // Remove error when user starts typing
  input.addEventListener('input', () => {
    const group = input.closest('.input-group');
    if (group && group.classList.contains('error')) {
      group.classList.remove('error');
      
      // Reset the small message to default text
      const smallElem = group.querySelector('small');
      if (smallElem) {
        // Remove error styling from the small element
        smallElem.style.color = '';
        smallElem.style.fontWeight = '';
        
        // Clear error text if it exists
        const inputName = input.getAttribute('name');
        if (inputName === 'phone') {
          smallElem.textContent = 'Your phone number will only be visible to riders you accept';
        } else if (inputName === 'duration') {
          smallElem.textContent = 'Format: HH:MM (e.g., 01:30 for 1h 30min)';
        } else if (inputName === 'conditions') {
          smallElem.textContent = 'Describe your riding pace, skill level requirements, and any special conditions';
        } else if (inputName === 'name') {
          smallElem.textContent = 'Your name is automatically filled from your account';
        } else {
          smallElem.textContent = '';
        }
      }
    }
  });
  
  // Also remove error on focus
  input.addEventListener('focus', () => {
    const group = input.closest('.input-group');
    if (group && group.classList.contains('error')) {
      group.classList.remove('error');
    }
  });
});

/* =========================
   CANCEL BUTTON
========================= */
const cancelBtn = document.querySelector('.cancel');
if (cancelBtn) {
  cancelBtn.addEventListener('click', (e) => {
    // Check if button is actually a link
    if (cancelBtn.tagName.toLowerCase() === 'button') {
      e.preventDefault();
      if (confirm('Are you sure you want to cancel? All entered data will be lost.')) {
        window.location.href = 'find-ride.php';
      }
    }
  });
}