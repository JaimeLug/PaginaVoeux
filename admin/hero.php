<?php
require_once __DIR__ . '/includes/auth_check.php';

$entries = load_home_hero();
$token = csrf_token();

$pageTitle = 'Hero de inicio';
$currentNav = 'hero';
include __DIR__ . '/includes/layout_header.php';

$activeTab = 'hero';
include __DIR__ . '/includes/section_tabs.php';
?>
        <div class="admin-toolbar">
            <h2>Marcas en rotación del hero de inicio</h2>
        </div>
        <p class="section-intro">
            Estas son las marcas/videos que rotan en la portada principal del sitio (la primera pantalla, con el video de fondo y el menú de marcas abajo).
            Puedes cambiar el texto, el video, la imagen, el enlace de "Ver proyecto", reordenarlas, agregar una nueva (por ejemplo para una rama nueva como Hotelería o Aviación) o quitar alguna — sin necesidad de que esté en el portafolio.
        </p>

        <form id="hero-form" method="POST" action="save_hero.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token); ?>">

            <div id="hero-entries">
                <?php foreach ($entries as $i => $entry): ?>
                <div class="hero-entry" data-index="<?php echo $i; ?>">
                    <div class="hero-entry__header">
                        <strong>Marca <?php echo $i + 1; ?></strong>
                        <div class="block-card__controls">
                            <button type="button" class="hero-move-up" title="Subir">↑</button>
                            <button type="button" class="hero-move-down" title="Bajar">↓</button>
                            <button type="button" class="hero-remove block-card__remove" title="Quitar">✕</button>
                        </div>
                    </div>

                    <input type="hidden" name="entries[<?php echo $i; ?>][slug]" value="<?php echo htmlspecialchars($entry['slug'] ?? ''); ?>">
                    <input type="hidden" class="hero-poster-value" name="entries[<?php echo $i; ?>][heroPoster]" value="<?php echo htmlspecialchars($entry['heroPoster'] ?? ''); ?>">
                    <input type="hidden" class="hero-logo-value" name="entries[<?php echo $i; ?>][brandLogo]" value="<?php echo htmlspecialchars($entry['brandLogo'] ?? ''); ?>">

                    <div class="field-grid">
                        <label>Marca
                            <input type="text" name="entries[<?php echo $i; ?>][brand]" value="<?php echo htmlspecialchars($entry['brand'] ?? ''); ?>" required>
                        </label>
                        <label>Texto de campaña
                            <input type="text" name="entries[<?php echo $i; ?>][campaign]" value="<?php echo htmlspecialchars($entry['campaign'] ?? ''); ?>">
                        </label>
                        <label>ID de video de Vimeo (fondo)
                            <input type="text" name="entries[<?php echo $i; ?>][vimeoId]" value="<?php echo htmlspecialchars($entry['vimeoId'] ?? ''); ?>" placeholder="ej. 1170429174">
                        </label>
                        <label>Enlace de "Ver proyecto"
                            <input type="text" name="entries[<?php echo $i; ?>][link]" value="<?php echo htmlspecialchars($entry['link'] ?? ''); ?>" placeholder="/proyecto/mi-proyecto">
                        </label>
                        <label>Texto del botón
                            <input type="text" name="entries[<?php echo $i; ?>][ctaText]" value="<?php echo htmlspecialchars($entry['ctaText'] ?? ''); ?>" placeholder="VER PROYECTO">
                        </label>
                        <label class="field-checkbox">
                            <input type="checkbox" name="entries[<?php echo $i; ?>][isVertical]" value="1" <?php echo !empty($entry['isVertical']) ? 'checked' : ''; ?>>
                            Video vertical (formato reel, 9:16)
                        </label>
                    </div>

                    <div class="hero-images">
                        <div class="hero-image-field">
                            <span class="field-hint" style="margin:0 0 0.4rem;">Imagen de fondo (poster) mientras carga el video</span>
                            <div class="cover-preview hero-poster-preview-wrap">
                                <img class="hero-poster-preview" src="../<?php echo htmlspecialchars($entry['heroPoster'] ?? ''); ?>" onerror="this.style.display='none';" alt="">
                            </div>
                            <input type="file" class="hero-poster-upload" accept="image/jpeg,image/png,image/webp">
                            <span class="upload-status hero-poster-status"></span>
                        </div>
                        <div class="hero-image-field">
                            <span class="field-hint" style="margin:0 0 0.4rem;">Logo de la marca (opcional)</span>
                            <div class="cover-preview hero-logo-preview-wrap">
                                <img class="hero-logo-preview" style="object-fit:contain;" src="../<?php echo htmlspecialchars($entry['brandLogo'] ?? ''); ?>" onerror="this.style.display='none';" alt="">
                            </div>
                            <input type="file" class="hero-logo-upload" accept="image/jpeg,image/png,image/webp">
                            <span class="upload-status hero-logo-status"></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions" style="margin-top:1rem;">
                <button type="button" id="hero-add-entry" class="btn-secondary">+ Agregar marca al hero</button>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="index.php" class="btn-secondary">Cancelar</a>
            </div>
        </form>

    <script>
        window.HERO_ADMIN_CONFIG = {
            csrfToken: <?php echo json_encode($token); ?>,
            nextIndex: <?php echo count($entries); ?>
        };
    </script>
    <script src="hero.js?v=<?php echo ADMIN_ASSET_VERSION; ?>"></script>
<?php include __DIR__ . '/includes/layout_footer.php'; ?>
