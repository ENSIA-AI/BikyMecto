// services.js - Display bikes with professional styling
document.addEventListener("DOMContentLoaded", async function () {
  const bikesContainer = document.querySelector("#bikesContainer");
  
  if (!bikesContainer) {
    console.error("Bikes container not found - looking for: #bikesContainer");
    return;
  }

  // Show loading message
  bikesContainer.innerHTML = '<p class="loading-message">Loading our amazing bikes...</p>';
  bikesContainer.classList.add('loading');

  // Check authentication status
  let isLoggedIn = false;
  let currentUserId = null;

  try {
    const authRes = await fetch("../php/check_auth.php");
    const authData = await authRes.json();
    isLoggedIn = authData.logged_in;
    currentUserId = authData.user_id;
    console.log("Auth status:", isLoggedIn, "User ID:", currentUserId);
  } catch (err) {
    console.error("Auth check failed:", err);
  }

  // Load bikes
  try {
    const response = await fetch("../php/get_bikes.php");
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const bikes = await response.json();
    console.log("Bikes loaded:", bikes);

    if (bikes.error) {
      bikesContainer.innerHTML = `<p class="error-message">${bikes.error}</p>`;
      bikesContainer.classList.remove('loading');
      return;
    }

    if (!Array.isArray(bikes) || bikes.length === 0) {
      bikesContainer.innerHTML = '<p class="loading-message">No bikes available at this moment. Please check back later!</p>';
      bikesContainer.classList.remove('loading');
      return;
    }

    // Clear loading message and state
    bikesContainer.innerHTML = "";
    bikesContainer.classList.remove('loading');

    // Create bike cards
    bikes.forEach((bike, index) => {
      const bikeCard = createBikeCard(bike, currentUserId, isLoggedIn, index);
      bikesContainer.appendChild(bikeCard);
    });

  } catch (error) {
    console.error("Error loading bikes:", error);
    bikesContainer.innerHTML = '<p class="error-message">Failed to load bikes. Please refresh the page or try again later.</p>';
    bikesContainer.classList.remove('loading');
  }
});

/**
 * Create a professional bike card element
 */
function createBikeCard(bike, currentUserId, isLoggedIn, index) {
  // Determine status
  let statusBadge = "";
  let statusClass = "";
  let buttonText = "";
  let buttonDisabled = "";
  
  if (bike.current_user_id && bike.current_user_id != 0) {
    // Bike is rented
    if (bike.current_user_id == currentUserId) {
      statusBadge = '<span class="status-badge rented-by-you">Rented by You</span>';
      statusClass = "rented-by-you";
      buttonText = 'Currently Rented by You';
      buttonDisabled = 'disabled';
    } else {
      statusBadge = '<span class="status-badge unavailable">Unavailable</span>';
      statusClass = "unavailable";
      buttonText = 'Not Available';
      buttonDisabled = 'disabled';
    }
  } else {
    // Bike is available
    statusBadge = '<span class="status-badge available">Available</span>';
    statusClass = "available";
    buttonText = 'Choose This Bike';
    buttonDisabled = '';
  }

  // Create the bike card element
  const card = document.createElement("div");
  card.className = `bike-card ${statusClass}`;
  card.style.animationDelay = `${index * 0.1}s`;

  // Bike photo path
  const photoPath = `../assets/images/${bike.photo}`;
  
  // Bike description fallback
  const description = bike.description || 'Rugged and reliable for off-road adventures and challenging terrains.';
  
  // Price formatting
  const price = parseFloat(bike.price_per_hour).toFixed(2);

  card.innerHTML = `
    <div class="bike-image-wrapper">
      <img src="${photoPath}" alt="${bike.bike_type}" loading="lazy">
      ${statusBadge}
    </div>
    <div class="bike-content">
      <div>
        <h3 class="bike-title">${bike.bike_type}</h3>
        <div class="bike-price-wrapper">
          <span class="bike-price">$${price}</span>
          <span class="price-label">/ hour</span>
        </div>
        <span class="bike-type-badge">Premium Rental</span>
        <p class="bike-description">${description}</p>
        <div class="bike-features">
          <span class="feature-tag">🚴 Comfortable</span>
          <span class="feature-tag">⚡ Fast</span>
          <span class="feature-tag">🔒 Secure</span>
        </div>
      </div>
      <div class="bike-action">
        <button 
          class="btn-rent" 
          ${buttonDisabled} 
          onclick="handleBikeSelection(${bike.bike_id}, '${bike.photo}', ${isLoggedIn})"
          aria-label="${buttonText}"
        >
          ${buttonText}
        </button>
      </div>
    </div>
  `;

  return card;
}

/**
 * Handle bike selection with authentication check
 */
function handleBikeSelection(bikeId, photo, isLoggedIn) {
  if (!isLoggedIn) {
    // Show message and redirect to login
    const shouldLogin = confirm(
      "You need to log in first to rent a bike.\n\nWould you like to go to the login page?"
    );
    
    if (shouldLogin) {
      // Store the intended bike in sessionStorage
      sessionStorage.setItem('intended_bike_id', bikeId);
      sessionStorage.setItem('intended_bike_photo', photo);
      window.location.href = "./NewestLogIn.html";
    }
  } else {
    // User is logged in, proceed to rent page
    window.location.href = `./rent.html?bike_id=${bikeId}&photo=${encodeURIComponent(photo)}`;
  }
}

/**
 * Show success message (can be called from other pages)
 */
function showRentSuccess(message, type = 'success') {
  const successDiv = document.getElementById('rentSuccess');
  if (successDiv) {
    successDiv.textContent = message;
    successDiv.style.display = 'block';
    successDiv.style.backgroundColor = type === 'success' ? '#d4edda' : '#f8d7da';
    successDiv.style.color = type === 'success' ? '#155724' : '#721c24';
    successDiv.style.border = `1px solid ${type === 'success' ? '#c3e6cb' : '#f5c6cb'}`;
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
      successDiv.style.display = 'none';
    }, 5000);
    
    // Scroll to top to show message
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}