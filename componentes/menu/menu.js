// app.js espera a que menu.html esté inyectado en el DOM antes de cargar este
// script (ver loadComponent en js/app.js), así que los elementos ya existen
// al llegar aquí — no se necesita esperar con un setTimeout.
const menuBtn = document.getElementById('open-menu-btn');
const closeBtn = document.getElementById('close-menu-btn');
const sideMenu = document.getElementById('side-menu');

if (menuBtn && sideMenu) {
    menuBtn.addEventListener('click', () => {
        sideMenu.classList.add('open');
    });
}

if (closeBtn && sideMenu) {
    closeBtn.addEventListener('click', () => {
        sideMenu.classList.remove('open');
    });
}

// Close menu when a link inside it is clicked
if (sideMenu) {
    const menuLinks = document.querySelectorAll('.side-menu-item a');
    menuLinks.forEach(link => {
        link.addEventListener('click', () => {
            sideMenu.classList.remove('open');
        });
    });
}
