document.addEventListener('DOMContentLoaded', () => {
    // Opens and closes a menu with its button; Escape, or leaving the menu, closes it
    function setUpMenu(button, box, className) {
        const setOpen = open => {
            box.classList.toggle(className, open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                button.focus();
            }
        });
        document.addEventListener('click', event => {
            if (!box.contains(event.target) && !button.contains(event.target)) setOpen(false);
        });
        document.addEventListener('focusin', event => {
            if (!box.contains(event.target) && !button.contains(event.target)) setOpen(false);
        });
    }

    const mobileBtn = document.getElementById('mobile-menu-btn');
    const navLinks = document.getElementById('main-menu');
    if (mobileBtn && navLinks) setUpMenu(mobileBtn, navLinks, 'open');

    const userMenu = document.querySelector('.dropdown');
    if (userMenu) setUpMenu(userMenu.querySelector('.dropbtn'), userMenu, 'open');

    // Move to the error box after a form was sent back
    const errors = document.querySelector('.error-summary');
    if (errors) errors.focus();

    // Home page slides
    const inner = document.getElementById('carouselInner');
    if (!inner) return;

    const slides = [...inner.querySelectorAll('.carousel-item')];
    const indicators = [...document.querySelectorAll('.indicator')];
    const pauseBtn = document.getElementById('pauseBtn');
    let current = 0;
    let timer = null;

    function show(index) {
        current = (index + slides.length) % slides.length;
        inner.style.transform = `translateX(-${current * 100}%)`;
        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === current);
            slide.inert = i !== current; // hidden slides can't be reached with the keyboard
        });
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === current);
            if (i === current) indicator.setAttribute('aria-current', 'true');
            else indicator.removeAttribute('aria-current');
        });
    }

    function setPlaying(play) {
        clearInterval(timer);
        timer = play ? setInterval(() => show(current + 1), 6000) : null;
        pauseBtn.setAttribute('aria-label', play ? 'Pause slides' : 'Play slides');
        pauseBtn.firstElementChild.className = play ? 'fas fa-pause' : 'fas fa-play';
    }

    // Choosing a slide yourself also stops the automatic change
    const choose = index => {
        setPlaying(false);
        show(index);
    };
    document.getElementById('prevBtn').addEventListener('click', () => choose(current - 1));
    document.getElementById('nextBtn').addEventListener('click', () => choose(current + 1));
    indicators.forEach((indicator, i) => indicator.addEventListener('click', () => choose(i)));
    pauseBtn.addEventListener('click', () => setPlaying(timer === null));

    show(0);
    setPlaying(!window.matchMedia('(prefers-reduced-motion: reduce)').matches);
});
