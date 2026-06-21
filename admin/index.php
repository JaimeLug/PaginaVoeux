<?php
require_once __DIR__ . '/includes/auth_check.php';

$projects = load_projects();
uasort($projects, fn($a, $b) => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel — Voeux Media</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="admin-page">
    <header class="admin-header">
        <h1>Voeux Media <span>· Panel</span></h1>
        <a href="logout.php" class="btn-secondary">Cerrar sesión</a>
    </header>

    <main class="admin-main">
        <div class="admin-toolbar">
            <h2>Proyectos (<?php echo count($projects); ?>)</h2>
            <div style="display:flex; gap:0.6rem;">
                <a href="hero.php" class="btn-secondary">Marcas del hero de inicio</a>
                <a href="edit.php?new=1" class="btn-primary">+ Nuevo proyecto</a>
            </div>
        </div>

        <div class="project-list">
            <?php foreach ($projects as $id => $p): ?>
                <div class="project-row">
                    <div class="project-row__thumb">
                        <?php
                        $slug = $p['mediaSlug'] ?? $id;
                        $thumbCandidate = "../imagenes/{$slug}/thumbs/portada.jpg";
                        $fallback = "../imagenes/{$slug}/portada.jpg";
                        ?>
                        <img src="<?php echo htmlspecialchars($thumbCandidate); ?>"
                             onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($fallback); ?>';this.onerror=function(){this.style.display='none';};"
                             alt="">
                    </div>
                    <div class="project-row__info">
                        <strong><?php echo htmlspecialchars($p['title'] ?? $id); ?></strong>
                        <span><?php echo htmlspecialchars($p['brand'] ?? ''); ?> · orden <?php echo htmlspecialchars((string) ($p['order'] ?? '—')); ?></span>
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
    </main>
</body>
</html>
