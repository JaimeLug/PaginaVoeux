// =========================================
// nosotros.js — Sección "Nosotros" (antes Filosofía)
// Carga el contenido editable desde data/nosotros.json y lo inyecta en la
// plantilla, luego aplica las animaciones de entrada y el marquee de aliados.
// =========================================

(function () {
    'use strict';

    async function init() {
        const container = document.querySelector('.philosophy-container');
        if (!container) return;

        let data;
        try {
            data = await fetch('data/nosotros.json', { cache: 'no-store' }).then(r => r.json());
        } catch (err) {
            console.error('[nosotros.js] No se pudo cargar data/nosotros.json:', err);
            return;
        }

        renderContent(data);
        runAnimations(container);
        setupMarquee(container);
    }

    function renderContent(data) {
        // Manifiesto
        setText('nosotros-headline', data.manifestoHeadline);
        renderParagraphs('nosotros-manifesto-body', data.manifestoParagraphs);

        // Qué es Voeux
        setText('nosotros-about-label', data.aboutLabel);
        renderParagraphs('nosotros-about-content', data.aboutParagraphs);

        // Aliados
        setText('nosotros-clients-title', data.clientsTitle);
        renderLogos('nosotros-marquee-track', data.clientLogos || []);
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value || '';
    }

    function renderParagraphs(id, paragraphs) {
        const el = document.getElementById(id);
        if (!el) return;
        el.innerHTML = '';
        (paragraphs || []).forEach(text => {
            const p = document.createElement('p');
            p.textContent = text;
            el.appendChild(p);
        });
    }

    function renderLogos(id, logos) {
        const track = document.getElementById(id);
        if (!track) return;
        track.innerHTML = '';
        if (logos.length === 0) return;

        // Se duplica el set de logos para lograr el bucle infinito sin cortes
        // (la animación mueve -50%, que equivale exactamente a un set completo).
        const twoSets = [...logos, ...logos];
        twoSets.forEach(src => {
            const item = document.createElement('div');
            item.className = 'logo-item';
            const img = document.createElement('img');
            img.className = 'client-logo';
            img.src = src;
            img.alt = 'Aliado';
            item.appendChild(img);
            track.appendChild(item);
        });
    }

    function runAnimations(container) {
        const animatables = container.querySelectorAll(
            '.manifesto-headline, .manifesto-body p, .section-label, .what-content p, .clients-title, .marquee-wrapper'
        );

        animatables.forEach((el, i) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(24px)';
            el.style.transition = 'opacity 0.7s ease, transform 0.7s ease';
            el.style.transitionDelay = `${i * 80}ms`;
        });

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        animatables.forEach(el => observer.observe(el));
    }

    function setupMarquee(container) {
        const track = container.querySelector('.marquee-track');

        function onVisibilityChange() {
            if (track) {
                track.style.animationPlayState = document.hidden ? 'paused' : 'running';
            }
        }

        document.addEventListener('visibilitychange', onVisibilityChange);

        // Limpieza cuando el router SPA descarga esta sección
        window.addEventListener('section-unload', function cleanup() {
            document.removeEventListener('visibilitychange', onVisibilityChange);
            window.removeEventListener('section-unload', cleanup);
        }, { once: true });
    }

    // Escuchar el evento del router (persistente, se re-ejecuta en cada visita)
    window.addEventListener('section-loaded', function (e) {
        if (e.detail && e.detail.section === 'nosotros') {
            init();
        }
    });

})();
