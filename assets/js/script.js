document.addEventListener('DOMContentLoaded', () => {
    // Shared validation utility
    const createErrorElement = (inputElement, message) => {
        const error = document.createElement('span');
        error.className = 'validation-error';
        error.style.color = '#a33';
        error.style.fontSize = '0.8rem';
        error.style.display = 'block';
        error.style.marginTop = '0.35rem';
        error.textContent = message;
        inputElement.parentNode.insertBefore(error, inputElement.nextSibling);
        return error;
    };

    const clearErrors = (form) => {
        form.querySelectorAll('.validation-error').forEach(el => el.remove());
    };

    // --- Form Validators ---

    // Registration Form
    const regForm = document.querySelector('form[action="/charity_portal/register.php"]');
    if (regForm) {
        regForm.addEventListener('submit', (e) => {
            clearErrors(regForm);
            let firstInvalid = null;
            const name = document.getElementById('name');
            const email = document.getElementById('email');
            const pass = document.getElementById('password');
            const conf = document.getElementById('confirm_password');

            if (name.value.trim().length < 2) {
                createErrorElement(name, 'Full name must be at least 2 characters.');
                firstInvalid = name;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
                createErrorElement(email, 'Please enter a valid email address.');
                if (!firstInvalid) firstInvalid = email;
            }
            if (pass.value.length < 8 || pass.value.length > 72 || !/[A-Z]/.test(pass.value) || !/[a-z]/.test(pass.value) || !/[0-9]/.test(pass.value)) {
                createErrorElement(pass, 'Password must be at least 8 characters with uppercase, lowercase, and a number (max 72 characters).');
                if (!firstInvalid) firstInvalid = pass;
            }
            if (conf.value !== pass.value) {
                createErrorElement(conf, 'Passwords do not match.');
                if (!firstInvalid) firstInvalid = conf;
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    }

    // Login Form
    const loginForm = document.querySelector('form[action="/charity_portal/login.php"]');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            clearErrors(loginForm);
            let firstInvalid = null;
            const email = document.getElementById('email');
            const pass = document.getElementById('password');

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
                createErrorElement(email, 'Please enter a valid email address.');
                firstInvalid = email;
            }
            if (pass.value.length === 0) {
                createErrorElement(pass, 'Password is required.');
                if (!firstInvalid) firstInvalid = pass;
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    }

    // Donation Form
    const donateForm = document.getElementById('donation-form');
    if (donateForm) {
        donateForm.addEventListener('submit', (e) => {
            clearErrors(donateForm);
            const amount = document.getElementById('amount');
            const val = parseFloat(amount.value);
            if (isNaN(val) || val <= 0) {
                e.preventDefault();
                createErrorElement(amount, 'Please enter a valid donation amount greater than zero.');
                amount.focus();
            }
        });
    }

    // Volunteer Form
    const volForm = document.querySelector('form[action="/charity_portal/volunteer_apply.php"]');
    if (volForm) {
        volForm.addEventListener('submit', (e) => {
            clearErrors(volForm);
            let firstInvalid = null;
            const phone = document.getElementById('phone');
            const skills = document.getElementById('skills');
            const avail = document.getElementById('availability');
            const motiv = document.getElementById('motivation');

            if (!/^[\+]?[0-9\s\-\(\)]{7,20}$/.test(phone.value)) {
                createErrorElement(phone, 'Invalid phone number format.');
                firstInvalid = phone;
            }
            if (skills.value.trim().length === 0) {
                createErrorElement(skills, 'Skills / Interests is required.');
                if (!firstInvalid) firstInvalid = skills;
            }
            if (avail.value.trim().length === 0) {
                createErrorElement(avail, 'Availability is required.');
                if (!firstInvalid) firstInvalid = avail;
            }
            if (motiv.value.trim().length === 0) {
                createErrorElement(motiv, 'Motivation is required.');
                if (!firstInvalid) firstInvalid = motiv;
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    }

    // Contact Form
    const contactForm = document.querySelector('form[action="/charity_portal/contact.php"]');
    if (contactForm) {
        contactForm.addEventListener('submit', (e) => {
            clearErrors(contactForm);
            let firstInvalid = null;
            const name = document.getElementById('name');
            const email = document.getElementById('email');
            const subject = document.getElementById('subject');
            const message = document.getElementById('message');

            if (name.value.trim().length === 0) {
                createErrorElement(name, 'Name is required.');
                firstInvalid = name;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
                createErrorElement(email, 'Please enter a valid email address.');
                if (!firstInvalid) firstInvalid = email;
            }
            if (subject.value.trim().length === 0) {
                createErrorElement(subject, 'Subject is required.');
                if (!firstInvalid) firstInvalid = subject;
            }
            if (message.value.trim().length === 0) {
                createErrorElement(message, 'Message is required.');
                if (!firstInvalid) firstInvalid = message;
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    }

    // Existing nav toggle code...
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', !isExpanded);
            navLinks.classList.toggle('active');
        });
    }

    // Cookie Consent Logic
    const consentBanner = document.getElementById('cookie-consent');
    const acceptBtn = document.getElementById('cookie-accept');
    const declineBtn = document.getElementById('cookie-decline');

    function getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
        return null;
    }

    function setCookie(name, value, days) {
        const expires = new Date(Date.now() + days * 864e5).toUTCString();
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${name}=${value}; expires=${expires}; path=/; SameSite=Lax${secure}`;
    }

    if (consentBanner && acceptBtn && declineBtn) {
        if (!getCookie('cookie_consent_accepted')) {
            // Small delay to ensure page is settled, then show
            setTimeout(() => {
                consentBanner.hidden = false;
            }, 500);
        }

        acceptBtn.addEventListener('click', () => {
            setCookie('cookie_consent_accepted', 'true', 365);
            consentBanner.hidden = true;
        });

        declineBtn.addEventListener('click', () => {
            setCookie('cookie_consent_accepted', 'false', 365);
            consentBanner.hidden = true;
        });
    }
});
