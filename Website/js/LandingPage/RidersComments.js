// Handles testimonial rendering and basic comment submission for the riders section.
document.addEventListener('DOMContentLoaded', () => {
    const ridersList = document.getElementById('ridersList');
    const commentForm = document.getElementById('ridersCommentForm');

    const testimonials = [
        {
            name: 'Sarah Johnson',
            message: 'Amazing service! The bikes are well-maintained and the process is so easy.',
            timeLabel: '2 days ago'
        },
        {
            name: 'Mike Chen',
            message: 'Love the co-op feature. Met great people and saved money!',
            timeLabel: '1 week ago'
        },
        {
            name: 'Emma Davis',
            message: 'Eco-friendly and convenient. Highly recommend BikyMecto!',
            timeLabel: '2 weeks ago'
        }
    ];

    const renderTestimonials = () => {
        if (!ridersList) return;
        ridersList.innerHTML = '';
        testimonials.forEach((testimonial) => {
            const card = document.createElement('article');
            card.className = 'riders__card';
            card.innerHTML = `
                <div class="riders__card-header">
                    <span class="riders__name">${testimonial.name}</span>
                    <span class="riders__time">${testimonial.timeLabel}</span>
                </div>
                <p class="riders__message">${testimonial.message}</p>
            `;
            ridersList.appendChild(card);
        });
    };

    renderTestimonials();

    if (commentForm) {
        commentForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const formData = new FormData(commentForm);
            const name = String(formData.get('name') || '').trim();
            const message = String(formData.get('message') || '').trim();

            if (!name || !message) {
                return;
            }

            testimonials.unshift({
                name,
                message,
                timeLabel: 'Just now'
            });

            renderTestimonials();
            commentForm.reset();
        });
    }
});

