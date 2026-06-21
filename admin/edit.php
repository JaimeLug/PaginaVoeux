<?php
require_once __DIR__ . '/includes/auth_check.php';

$projects = load_projects();
$isNew = isset($_GET['new']);
$id = $_GET['id'] ?? '';

if ($isNew) {
    $project = [
        'id' => '', 'order' => count($projects) + 1, 'brand' => '', 'client' => '',
        'services' => '', 'year' => '', 'title' => '', 'gridSpan' => null,
        'coverPositionY' => '', 'description' => [], 'highlight' => null,
        'heroVimeoId' => '', 'mediaSlug' => '', 'brandLogo' => '', 'content_blocks' => [],
    ];
} else {
    if (!isset($projects[$id])) {
        header('Location: index.php');
        exit;
    }
    $project = $projects[$id];
}

$token = csrf_token();
$slug = $project['mediaSlug'] ?? $id;
$descriptionText = implode("\n", $project['description'] ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isNew ? 'Nuevo proyecto' : htmlspecialchars($project['title'] ?? $id); ?> — Voeux Media Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="admin-page">
    <header class="admin-header">
        <h1>Voeux Media <span>· Panel</span></h1>
        <a href="index.php" class="btn-secondary">&larr; Volver al listado</a>
    </header>

    <main class="admin-main">
        <form id="project-form" method="POST" action="save.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="hidden" name="is_new" value="<?php echo $isNew ? '1' : '0'; ?>">
            <input type="hidden" name="original_id" value="<?php echo htmlspecialchars($id); ?>">
            <input type="hidden" name="content_blocks_json" id="content_blocks_json">

            <h2><?php echo $isNew ? 'Nuevo proyecto' : 'Editar: ' . htmlspecialchars($project['title'] ?? $id); ?></h2>

            <div class="field-grid">
                <?php if ($isNew): ?>
                <label>ID del proyecto (sin espacios, ej. <code>mi-evento-2026</code>)
                    <input type="text" name="id" id="field-id" required pattern="[a-z0-9\-]+" placeholder="se genera del título si lo dejas vacío">
                </label>
                <?php endif; ?>

                <label>Orden (posición en el listado)
                    <input type="number" name="order" value="<?php echo htmlspecialchars((string) ($project['order'] ?? '')); ?>" required>
                </label>

                <label>Marca
                    <input type="text" name="brand" id="field-brand" value="<?php echo htmlspecialchars($project['brand'] ?? ''); ?>" required>
                </label>

                <label>Cliente
                    <input type="text" name="client" value="<?php echo htmlspecialchars($project['client'] ?? ''); ?>">
                </label>

                <label>Servicios
                    <input type="text" name="services" value="<?php echo htmlspecialchars($project['services'] ?? ''); ?>" placeholder="Fotografía, Video...">
                </label>

                <label>Año
                    <input type="text" name="year" value="<?php echo htmlspecialchars($project['year'] ?? ''); ?>">
                </label>

                <label>Título (se muestra en el listado y en la página del proyecto)
                    <input type="text" name="title" id="field-title" value="<?php echo htmlspecialchars($project['title'] ?? ''); ?>" required>
                </label>

                <label class="field-checkbox">
                    <input type="checkbox" name="gridSpan" value="2" <?php echo (($project['gridSpan'] ?? null) == 2) ? 'checked' : ''; ?>>
                    Mostrar tarjeta grande (doble ancho) en el listado de proyectos
                </label>

                <label>Frase destacada (opcional — déjalo vacío si no quieres ninguna)
                    <input type="text" name="highlight" value="<?php echo htmlspecialchars($project['highlight'] ?? ''); ?>">
                </label>

                <label>Encuadre vertical de la portada (opcional, ej. <code>40%</code>, <code>top</code>, <code>center</code>)
                    <input type="text" name="coverPositionY" value="<?php echo htmlspecialchars($project['coverPositionY'] ?? ''); ?>">
                </label>
            </div>

            <label class="field-full">Descripción (un párrafo por línea)
                <textarea name="description" rows="6"><?php echo htmlspecialchars($descriptionText); ?></textarea>
            </label>

            <details class="field-advanced">
                <summary>Opciones avanzadas (carpeta de imágenes, video de portada, logo de marca)</summary>
                <div class="field-grid">
                    <label>Carpeta de imágenes del proyecto (<code>imagenes/&lt;esto&gt;/</code>)
                        <input type="text" name="mediaSlug" id="field-mediaSlug" value="<?php echo htmlspecialchars($slug); ?>" <?php echo $isNew ? '' : 'required'; ?>>
                    </label>
                    <label>ID de Vimeo para el video de portada (opcional, se usa en vez de la foto de portada)
                        <input type="text" name="heroVimeoId" value="<?php echo htmlspecialchars($project['heroVimeoId'] ?? ''); ?>">
                    </label>
                    <label>Ruta al logo de marca (opcional, para la página de inicio)
                        <input type="text" name="brandLogo" value="<?php echo htmlspecialchars($project['brandLogo'] ?? ''); ?>" placeholder="imagenes/Logo_Marca.png">
                    </label>
                </div>
            </details>

            <?php if (!$isNew): ?>
            <section class="cover-section">
                <h3>Foto de portada</h3>
                <p class="field-hint">Se usa en la tarjeta del listado y en la parte superior de la página del proyecto. Subir una foto nueva reemplaza la anterior.</p>
                <div class="cover-preview">
                    <img id="cover-preview-img" src="../imagenes/<?php echo htmlspecialchars($slug); ?>/portada.jpg" onerror="this.style.display='none';" alt="Portada actual">
                </div>
                <input type="file" id="cover-upload-input" accept="image/jpeg,image/png,image/webp">
                <span id="cover-upload-status"></span>
            </section>

            <section class="blocks-section">
                <h3>Contenido de la página (fotos y videos)</h3>
                <p class="field-hint">Agrega bloques de galería de fotos o videos de Vimeo, en el orden en que quieres que aparezcan.</p>
                <div id="blocks-editor"></div>
                <div class="blocks-add">
                    <button type="button" class="btn-secondary" data-add-block="photo-grid">+ Galería de fotos</button>
                    <button type="button" class="btn-secondary" data-add-block="horizontal-video">+ Video horizontal</button>
                    <button type="button" class="btn-secondary" data-add-block="vertical-video-carousel">+ Carrusel de videos verticales</button>
                </div>
            </section>
            <?php else: ?>
                <p class="field-hint">Después de crear el proyecto podrás subir fotos y videos desde su página de edición.</p>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Guardar cambios</button>
                <a href="index.php" class="btn-secondary">Cancelar</a>
            </div>
        </form>
    </main>

    <script id="blocks-data" type="application/json"><?php echo json_encode($project['content_blocks'] ?? [], JSON_UNESCAPED_UNICODE); ?></script>
    <script>
        window.ADMIN_CONFIG = {
            csrfToken: <?php echo json_encode($token); ?>,
            slug: <?php echo json_encode($slug); ?>,
            isNew: <?php echo $isNew ? 'true' : 'false'; ?>
        };
    </script>
    <script src="admin.js"></script>
</body>
</html>
