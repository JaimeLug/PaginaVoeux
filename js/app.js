// =========================================
// LENIS JS - GLOBAL SMOOTH SCROLLING
// =========================================
const lenis = new Lenis({
    lerp: 0.15,             // Mayor valor = respuesta más inmediata y menos "pesada" (0.1 o 0.15 es ideal para evitar esa sensación de lentitud)
    wheelMultiplier: 1.2,   // La rueda avanza un poquito más por cada giro, quitando sensación de pesadez
    smoothWheel: true,      // Activa el scroll suave con rueda del ratón
    normalizeWheel: true,   // Normaliza los "saltitos" de la rueda en PC/Windows
    syncTouch: true,        // Sincroniza gestos táctiles (trackpad/móvil)
});

function rafLenis(time) {
    lenis.raf(time);
    requestAnimationFrame(rafLenis);
}
requestAnimationFrame(rafLenis);

// =========================================
// CACHE-BUSTING DE ASSETS DINÁMICOS
// =========================================
// Sube este valor cada vez que subas cambios a secciones/*, js/widgets/* o
// componentes/* al servidor — si no, los visitantes pueden quedarse viendo una
// copia vieja cacheada por el navegador/hosting hasta que expire su caché.
const ASSET_VERSION = '20260621d';

function withVersion(path) {
    if (!path || path.includes('?')) return path;
    return `${path}?v=${ASSET_VERSION}`;
}

// =========================================
// INICIALIZACIÓN DE LA APLICACIÓN (SPA)
// =========================================
document.addEventListener("DOMContentLoaded", async () => {
    // 1. Initial Load of Components (Header, Menu, Footer)
    await loadComponent('header-container', 'componentes/header/header.html', 'componentes/header/header.css');
    await loadComponent('footer-container', 'componentes/footer/footer.html', 'componentes/footer/footer.css');
    await loadComponent('menu-container', 'componentes/menu/menu.html', 'componentes/menu/menu.css', 'componentes/menu/menu.js');

    // Load global project data (JSON, editable from the admin panel — see admin/)
    window.PROJECTS_DATA = await fetch('data/projects.json', { cache: 'no-store' }).then(r => r.json());

    // Remove preload class to enable transitions after initial DOM and components load
    // The preload class will be removed when the preloader hides

    // 2. Setup simple router based on hash
    window.addEventListener('hashchange', router);

    // Initial route check
    router();

    // 3. Cookie Banner Logic
    const cookieBanner = document.getElementById('cookie-banner');
    const acceptBtn = document.getElementById('btn-accept-cookies');
    const configBtn = document.getElementById('btn-config-cookies');

    if (cookieBanner) {
        if (!localStorage.getItem('cookiesAccepted')) {
            cookieBanner.style.display = 'flex'; // Show banner if no cookies accepted
        }

        if (acceptBtn) {
            acceptBtn.addEventListener('click', () => {
                localStorage.setItem('cookiesAccepted', 'true');
                cookieBanner.classList.add('hide'); // Apply fade-out translation
                setTimeout(() => {
                    cookieBanner.style.display = 'none'; // Fully hide after transition
                }, 500);
            });
        }

        if (configBtn) {
            configBtn.addEventListener('click', () => {
                // El sitio solo usa cookies técnicas/funcionales (sin categorías que
                // activar o desactivar por separado), así que "configurar" lleva a la
                // explicación de qué cookies se usan en vez de abrir un modal vacío.
                window.location.hash = '#/privacidad';
            });
        }
    }
});

// Cache for loaded scripts/styles to prevent duplicating them
const loadedAssets = {
    css: new Set(),
    js: new Set()
};

async function loadComponent(containerId, htmlPath, cssPath, jsPath) {
    const container = document.getElementById(containerId);
    if (!container) return;

    try {
        // Fetch and inject HTML
        const response = await fetch(withVersion(htmlPath));
        if (response.ok) {
            const html = await response.text();
            container.innerHTML = html;
        } else {
            console.error(`Error loading HTML from ${htmlPath}:`, response.statusText);
        }

        // Load CSS if provided
        if (cssPath) {
            loadCSS(cssPath);
        }

        // Load JS if provided
        if (jsPath) {
            await loadJS(jsPath);
        }
    } catch (error) {
        console.error(`Error loading component from ${htmlPath}:`, error);
    }
}

function loadCSS(href) {
    if (loadedAssets.css.has(href)) return;

    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = withVersion(href);
    document.head.appendChild(link);

    loadedAssets.css.add(href);
}

function loadJS(src) {
    return new Promise((resolve, reject) => {
        if (loadedAssets.js.has(src)) {
            // Already loaded, just resolve
            resolve();
            return;
        }

        const script = document.createElement('script');
        script.src = withVersion(src);
        script.onload = () => {
            loadedAssets.js.add(src);
            resolve();
        };
        script.onerror = reject;
        document.body.appendChild(script);
    });
}

// Títulos de pestaña por sección — el SPA no recarga la página, así que sin
// esto el <title> se queda fijo en "Voeux Media" sin importar a dónde navegues.
const SECTION_TITLES = {
    inicio: 'Voeux Media — Fotografía y Video',
    proyectos: 'Portafolio — Voeux Media',
    filosofia: 'Filosofía — Voeux Media',
    contacto: 'Contacto — Voeux Media',
    privacidad: 'Aviso de Privacidad — Voeux Media',
    terminos: 'Términos y Condiciones — Voeux Media'
};

function updatePageTitle(sectionName, projectId) {
    if (sectionName === 'proyecto' && projectId && window.PROJECTS_DATA && window.PROJECTS_DATA[projectId]) {
        document.title = `${window.PROJECTS_DATA[projectId].title} — Voeux Media`;
    } else {
        document.title = SECTION_TITLES[sectionName] || 'Voeux Media';
    }
}

// Router map
const routes = {
    '': 'inicio', // default route
    '#inicio': 'inicio',
    '#proyectos': 'proyectos',
    '#filosofia': 'filosofia',
    '#contacto': 'contacto',
    '#proyecto': 'proyecto',
    '#/privacidad': 'privacidad',
    '#/terminos': 'terminos'
};

async function router() {
    let hash = window.location.hash;
    let basePath = hash.split('?')[0]; // Simple query string handling
    let sectionName = routes[basePath] || 'inicio';

    // Close menu if open when navigating
    const sideMenu = document.getElementById('side-menu');
    if (sideMenu && sideMenu.classList.contains('open')) {
        sideMenu.classList.remove('open');
    }

    const appContent = document.getElementById('app-content');
    const dynamicHeader = document.getElementById('dynamic-header-center');
    if (dynamicHeader) {
        dynamicHeader.innerHTML = '';
    }

    // Fade out current content
    appContent.classList.add('fade-out');

    // Wait for fade out transition (0.5s as requested)
    await new Promise(resolve => setTimeout(resolve, 500));

    appContent.innerHTML = ''; // Clear current content
    window.scrollTo(0, 0); // Make sure we scroll to top on new section

    // We dispatch a custom event to allow previous section's JS to cleanup if needed (like timers)
    window.dispatchEvent(new Event('section-unload'));

    // Path structure for sections
    let htmlPath, cssPath, jsPath;

    if (sectionName === 'privacidad' || sectionName === 'terminos') {
        htmlPath = `secciones/legales/${sectionName}.html`;
        cssPath = `secciones/legales/legales.css`;
        jsPath = null;
    } else {
        htmlPath = `secciones/${sectionName}/${sectionName}.html`;
        cssPath = `secciones/${sectionName}/${sectionName}.css`;
        jsPath = `secciones/${sectionName}/${sectionName}.js`;
    }

    await loadComponent('app-content', htmlPath, cssPath, jsPath);

    // Fade in new content
    appContent.classList.remove('fade-out');

    // Provide a small delay and fire an event to let the loaded section's JS initialize itself
    setTimeout(() => {
        // Parse query string for project slug: #proyecto?id=byd-club -> 'byd-club'
        const queryString = hash.includes('?') ? hash.split('?')[1] : '';
        const params = new URLSearchParams(queryString);
        const projectId = params.get('id') || null;

        updatePageTitle(sectionName, projectId);

        window.dispatchEvent(new CustomEvent('section-loaded', {
            detail: { section: sectionName, projectId }
        }));
    }, 50);
}

// Global helper for extracting Vimeo IDs
function extractVimeoId(input) {
    if (!input || input === 'PENDIENTE') return null;
    // Regex para encontrar secuencias de dígitos después de vimeo.com/ o video/
    const regex = /(?:vimeo\.com\/(?:video\/)?|vimeo\.com\/[a-zA-Z0-9_-]+\/|player\.vimeo\.com\/video\/)(\d+)/;
    const match = input.match(regex);
    return match ? match[1] : null;
}

// --- Global Security Module ---
// Campos de formulario quedan exentos de los bloqueos de abajo (clic derecho
// para pegar, Ctrl+S como atajo de edición, etc.) — el bloqueo es para
// dificultar la descarga de fotos/videos, no para estorbar a quien llena el
// formulario de contacto.
function isFormField(target) {
    return target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable);
}

// 1. Bloquear el menú contextual (Clic derecho), salvo en campos de formulario
document.addEventListener('contextmenu', function (e) {
    if (isFormField(e.target)) return;
    e.preventDefault();
});

// 2. Bloquear atajos de teclado comunes para guardar o inspeccionar
document.addEventListener('keydown', function (e) {
    // Bloquear Ctrl+S (Guardar página) o Cmd+S en Mac, salvo en campos de formulario
    if ((e.ctrlKey || e.metaKey) && e.key === 's' && !isFormField(e.target)) {
        e.preventDefault();
    }
    // Bloquear Ctrl+P (Imprimir página) o Cmd+P
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
    }
});

// 3. Prevenir arrastre nativo por si el CSS falla en navegadores antiguos
document.addEventListener('dragstart', function (e) {
    if (e.target.nodeName.toUpperCase() === "IMG" || e.target.nodeName.toUpperCase() === "A") {
        e.preventDefault();
    }
});

// =========================================
// PRELOADER LOGIC (FOUC MITIGATION - 1 SECOND MINIMUM)
// =========================================
window.addEventListener('load', () => {
    // Forzar pantalla de carga por lo menos 1 segundo
    setTimeout(() => {
        // Desaparecer preloader y remover clase preload si aún existe
        const preloader = document.getElementById('preloader');
        if (preloader) {
            preloader.classList.add('preloader-hidden');
        }

        document.body.classList.remove('preload');
    }, 1000); // 1000 milisegundos = 1 segundo
});
