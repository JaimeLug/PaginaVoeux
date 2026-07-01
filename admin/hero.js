(function () {
    'use strict';

    const cfg = window.HERO_ADMIN_CONFIG || {};
    const entriesContainer = document.getElementById('hero-entries');
    const addBtn = document.getElementById('hero-add-entry');
    let nextIndex = cfg.nextIndex || 0;

    function uploadHeroFile(file, slug, kind) {
        const formData = new FormData();
        formData.append('csrf_token', cfg.csrfToken);
        formData.append('slug', slug);
        formData.append('kind', kind);
        formData.append('file', file);
        return fetch('upload_hero.php', { method: 'POST', body: formData }).then(r => r.json());
    }

    function wireEntry(entryEl) {
        const slugInput = entryEl.querySelector('input[name$="[slug]"]');

        entryEl.querySelector('.hero-move-up').addEventListener('click', () => {
            const prev = entryEl.previousElementSibling;
            if (prev) entryEl.parentNode.insertBefore(entryEl, prev);
        });

        entryEl.querySelector('.hero-move-down').addEventListener('click', () => {
            const next = entryEl.nextElementSibling;
            if (next) entryEl.parentNode.insertBefore(next, entryEl);
        });

        entryEl.querySelector('.hero-remove').addEventListener('click', () => {
            if (confirm('¿Quitar esta marca del hero de inicio? (sus fotos no se borran del servidor)')) {
                entryEl.remove();
            }
        });

        const posterInput = entryEl.querySelector('.hero-poster-upload');
        posterInput.addEventListener('change', async () => {
            const file = posterInput.files[0];
            if (!file) return;
            const status = entryEl.querySelector('.hero-poster-status');
            status.textContent = 'Subiendo...';
            const result = await uploadHeroFile(file, slugInput.value, 'poster');
            if (result.error) {
                status.textContent = 'Error: ' + result.error;
                return;
            }
            entryEl.querySelector('.hero-poster-value').value = result.path;
            const img = entryEl.querySelector('.hero-poster-preview');
            img.style.display = '';
            img.src = '../' + result.path + '?t=' + Date.now();
            status.textContent = '¡Listo!';
        });

        const logoInput = entryEl.querySelector('.hero-logo-upload');
        logoInput.addEventListener('change', async () => {
            const file = logoInput.files[0];
            if (!file) return;
            const status = entryEl.querySelector('.hero-logo-status');
            status.textContent = 'Subiendo...';
            const result = await uploadHeroFile(file, slugInput.value, 'logo');
            if (result.error) {
                status.textContent = 'Error: ' + result.error;
                return;
            }
            entryEl.querySelector('.hero-logo-value').value = result.path;
            const img = entryEl.querySelector('.hero-logo-preview');
            img.style.display = '';
            img.src = '../' + result.path + '?t=' + Date.now();
            status.textContent = '¡Listo!';
        });
    }

    document.querySelectorAll('.hero-entry').forEach(wireEntry);

    function slugify(text) {
        return (text || 'marca')
            .toLowerCase()
            .normalize('NFD').replace(new RegExp('[̀-ͯ]', 'g'), '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'marca';
    }

    addBtn.addEventListener('click', () => {
        const index = nextIndex++;
        const slug = 'hero-' + slugify('nueva-marca') + '-' + Date.now().toString(36);

        const wrapper = document.createElement('div');
        wrapper.innerHTML = `
            <div class="hero-entry" data-index="${index}">
                <div class="hero-entry__header">
                    <strong>Marca nueva</strong>
                    <div class="block-card__controls">
                        <button type="button" class="hero-move-up" title="Subir">↑</button>
                        <button type="button" class="hero-move-down" title="Bajar">↓</button>
                        <button type="button" class="hero-remove block-card__remove" title="Quitar">✕</button>
                    </div>
                </div>

                <input type="hidden" name="entries[${index}][slug]" value="${slug}">
                <input type="hidden" class="hero-poster-value" name="entries[${index}][heroPoster]" value="">
                <input type="hidden" class="hero-logo-value" name="entries[${index}][brandLogo]" value="">

                <div class="field-grid">
                    <label>Marca
                        <input type="text" name="entries[${index}][brand]" value="" required>
                    </label>
                    <label>Texto de campaña
                        <input type="text" name="entries[${index}][campaign]" value="">
                    </label>
                    <label>ID de video de Vimeo (fondo)
                        <input type="text" name="entries[${index}][vimeoId]" value="" placeholder="ej. 1170429174">
                    </label>
                    <label>Enlace de "Ver proyecto"
                        <input type="text" name="entries[${index}][link]" value="" placeholder="/proyecto/mi-proyecto">
                    </label>
                    <label>Texto del botón
                        <input type="text" name="entries[${index}][ctaText]" value="" placeholder="VER PROYECTO">
                    </label>
                    <label class="field-checkbox">
                        <input type="checkbox" name="entries[${index}][isVertical]" value="1">
                        Video vertical (formato reel, 9:16)
                    </label>
                </div>

                <div class="hero-images">
                    <div class="hero-image-field">
                        <span class="field-hint" style="margin:0 0 0.4rem;">Imagen de fondo (poster) mientras carga el video</span>
                        <div class="cover-preview hero-poster-preview-wrap">
                            <img class="hero-poster-preview" src="" style="display:none;" alt="">
                        </div>
                        <input type="file" class="hero-poster-upload" accept="image/jpeg,image/png,image/webp">
                        <span class="upload-status hero-poster-status"></span>
                    </div>
                    <div class="hero-image-field">
                        <span class="field-hint" style="margin:0 0 0.4rem;">Logo de la marca (opcional)</span>
                        <div class="cover-preview hero-logo-preview-wrap">
                            <img class="hero-logo-preview" style="object-fit:contain;display:none;" src="" alt="">
                        </div>
                        <input type="file" class="hero-logo-upload" accept="image/jpeg,image/png,image/webp">
                        <span class="upload-status hero-logo-status"></span>
                    </div>
                </div>
            </div>
        `;
        const entryEl = wrapper.firstElementChild;
        entriesContainer.appendChild(entryEl);
        wireEntry(entryEl);
        entryEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
})();
