<?php
require_once __DIR__ . '/includes/auth_check.php';

$projects = load_projects();
uasort($projects, fn($a, $b) => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));
$token = csrf_token();

$pageTitle = 'Proyectos';
$currentNav = 'proyectos';
include __DIR__ . '/includes/layout_header.php';

$activeTab = 'proyectos';
include __DIR__ . '/includes/section_tabs.php';
?>
        <div class="admin-toolbar">
            <h2>Proyectos</h2>
            <div class="admin-toolbar__actions">
                <a href="edit.php?new=1" class="btn-primary">+ Nuevo proyecto</a>
            </div>
        </div>

        <p class="photo-grid-hint">Arrastra los proyectos para cambiar el orden en que aparecen en el sitio.</p>

        <div class="project-list" id="project-list">
            <?php foreach ($projects as $id => $p): ?>
                <div class="project-row" draggable="true" data-id="<?php echo htmlspecialchars($id); ?>">
                    <span class="project-row__handle" title="Arrastrar para reordenar">⠿</span>
                    <div class="project-row__thumb">
                        <?php
                        $slug = $p['mediaSlug'] ?? $id;
                        $thumbCandidate = "../imagenes/{$slug}/thumbs/portada.jpg";
                        $fallback = "../imagenes/{$slug}/portada.jpg";
                        ?>
                        <img src="<?php echo htmlspecialchars($thumbCandidate); ?>" draggable="false"
                             onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($fallback); ?>';this.onerror=function(){this.style.display='none';};"
                             alt="">
                    </div>
                    <div class="project-row__info">
                        <strong><?php echo htmlspecialchars($p['title'] ?? $id); ?></strong>
                        <span><?php echo htmlspecialchars($p['brand'] ?? ''); ?></span>
                    </div>
                    <div class="project-row__actions">
                        <a href="edit.php?id=<?php echo urlencode($id); ?>" class="btn-secondary">Editar</a>
                        <form method="POST" action="delete_project.php" onsubmit="return confirm('¿Borrar el proyecto «<?php echo htmlspecialchars($p['title'] ?? $id, ENT_QUOTES); ?>»? Esto no borra sus fotos, solo lo quita del sitio.');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                            <button type="submit" class="btn-danger">Borrar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <span id="reorder-status" class="upload-status"></span>

    <script>
        window.ADMIN_PROJECTS = { csrfToken: <?php echo json_encode($token); ?> };
    </script>
    <script src="admin-projects.js?v=<?php echo ADMIN_ASSET_VERSION; ?>"></script>
<?php include __DIR__ . '/includes/layout_footer.php'; ?>
