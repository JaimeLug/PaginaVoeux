// js/widgets/PhotoGridWidget.js
// Galería estilo Pinterest (masonry): las fotos se muestran en su proporción
// natural (horizontal, vertical o cuadrada) y se acomodan en columnas. El
// estilo vive en secciones/proyecto/proyecto.css (.masonry-gallery / .masonry-item).
window.PhotoGridWidget = function (data) {
    if (!data || !data.images || data.images.length === 0) return '';

    const itemsHtml = data.images.map(imgSrc => {
        // Asume path de formato: "imagenes/<slug>/foto.jpg"
        // Construimos el path para thumbs: "imagenes/<slug>/thumbs/foto.jpg"
        const parts = imgSrc.split('/');
        let thumbSrc = imgSrc;
        if (parts.length >= 3 && parts[parts.length - 2] !== 'thumbs') {
            const fileName = parts.pop();
            thumbSrc = [...parts, 'thumbs', fileName].join('/');
        }

        // Escapamos comillas en la ruta para no romper el onclick inline.
        const safeFull = imgSrc.replace(/'/g, "\\'");

        return `
            <div class="masonry-item" onclick="openLightbox('${safeFull}', 'image')">
                <img src="${thumbSrc}" onerror="this.onerror=null; this.src='${imgSrc}';" alt="Foto del proyecto" loading="lazy">
            </div>
        `;
    }).join('');

    return `
        <div class="widget photo-grid-widget">
            <div class="masonry-gallery">
                ${itemsHtml}
            </div>
        </div>
    `;
};
