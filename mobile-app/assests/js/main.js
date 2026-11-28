// ---- Mobile menu toggle ----
const menuToggle = document.getElementById('menuToggle');
const navLinks   = document.getElementById('navLinks');
if (menuToggle) {
    menuToggle.addEventListener('click', () => {
        navLinks.classList.toggle('open');
    });
}

// ---- Sticky navbar shadow on scroll ----
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    if (window.scrollY > 40) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');

    // Back to top
    const btn = document.getElementById('backToTop');
    if (btn) btn.classList.toggle('show', window.scrollY > 300);
});

// ---- Back to top ----
const backBtn = document.getElementById('backToTop');
if (backBtn) {
    backBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ---- Password visibility toggle ----
document.querySelectorAll('.toggle-pass').forEach(button => {
    button.addEventListener('click', () => {
        const target = button.getAttribute('data-target');
        const input = document.getElementById(target);
        if (!input) return;

        const icon = button.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});

// ---- Prevent duplicate return requests ----
document.querySelectorAll('.return-book-link').forEach(link => {
    link.addEventListener('click', () => {
        if (link.dataset.submitting === 'true') return;

        link.dataset.submitting = 'true';
        link.setAttribute('aria-disabled', 'true');
        link.style.pointerEvents = 'none';
        link.classList.add('disabled');
    });
});

// ---- Password strength meter ----
const passwordInput = document.getElementById('password');
const strengthBar = document.getElementById('strengthBar');
function updatePasswordStrength() {
    if (!passwordInput || !strengthBar) return;

    const password = passwordInput.value;
    const segments = strengthBar.querySelectorAll('span');
    let score = 0;

    if (password.length >= 6) score++;
    if (password.length >= 10) score++;
    if (/[A-Za-z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;

    segments.forEach((s, i) => {
        s.className = '';
        if (i < score) {
            s.classList.add(score <= 2 ? 'weak' : 'strong');
        }
    });
}

if (passwordInput) {
    passwordInput.addEventListener('input', updatePasswordStrength);
}

// ---- Reveal on scroll ----
const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.classList.add('visible');
            observer.unobserve(e.target);
        }
    });
}, { threshold: 0.12 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));