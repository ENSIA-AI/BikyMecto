const LOADING_TEMPLATE = `
    <div class="loading-container">
        <div class="loading-bike" aria-label="Loading">
            <svg viewBox="0 0 120 80" xmlns="http://www.w3.org/2000/svg">
                <g class="bike-frame" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <circle class="bike-wheel" cx="30" cy="55" r="18" />
                    <circle class="bike-wheel" cx="90" cy="55" r="18" />
                    <path d="M30 55 L52 35 L70 55 L90 55" />
                    <path d="M52 35 L60 20" />
                    <path d="M70 55 L80 32" />
                    <path d="M60 20 L73 20" />
                    <path d="M72 23 L80 23" />
                </g>
                <circle cx="60" cy="55" r="3" fill="currentColor" />
            </svg>
        </div>
        <div class="loading-text">Loading your ride...</div>
    </div>
`;

function ensureOverlay() {
    let overlay = document.getElementById('loading-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'loading-overlay';
        overlay.className = 'loading-overlay';
        document.body.prepend(overlay);
    }
    overlay.innerHTML = LOADING_TEMPLATE;
    return overlay;
}

function showLoading() {
    const overlay = ensureOverlay();
    overlay.classList.remove('hidden');
}

function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.classList.add('hidden');
        setTimeout(() => {
            if (overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        }, 400);
    }
}

if (document.readyState === 'loading') {
    showLoading();
} else {
    hideLoading();
}

window.addEventListener('load', function() {
    setTimeout(hideLoading, 250);
});

document.addEventListener('DOMContentLoaded', function() {
    setTimeout(hideLoading, 400);
});

