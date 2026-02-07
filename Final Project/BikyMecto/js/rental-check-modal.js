// rental-check-modal.js
// This script checks if user has a bike rental before allowing trip requests

document.addEventListener('DOMContentLoaded', function() {
    // Check if user has rental status
    checkRentalStatus();
    
    // Intercept all "Request to Join" buttons
    const requestButtons = document.querySelectorAll('button[onclick*="sendRequest"], a[href*="send-request"]');
    requestButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!window.userHasRental) {
                e.preventDefault();
                e.stopPropagation();
                showRentalModal();
                return false;
            }
        });
    });
});

// Check rental status via AJAX
function checkRentalStatus() {
    fetch('../php/get_my_rental.php')
        .then(response => response.json())
        .then(data => {
            window.userHasRental = data.rental !== null;
            console.log('User has rental:', window.userHasRental);
        })
        .catch(error => {
            console.error('Error checking rental status:', error);
            window.userHasRental = false;
        });
}

// Show the rental required modal
function showRentalModal() {
    // Check if modal already exists
    let modal = document.getElementById('rentalRequiredModal');
    
    if (!modal) {
        // Create modal
        modal = document.createElement('div');
        modal.id = 'rentalRequiredModal';
        modal.className = 'rental-required-overlay';
        modal.innerHTML = `
            <div class="rental-required-card">
                <div class="bike-icon">
                    <i class="fa-solid fa-bicycle"></i>
                </div>
                
                <h2>🚫 Bike Rental Required</h2>
                
                <p class="message">
                    You must have an <strong>active bike rental</strong> to request to join a trip.
                </p>
                
                <div class="info-box">
                    <div class="info-item">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>No active bike rental found in your account</span>
                    </div>
                    <div class="info-item">
                        <i class="fa-solid fa-bicycle"></i>
                        <span>Rent a bike to start joining trips</span>
                    </div>
                    <div class="info-item">
                        <i class="fa-solid fa-clock"></i>
                        <span>Takes less than 2 minutes to rent a bike</span>
                    </div>
                </div>
                
                <div class="button-group">
                    <button class="btn-rent-now" onclick="window.location.href='rent.html'">
                        <i class="fa-solid fa-bicycle"></i> Rent a Bike Now
                    </button>
                    <button class="btn-close-modal" onclick="closeRentalModal()">
                        Close
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Prevent closing when clicking outside
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeRentalModal();
            }
        });
    }
    
    modal.style.display = 'flex';
}

// Close the modal
function closeRentalModal() {
    const modal = document.getElementById('rentalRequiredModal');
    if (modal) {
        modal.style.display = 'none';
    }
}