(function () {
    'use strict';

    const cfg = window.ADMIN_CONFIG || {};
    const blocksDataEl = document.getElementById('blocks-data');
    const editorEl = document.getElementById('blocks-editor');
    const hiddenInput = document.getElementById('content_blocks_json');
    const form = document.getElementById('project-form');

    let blocks = [];
    try {
        blocks = blocksDataEl ? JSON.parse(blocksDataEl.textContent || '[]') : [];
    } catch (e) {
        blocks = [];
    }

    function syncHiddenInput() {
        if (hiddenInput) hiddenInput.value = JSON.stringify(blocks);
    }

    function uploadFile(file, kind) {
        const formData = new FormData();
        formData.append('csrf_token', cfg.csrfToken);
        formData.append('slug', cfg.slug);
        formData.append('kind', kind);
        formData.append('file', file);

        return fetch('upload.php', { method: 'POST', body: formData }).then(r => r.json());
    }

    function deleteImagePath(path) {
        const formData = new FormData();
        formData.append('csrf_token', cfg.csrfToken);
        formData.append('path', path);
        return fetch('delete_image.php', { method: 'POST', body: formData }).then(r => r.json());
    }

    function thumbOf(path) {
        // Construye la ruta del thumbnail a partir de la ruta original, igual que el front-end.
        const parts = path.split('/');
        if (parts.length >= 3 && parts[parts.length - 2] !== 'thumbs') {
            const fileName = parts.pop();
            return [...parts, 'thumbs', fileName.replace(/\.[^.]+$/, '.jpg')].join('/');
        }
        return path;
    }

    function renderBlocks() {
        if (!editorEl) return;
        editorEl.innerHTML = '';

        blocks.forEach((block, index) => {
            const card = document.createElement('div');
            card.className = 'block-card';

            const header = document.createElement('div');
            header.className = 'block-card__header';

            const label = document.createElement('strong');
            label.textContent = {
                'photo-grid': 'Galería de fotos',
                'horizontal-video': 'Video horizontal',
                'vertical-video-carousel': 'Carrusel de videos verticales'
            }[block.type] || block.type;
            header.appendChild(label);

            const controls = document.createElement('div');
            controls.className = 'block-card__controls';

            const upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.textContent = '↑';
            upBtn.title = 'Subir bloque';
            upBtn.disabled = index === 0;
            upBtn.onclick = () => { moveBlock(index, -1); };

            const downBtn = document.createElement('button');
            downBtn.type = 'button';
            downBtn.textContent = '↓';
            downBtn.title = 'Bajar bloque';
            downBtn.disabled = index === blocks.length - 1;
            downBtn.onclick = () => { moveBlock(index, 1); };

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.textContent = '✕';
            removeBtn.title = 'Quitar bloque';
            removeBtn.className = 'block-card__remove';
            removeBtn.onclick = () => {
                if (confirm('¿Quitar este bloque del proyecto? (las fotos no se borran del servidor)')) {
                    blocks.splice(index, 1);
                    syncHiddenInput();
                    renderBlocks();
                }
            };

            controls.appendChild(upBtn);
            controls.appendChild(downBtn);
            controls.appendChild(removeBtn);
            header.appendChild(controls);
            card.appendChild(header);

            const body = document.createElement('div');
            body.className = 'block-card__body';

            if (block.type === 'photo-grid') {
                body.appendChild(renderPhotoGridBody(block, index));
            } else if (block.type === 'horizontal-video') {
                body.appendChild(renderVimeoIdBody(block, 'vimeoId'));
            } else if (block.type === 'vertical-video-carousel') {
                body.appendChild(renderVideoListBody(block));
            }

            card.appendChild(body);
            editorEl.appendChild(card);
        });
    }

    function moveBlock(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= blocks.length) return;
        const tmp = blocks[index];
        blocks[index] = blocks[target];
        blocks[target] = tmp;
        syncHiddenInput();
        renderBlocks();
    }

    function renderPhotoGridBody(block, blockIndex) {
        const wrap = document.createElement('div');

        if ((block.images || []).length > 1) {
            const hint = document.createElement('p');
            hint.className = 'photo-grid-hint';
            hint.textContent = 'Arrastra las fotos para cambiar su orden — así es como aparecerán en la galería del proyecto.';
            wrap.appendChild(hint);
        }

        const grid = document.createElement('div');
        grid.className = 'photo-grid-editor';

        // Reordena block.images y vuelve a renderizar.
        function moveImage(from, to) {
            if (from === to || from < 0 || to < 0) return;
            const moved = block.images.splice(from, 1)[0];
            block.images.splice(to, 0, moved);
            syncHiddenInput();
            renderBlocks();
        }

        (block.images || []).forEach((imgPath, imgIndex) => {
            const tile = document.createElement('div');
            tile.className = 'photo-tile';
            tile.draggable = true;

            // ── Arrastrar para reordenar (HTML5 drag & drop nativo) ──
            tile.addEventListener('dragstart', (e) => {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(imgIndex));
                tile.classList.add('dragging');
            });
            tile.addEventListener('dragend', () => tile.classList.remove('dragging'));
            tile.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                tile.classList.add('drag-over');
            });
            tile.addEventListener('dragleave', () => tile.classList.remove('drag-over'));
            tile.addEventListener('drop', (e) => {
                e.preventDefault();
                tile.classList.remove('drag-over');
                const from = parseInt(e.dataTransfer.getData('text/plain'), 10);
                if (!Number.isNaN(from)) moveImage(from, imgIndex);
            });

            // Las rutas guardadas (ej. "imagenes/xaak/foto.jpg") son relativas a la
            // raíz del sitio, pero esta página vive en /admin/, un nivel más abajo.
            const img = document.createElement('img');
            img.src = '../' + thumbOf(imgPath);
            img.onerror = function () { this.onerror = null; this.src = '../' + imgPath; };
            tile.appendChild(img);

            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'photo-tile__remove';
            del.textContent = '✕';
            del.title = 'Borrar foto';
            del.onclick = () => {
                if (!confirm('¿Borrar esta foto del servidor? No se puede deshacer.')) return;
                del.disabled = true;
                deleteImagePath(imgPath).then(() => {
                    block.images.splice(imgIndex, 1);
                    syncHiddenInput();
                    renderBlocks();
                });
            };
            tile.appendChild(del);

            grid.appendChild(tile);
        });

        wrap.appendChild(grid);

        const uploadWrap = document.createElement('div');
        uploadWrap.className = 'photo-grid-upload';

        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp';
        input.multiple = true;

        const status = document.createElement('span');
        status.className = 'upload-status';

        input.onchange = async () => {
            const files = Array.from(input.files || []);
            if (files.length === 0) return;
            if (!block.images) block.images = [];

            for (const file of files) {
                status.textContent = `Subiendo ${file.name}...`;
                try {
                    const result = await uploadFile(file, 'gallery');
                    if (result.error) {
                        status.textContent = 'Error: ' + result.error;
                        continue;
                    }
                    block.images.push(result.path);
                } catch (err) {
                    status.textContent = 'Error de red al subir ' + file.name;
                }
            }
            status.textContent = '¡Listo!';
            syncHiddenInput();
            renderBlocks();
        };

        uploadWrap.appendChild(input);
        uploadWrap.appendChild(status);
        wrap.appendChild(uploadWrap);

        return wrap;
    }

    function renderVimeoIdBody(block, key) {
        const wrap = document.createElement('div');
        wrap.className = 'vimeo-id-field';

        const label = document.createElement('label');
        label.textContent = 'ID de video de Vimeo';
        const input = document.createElement('input');
        input.type = 'text';
        input.placeholder = 'ej. 1170429174';
        input.value = block[key] || '';
        input.oninput = () => { block[key] = input.value.trim(); syncHiddenInput(); };

        label.appendChild(input);
        wrap.appendChild(label);
        return wrap;
    }

    function renderVideoListBody(block) {
        const wrap = document.createElement('div');
        wrap.className = 'video-list-field';

        const label = document.createElement('label');
        label.textContent = 'IDs de Vimeo, uno por línea';
        const textarea = document.createElement('textarea');
        textarea.rows = 4;
        textarea.value = (block.videos || []).join('\n');
        textarea.oninput = () => {
            block.videos = textarea.value
                .split('\n')
                .map(s => s.trim())
                .filter(s => s !== '');
            syncHiddenInput();
        };

        label.appendChild(textarea);
        wrap.appendChild(label);
        return wrap;
    }

    document.querySelectorAll('[data-add-block]').forEach(btn => {
        btn.addEventListener('click', () => {
            const type = btn.dataset.addBlock;
            let newBlock;
            if (type === 'photo-grid') newBlock = { type, images: [] };
            else if (type === 'horizontal-video') newBlock = { type, vimeoId: '' };
            else if (type === 'vertical-video-carousel') newBlock = { type, videos: [] };
            else return;

            blocks.push(newBlock);
            syncHiddenInput();
            renderBlocks();
        });
    });

    // ── Portada ──────────────────────────────────────────────────────────────
    const coverInput = document.getElementById('cover-upload-input');
    if (coverInput) {
        coverInput.addEventListener('change', async () => {
            const file = coverInput.files[0];
            if (!file) return;
            const status = document.getElementById('cover-upload-status');
            status.textContent = 'Subiendo...';
            try {
                const result = await uploadFile(file, 'portada');
                if (result.error) {
                    status.textContent = 'Error: ' + result.error;
                    return;
                }
                const img = document.getElementById('cover-preview-img');
                img.style.display = '';
                img.src = '../' + result.path + '?t=' + Date.now();
                status.textContent = '¡Portada actualizada!';
            } catch (err) {
                status.textContent = 'Error de red al subir la portada.';
            }
        });
    }

    // ── Auto-slug del id a partir del título (solo proyectos nuevos) ─────────
    const ACCENT_MARKS_REGEX = new RegExp('[̀-ͯ]', 'g');
    const titleField = document.getElementById('field-title');
    const idField = document.getElementById('field-id');
    const mediaSlugField = document.getElementById('field-mediaSlug');
    if (cfg.isNew && titleField && idField) {
        titleField.addEventListener('blur', () => {
            if (idField.value.trim() === '') {
                idField.value = titleField.value
                    .toLowerCase()
                    .normalize('NFD').replace(ACCENT_MARKS_REGEX, '')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }
            if (mediaSlugField && mediaSlugField.value.trim() === '') {
                mediaSlugField.value = idField.value;
            }
        });
    }

    if (form) {
        form.addEventListener('submit', () => {
            syncHiddenInput();
        });
    }

    // ── Lista de servicios (proyecto) ───────────────────────────────────────
    const servicesList = document.getElementById('services-list');
    const servicesAddBtn = document.getElementById('services-add');

    function addServiceRow(value) {
        const row = document.createElement('div');
        row.className = 'services-row';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'services[]';
        input.value = value || '';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'services-remove';
        removeBtn.title = 'Quitar';
        removeBtn.textContent = '✕';
        removeBtn.onclick = () => row.remove();

        row.appendChild(input);
        row.appendChild(removeBtn);
        servicesList.appendChild(row);
        input.focus();
    }

    if (servicesList && servicesAddBtn) {
        servicesList.querySelectorAll('.services-remove').forEach(btn => {
            btn.onclick = () => btn.closest('.services-row').remove();
        });
        servicesAddBtn.addEventListener('click', () => addServiceRow(''));
    }

    renderBlocks();
})();
