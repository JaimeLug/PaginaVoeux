(function () {
    'use strict';

    const cfg = window.NOSOTROS_CONFIG || {};
    const editor = document.getElementById('logos-editor');
    const hidden = document.getElementById('clientLogos_json');
    const uploadInput = document.getElementById('logo-upload-input');
    const uploadStatus = document.getElementById('logo-upload-status');
    const form = document.getElementById('nosotros-form');
    if (!editor) return;

    let logos = [];
    try {
        logos = JSON.parse(document.getElementById('logos-data').textContent || '[]');
    } catch (e) {
        logos = [];
    }

    function sync() {
        if (hidden) hidden.value = JSON.stringify(logos);
    }

    // Índice de la ficha que se está arrastrando. Usamos una variable en vez de
    // dataTransfer.getData porque es más simple y confiable.
    let dragFrom = null;

    function moveLogo(from, to) {
        if (from === to || from < 0 || to < 0) return;
        const moved = logos.splice(from, 1)[0];
        logos.splice(to, 0, moved);
        sync();
        render();
    }

    function render() {
        editor.innerHTML = '';
        logos.forEach((path, index) => {
            const tile = document.createElement('div');
            // Fondo cuadriculado (hero-logo-preview-wrap) para que un logo blanco se vea.
            tile.className = 'photo-tile hero-logo-preview-wrap';
            tile.draggable = true;

            tile.addEventListener('dragstart', (e) => {
                e.dataTransfer.effectAllowed = 'move';
                dragFrom = index;
                tile.classList.add('dragging');
            });
            tile.addEventListener('dragend', () => { tile.classList.remove('dragging'); dragFrom = null; });
            tile.addEventListener('dragover', (e) => { e.preventDefault(); tile.classList.add('drag-over'); });
            tile.addEventListener('dragleave', () => tile.classList.remove('drag-over'));
            tile.addEventListener('drop', (e) => {
                e.preventDefault();
                tile.classList.remove('drag-over');
                if (dragFrom !== null) moveLogo(dragFrom, index);
            });

            const img = document.createElement('img');
            img.src = '../' + path; // las rutas son relativas a la raíz del sitio
            img.style.objectFit = 'contain';
            img.draggable = false;
            tile.appendChild(img);

            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'photo-tile__remove';
            del.textContent = '✕';
            del.title = 'Quitar logo';
            del.onclick = () => {
                // No borra el archivo del servidor (puede reusarse), solo lo quita de la lista.
                logos.splice(index, 1);
                sync();
                render();
            };
            tile.appendChild(del);

            editor.appendChild(tile);
        });
    }

    uploadInput.addEventListener('change', async () => {
        const files = Array.from(uploadInput.files || []);
        if (files.length === 0) return;
        for (const file of files) {
            uploadStatus.textContent = `Subiendo ${file.name}...`;
            const fd = new FormData();
            fd.append('csrf_token', cfg.csrfToken);
            fd.append('file', file);
            try {
                const res = await fetch('upload_nosotros_logo.php', { method: 'POST', body: fd }).then(r => r.json());
                if (res.error) { uploadStatus.textContent = 'Error: ' + res.error; continue; }
                logos.push(res.path);
            } catch (err) {
                uploadStatus.textContent = 'Error de red al subir ' + file.name;
            }
        }
        uploadStatus.textContent = '¡Listo!';
        uploadInput.value = '';
        sync();
        render();
    });

    if (form) form.addEventListener('submit', sync);

    render();
    sync();
})();
