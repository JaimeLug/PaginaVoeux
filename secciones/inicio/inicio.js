(function () {
    // Las marcas/videos del hero de inicio viven en data/home_hero.json
    // (editable desde admin/hero.php) en vez de un arreglo fijo aquí, para que
    // se puedan cambiar de proyecto/marca sin tocar código.
    let projects = [];

    let activeIndex = 0;
    let bgVideoIndex = 0;
    let currentVideoToken = 0;
    let sequenceTimeoutId = null;
    let initToken = 0;

    // Use a listener to initialize when section is loaded dynamically
    async function init() {
        const myInitToken = ++initToken;

        try {
            projects = await fetch('data/home_hero.json', { cache: 'no-store' }).then(r => r.json());
        } catch (err) {
            console.error('[inicio.js] No se pudo cargar data/home_hero.json:', err);
            return;
        }

        // Si el usuario navegó fuera de "inicio" mientras se cargaba el JSON, abortar.
        if (myInitToken !== initToken || !projects || projects.length === 0) return;

        activeIndex = 0;
        bgVideoIndex = 0;

        const navContainer = document.getElementById("project-nav");
        const containerElements = [
            document.getElementById("vimeo-container-1"),
            document.getElementById("vimeo-container-2")
        ];
        const iframeElements = [
            document.getElementById("bg-video-1"),
            document.getElementById("bg-video-2")
        ];
        const posterElements = [
            document.getElementById("vimeo-poster-1"),
            document.getElementById("vimeo-poster-2")
        ];

        if (!navContainer || !iframeElements[0] || !iframeElements[1]) return;

        let vimeoPlayers = [];
        let playerCurrentIds = [];

        function updateDynamicBrand(index, token) {
            const proj = projects[index];
            const container = document.getElementById("hero-dynamic");
            const brandLogoEl = document.getElementById("dynamic-brand-logo");
            const ctaLinkEl = document.getElementById("dynamic-cta-link");

            if (!container || !brandLogoEl) return;

            container.style.opacity = '0';

            setTimeout(() => {
                if (token !== undefined && token !== currentVideoToken) return;

                if (ctaLinkEl) {
                    ctaLinkEl.href = proj.link || "#";
                    ctaLinkEl.textContent = proj.ctaText || "VER PROYECTO";
                }

                if (proj.brandLogo && proj.brandLogo !== "") {
                    brandLogoEl.style.display = "block";
                    brandLogoEl.onload = () => {
                        if (token !== undefined && token !== currentVideoToken) return;
                        container.style.opacity = '1';
                        brandLogoEl.onload = null;
                    };
                    brandLogoEl.src = proj.brandLogo;
                } else {
                    brandLogoEl.style.display = "none";
                    container.style.opacity = '1';
                }
            }, 400);
        }

        function attachPlayerHandlers(player, idx) {
            player.on('ended', () => {
                if (containerElements[idx].classList.contains('active')) {
                    // En el código original iteraba hacia atrás, mantenemos la lógica:
                    const nextIdx = (activeIndex - 1 + projects.length) % projects.length;
                    selectProject(nextIdx);
                }
            });
        }

        function initNav() {
            navContainer.innerHTML = '';
            projects.forEach((proj, index) => {
                const navItem = document.createElement("div");
                navItem.className = `nav-item ${index === activeIndex ? "active" : ""}`;
                navItem.onclick = () => selectProject(index);

                const line = document.createElement("div");
                line.className = "nav-item-line";

                const brand = document.createElement("div");
                brand.className = "nav-item-brand";
                brand.textContent = proj.brand;

                const campaign = document.createElement("div");
                campaign.className = "nav-item-campaign";
                campaign.textContent = proj.campaign;

                navItem.appendChild(line);
                navItem.appendChild(brand);
                navItem.appendChild(campaign);

                navContainer.appendChild(navItem);
            });

            // Load initial poster and video
            // Nota: iframeElements[0] ya trae su src con autoplay en el HTML (es la
            // marca visible al cargar). iframeElements[1] llega vacío a propósito:
            // Vimeo fuerza autoplay siempre que background:true esté presente, así
            // que la única forma real de no gastar ancho de banda en el segundo
            // video es no crear su reproductor hasta que el usuario lo seleccione
            // (ver attachPlayerHandlers/selectProject).
            const initialProj = projects[activeIndex];
            posterElements[0].src = initialProj.heroPoster;
            containerElements[0].classList.add('active');

            if (typeof Vimeo !== 'undefined') {
                vimeoPlayers = [new Vimeo.Player(iframeElements[0])];
                playerCurrentIds = [projects[0].vimeoId];

                attachPlayerHandlers(vimeoPlayers[0], 0);

                vimeoPlayers[0].on('play', () => {
                    posterElements[0].style.opacity = '0';
                    posterElements[0].style.pointerEvents = 'none';
                });

                // El iframe 1 trae un video fijo en el HTML (para que arranque sin
                // esperar a este fetch). Si desde el panel admin se cambió el ID de
                // Vimeo de la primera marca del hero, ese HTML quedó desactualizado
                // — lo corregimos aquí comparando contra lo que ya viene cargado.
                vimeoPlayers[0].getVideoId().then((loadedId) => {
                    if (String(loadedId) !== String(projects[0].vimeoId)) {
                        vimeoPlayers[0].loadVideo(projects[0].vimeoId).catch(() => {});
                    }
                }).catch(() => {});
            }

            // Set initial content for dynamic brand
            const brandLogoEl = document.getElementById("dynamic-brand-logo");
            const ctaLinkEl = document.getElementById("dynamic-cta-link");

            if (brandLogoEl) {
                if (initialProj.brandLogo && initialProj.brandLogo !== "") {
                    brandLogoEl.src = initialProj.brandLogo;
                    brandLogoEl.style.display = "block";
                } else {
                    brandLogoEl.style.display = "none";
                }
            }

            if (ctaLinkEl) {
                ctaLinkEl.href = initialProj.link || "#";
                ctaLinkEl.textContent = initialProj.ctaText || "VER PROYECTO";
            }
        }

        function selectProject(index) {
            if (sequenceTimeoutId) {
                clearTimeout(sequenceTimeoutId);
                sequenceTimeoutId = null;
                const heroIntro = document.getElementById("hero-intro");
                const heroDynamic = document.getElementById("hero-dynamic");
                if (heroIntro) heroIntro.classList.add("hidden");
                if (heroDynamic) heroDynamic.classList.add("active");
            }

            if (index === activeIndex) return;

            activeIndex = index;
            const nextProject = projects[activeIndex];

            currentVideoToken++;
            const myToken = currentVideoToken;

            updateDynamicBrand(activeIndex, myToken);
            updateNavUI();

            // Lógica Sincronización Poster-First (Vimeo API)
            const currentContainer = containerElements[bgVideoIndex];
            const nextIndex = (bgVideoIndex + 1) % 2;
            const nextContainer = containerElements[nextIndex];
            const nextIframe = iframeElements[nextIndex];
            const nextPoster = posterElements[nextIndex];

            // Fade out current container
            currentContainer.style.opacity = '0';
            currentContainer.classList.remove("active");

            // Setup new poster
            nextPoster.src = nextProject.heroPoster;
            nextPoster.style.opacity = '1';
            nextPoster.style.pointerEvents = 'auto';
            nextContainer.style.opacity = '1'; // Show container to let poster be visible
            nextContainer.classList.add("active");
            nextIframe.className = nextProject.isVertical ? 'video-vertical' : 'video-horizontal';

            // Escuchar el inicio de reproducción y cargar el vídeo
            if (!vimeoPlayers[nextIndex]) {
                // Primera vez que se usa este slot: asignamos el src directo al
                // iframe (igual que el slot inicial, que ya viene así desde el
                // HTML) en vez de crear el reproductor solo con opciones del SDK
                // (`new Vimeo.Player(iframe, {id, background...})`). Esa forma
                // "dinámica" puede ser bloqueada por extensiones de privacidad
                // (ej. los Shields de Brave) que son más permisivas con un iframe
                // que ya trae su src real desde el principio.
                nextIframe.src = `https://player.vimeo.com/video/${nextProject.vimeoId}?background=1&autoplay=1&muted=1`;
                playerCurrentIds[nextIndex] = nextProject.vimeoId;

                // Fallback de seguridad: si por lo que sea el SDK no llega a
                // confirmar el 'play' (bloqueado, lento, etc.), de todos modos
                // quitamos el poster para no dejar la marca congelada en la miniatura.
                let playFallbackTimeout = setTimeout(() => {
                    if (myToken === currentVideoToken) {
                        nextPoster.style.opacity = '0';
                        nextPoster.style.pointerEvents = 'none';
                        bgVideoIndex = nextIndex;
                    }
                }, 4000);

                if (typeof Vimeo !== 'undefined') {
                    vimeoPlayers[nextIndex] = new Vimeo.Player(nextIframe);
                    attachPlayerHandlers(vimeoPlayers[nextIndex], nextIndex);
                    vimeoPlayers[nextIndex].on('play', () => {
                        clearTimeout(playFallbackTimeout);
                        if (myToken !== currentVideoToken) return;
                        nextPoster.style.opacity = '0';
                        nextPoster.style.pointerEvents = 'none';
                        bgVideoIndex = nextIndex;
                    });
                }
            } else {
                const nextPlayer = vimeoPlayers[nextIndex];

                let playFallbackTimeout = setTimeout(() => {
                    if (myToken === currentVideoToken) {
                        nextPoster.style.opacity = '0';
                        nextPoster.style.pointerEvents = 'none';
                        bgVideoIndex = nextIndex;
                    }
                }, 4000);

                nextPlayer.off('play'); // Remove old listener
                nextPlayer.on('play', () => {
                    clearTimeout(playFallbackTimeout);
                    if (myToken !== currentVideoToken) return;
                    // Lower poster opacity only when play is confirmed
                    nextPoster.style.opacity = '0';
                    nextPoster.style.pointerEvents = 'none';
                    bgVideoIndex = nextIndex;
                });

                if (playerCurrentIds[nextIndex] === nextProject.vimeoId) {
                    // Video ya cargado en este reproductor, solo darle play
                    nextIframe.className = nextProject.isVertical ? 'video-vertical' : 'video-horizontal';
                    nextPlayer.play().catch((error) => {
                        console.warn("Vimeo play cancelado:", error);
                    });
                } else {
                    // Cargar nuevo video y actualizar track ID
                    nextPlayer.loadVideo(nextProject.vimeoId).then(() => {
                        // Re-apply class after SDK finishes loading the video,
                        // as loadVideo() can reset iframe attributes internally.
                        nextIframe.className = nextProject.isVertical ? 'video-vertical' : 'video-horizontal';
                    }).catch((error) => {
                        console.warn("Vimeo loadVideo cancelado:", error);
                    });
                    playerCurrentIds[nextIndex] = nextProject.vimeoId;
                }
            }
        }

        function updateNavUI() {
            const navItems = navContainer.querySelectorAll(".nav-item");
            navItems.forEach((item, idx) => {
                if (idx === activeIndex) {
                    item.classList.add("active");
                } else {
                    item.classList.remove("active");
                }
            });
        }

        initNav();

        // Intro sequence
        if (sequenceTimeoutId) clearTimeout(sequenceTimeoutId);

        sequenceTimeoutId = setTimeout(() => {
            const heroIntro = document.getElementById("hero-intro");
            const heroDynamic = document.getElementById("hero-dynamic");
            if (heroIntro) heroIntro.classList.add("hidden");
            if (heroDynamic) heroDynamic.classList.add("active");
            sequenceTimeoutId = null;
        }, 4000);
    }

    // Since it's a SPA, we might load this script right after injecting HTML
    // We listen to the custom event we dispatch in app.js
    window.addEventListener('section-loaded', function onSectionLoad(e) {
        if (e.detail.section === 'inicio') {
            init();
        }
    });

    // Also run init just in case it loads fast enough on first load
    if (document.getElementById("project-nav")) {
        init();
    }
})();
