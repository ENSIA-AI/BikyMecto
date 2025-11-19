// Adds a lightweight client-side handler for the contact form.
document.addEventListener('DOMContentLoaded', () => {
    const contactForm = document.getElementById('contactForm');

    if (!contactForm) return;

    const statusMessage = document.createElement('p');
    statusMessage.className = 'contact__status';
    statusMessage.setAttribute('role', 'status');
    statusMessage.setAttribute('aria-live', 'polite');
    contactForm.appendChild(statusMessage);

    contactForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const formData = new FormData(contactForm);
        const name = formData.get('name');

        statusMessage.textContent = `Thanks, ${name || 'rider'}! We received your message and will reply soon.`;
        contactForm.reset();
    });
});

