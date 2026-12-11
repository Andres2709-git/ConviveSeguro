// Animaciones e interacciones visuales ligeras para ConviveSeguro
(function () {
    const progressBar = document.getElementById('scrollProgressBar');
    const backToTop = document.getElementById('backToTopBtn');
    const navbar = document.querySelector('.site-navbar');

    // Barra de lectura, sombra en navbar y boton volver arriba
    function handleScroll() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;

        if (progressBar && docHeight > 0) {
            const pct = Math.min(100, Math.max(0, (scrollTop / docHeight) * 100));
            progressBar.style.width = pct + '%';
        }
        if (navbar) {
            navbar.classList.toggle('is-scrolled', scrollTop > 20);
        }
        if (backToTop) {
            backToTop.classList.toggle('is-visible', scrollTop > 360);
        }
    }

    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Contadores animados en metricas del inicio y estadisticas
    const counters = document.querySelectorAll('.metric-box .m-val, .stat-card .num');
    if (!reduceMotion && counters.length && 'IntersectionObserver' in window) {
        const counterObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const raw = el.textContent.trim();
                const match = raw.match(/^([\d,]+)(%?)$/);
                if (!match) {
                    obs.unobserve(el);
                    return;
                }

                const target = parseInt(match[1].replace(/,/g, ''), 10);
                const suffix = match[2] || '';
                const useCommas = match[1].includes(',');
                const duration = 850;
                const startTime = performance.now();

                function tick(now) {
                    const progress = Math.min(1, (now - startTime) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const val = Math.round(target * eased);
                    el.textContent = (useCommas ? val.toLocaleString('es-MX') : String(val)) + suffix;
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        el.textContent = raw;
                    }
                }

                requestAnimationFrame(tick);
                obs.unobserve(el);
            });
        }, { threshold: 0.3 });

        counters.forEach(c => counterObserver.observe(c));
    }

    // Aparicion escalonada para tarjetas que tengan .reveal-on-scroll
    const revealEls = document.querySelectorAll('.reveal-on-scroll:not(.revealed)');
    if (revealEls.length && 'IntersectionObserver' in window) {
        const revObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry, idx) => {
                if (!entry.isIntersecting) return;
                entry.target.style.transitionDelay = Math.min(idx * 65, 220) + 'ms';
                entry.target.classList.add('revealed');
                obs.unobserve(entry.target);
            });
        }, { threshold: 0.08 });

        revealEls.forEach(el => revObserver.observe(el));
    }

    // Efecto de brillo sutil siguiendo el cursor en tarjetas (solo escritorio)
    if (!reduceMotion && window.matchMedia('(pointer: fine)').matches) {
        const glowCards = document.querySelectorAll('.pillar-card, .stat-card, .action-item, .visual-feature-card');
        glowCards.forEach(card => {
            card.addEventListener('pointermove', (e) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
            });
        });
    }
})();
