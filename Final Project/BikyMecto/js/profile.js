const statusOptions = document.querySelectorAll('.status-option');
const statusRecentlyInput = document.getElementById('status-recently');

statusOptions.forEach(option => {
  option.addEventListener('click', function() {
    statusOptions.forEach(opt => opt.classList.remove('active'));
    this.classList.add('active');
    statusRecentlyInput.value = this.textContent.trim();
  });
});

// Save button functionality
document.querySelector('.save-button-container .button-primary').addEventListener('click', function() {
  alert('Profile changes saved successfully! No more Stressia! 🚴');
});