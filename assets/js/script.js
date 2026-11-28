document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');

    // Safely check that required elements exist
    if (navToggle && navLinks) {
        // Toggle navigation on click
        navToggle.addEventListener('click', () => {
            const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', !isExpanded);
            navLinks.classList.toggle('active');
        });

        // Support keyboard Escape key to close menu
        navToggle.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
                if (isExpanded) {
                    navToggle.setAttribute('aria-expanded', 'false');
                    navLinks.classList.remove('active');
                }
            }
        });
    }
});