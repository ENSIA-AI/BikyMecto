// Populates the "How It Works" cards and wires up the CTA button.
document.addEventListener('DOMContentLoaded', () => {
    const steps = [
        {
            title: 'Sign Up',
            description: 'Create your account in minutes and join our community of eco-riders.'
        },
        {
            title: 'Choose Your Ride',
            description: 'Browse available bikes or find a co-op ride that matches your route.'
        },
        {
            title: 'Ride & Enjoy',
            description: 'Complete your payment and start your eco-friendly journey!'
        }
    ];

    const cardsContainer = document.getElementById('howItWorksCards');

    if (cardsContainer) {
        steps.forEach((step, index) => {
            const article = document.createElement('article');
            article.className = 'how-it-works__card';
            article.innerHTML = `
                <span class="how-it-works__step">${index + 1}</span>
                <h3>${step.title}</h3>
                <p>${step.description}</p>
            `;
            cardsContainer.appendChild(article);
        });
    }

    const detailsButton = document.querySelector('.how-it-works__btn');

    if (detailsButton) {
        detailsButton.addEventListener('click', () => {
            const contactSection = document.getElementById('Contact');
            contactSection?.scrollIntoView({ behavior: 'smooth' });
        });
    }
});

