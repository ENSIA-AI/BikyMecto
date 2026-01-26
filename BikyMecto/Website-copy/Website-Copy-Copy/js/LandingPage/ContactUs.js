// Adds a lightweight client-side handler for the contact form.
document.addEventListener('DOMContentLoaded', () => {
    const contactForm = document.getElementById('contactForm');

    if (!contactForm) return;

    const statusMessage = document.createElement('p');
    statusMessage.className = 'contact__status';
    statusMessage.setAttribute('role', 'status');
    statusMessage.setAttribute('aria-live', 'polite');
    contactForm.appendChild(statusMessage);

    const API_URL = '../php/contact.php';

    contactForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const formData = new FormData(contactForm);
        const payload = {
            name: String(formData.get('name') || '').trim(),
            email: String(formData.get('email') || '').trim(),
            subject: String(formData.get('subject') || '').trim(),
            message: String(formData.get('message') || '').trim()
        };

        if (!payload.name || !payload.email || !payload.subject || !payload.message) {
            statusMessage.textContent = 'Please fill in all fields before sending your message.';
            statusMessage.classList.remove('contact__status--success');
            statusMessage.classList.add('contact__status--error');
            return;
        }

        statusMessage.textContent = 'Sending your message...';
        statusMessage.classList.remove('contact__status--error', 'contact__status--success');

        fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    statusMessage.textContent = data.message || 'Something went wrong. Please try again later.';
                    statusMessage.classList.remove('contact__status--success');
                    statusMessage.classList.add('contact__status--error');
                    return;
                }

                statusMessage.textContent = `Thanks, ${payload.name || 'rider'}! We received your message and will reply soon.`;
                statusMessage.classList.remove('contact__status--error');
                statusMessage.classList.add('contact__status--success');
                contactForm.reset();
            })
            .catch(() => {
                statusMessage.textContent = 'Network error. Please check your connection and try again.';
                statusMessage.classList.remove('contact__status--success');
                statusMessage.classList.add('contact__status--error');
            });
    });
});

