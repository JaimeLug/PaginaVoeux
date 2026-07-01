<?php
require_once __DIR__ . '/includes/auth_check.php';

$data = load_nosotros();
$token = csrf_token();

$manifestoText = implode("\n", $data['manifestoParagraphs'] ?? []);
$aboutText = implode("\n", $data['aboutParagraphs'] ?? []);
$clientLogos = $data['clientLogos'] ?? [];

$pageTitle = 'Nosotros';
$currentNav = 'nosotros';
include __DIR__ . '/includes/layout_header.php';
?>
        <div class="admin-toolbar">
            <h2>Página "Nosotros"</h2>
        </div>
        <p class="section-intro">
            Edita el contenido de la página "Nosotros" del sitio (antes "Filosofía"): el manifiesto, la sección "Qué es Voeux" y los logos de aliados que aparecen en el carrusel.
        </p>

        <form id="nosotros-form" class="admin-card" method="POST" action="save_nosotros.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="hidden" name="clientLogos_json" id="clientLogos_json">

            <h3>Manifiesto</h3>
            <label class="field-full">Titular grande
                <textarea name="manifestoHeadline" rows="2"><?php echo htmlspecialchars($data['manifestoHeadline'] ?? ''); ?></textarea>
            </label>
            <label class="field-full">Párrafos (uno por línea)
                <textarea name="manifestoParagraphs" rows="7"><?php echo htmlspecialchars($manifestoText); ?></textarea>
            </label>

            <h3 style="margin-top:1.5rem;">Qué es Voeux</h3>
            <label class="field-full">Etiqueta de la sección (columna izquierda)
                <input type="text" name="aboutLabel" value="<?php echo htmlspecialchars($data['aboutLabel'] ?? ''); ?>" placeholder="Qué es Voeux">
            </label>
            <label class="field-full">Párrafos (uno por línea)
                <textarea name="aboutParagraphs" rows="7"><?php echo htmlspecialchars($aboutText); ?></textarea>
            </label>

            <h3 style="margin-top:1.5rem;">Aliados (logos)</h3>
            <label class="field-full">Título de la sección
                <input type="text" name="clientsTitle" value="<?php echo htmlspecialchars($data['clientsTitle'] ?? ''); ?>" placeholder="ALIADOS">
            </label>
            <p class="photo-grid-hint">Arrastra los logos para cambiar su orden. Se recomienda usar PNG con fondo transparente.</p>
            <div id="logos-editor" class="photo-grid-editor"></div>
            <div class="photo-grid-upload">
                <input type="file" id="logo-upload-input" accept="image/jpeg,image/png,image/webp" multiple>
                <span id="logo-upload-status" class="upload-status"></span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="index.php" class="btn-secondary">Cancelar</a>
            </div>
        </form>

    <script id="logos-data" type="application/json"><?php echo json_encode($clientLogos, JSON_UNESCAPED_SLASHES); ?></script>
    <script>
        window.NOSOTROS_CONFIG = { csrfToken: <?php echo json_encode($token); ?> };
    </script>
    <script src="admin-nosotros.js?v=<?php echo ADMIN_ASSET_VERSION; ?>"></script>
<?php include __DIR__ . '/includes/layout_footer.php'; ?>
