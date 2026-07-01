<?php
// Layout compartido del panel (sidebar + topbar). Cada página define
// $pageTitle y $currentNav antes de incluir este archivo.
$currentNav = $currentNav ?? '';
$pageTitle  = $pageTitle ?? 'Panel';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — Voeux Media</title>
    <link rel="stylesheet" href="admin.css?v=<?php echo ADMIN_ASSET_VERSION; ?>">
</head>
<body class="admin-page">
    <button class="admin-menu-toggle" id="admin-menu-toggle" aria-label="Abrir menú" type="button">☰</button>
    <div class="admin-overlay" id="admin-overlay"></div>

    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar">
            <a class="admin-logo" href="index.php">
                <img src="../imagenes/LogoVoeux_blanco.png" alt="Voeux Media">
            </a>
            <p class="admin-sidebar__label">Panel administrativo</p>

            <nav class="admin-nav">
                <a href="index.php" class="admin-nav__item <?php echo $currentNav === 'proyectos' ? 'is-active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    <span>Proyectos</span>
                </a>
                <a href="hero.php" class="admin-nav__item <?php echo $currentNav === 'hero' ? 'is-active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Hero de inicio</span>
                </a>
                <a href="nosotros.php" class="admin-nav__item <?php echo $currentNav === 'nosotros' ? 'is-active' : ''; ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
                    <span>Nosotros</span>
                </a>
            </nav>

            <div class="admin-sidebar__footer">
                <a href="../" target="_blank" rel="noopener" class="admin-nav__item">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span>Ver sitio</span>
                </a>
                <a href="logout.php" class="admin-nav__item admin-nav__item--danger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Cerrar sesión</span>
                </a>
            </div>
        </aside>

        <div class="admin-content">
            <header class="admin-topbar">
                <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
                <div class="admin-user">
                    <div class="admin-user__meta">
                        <span class="admin-user__name">Administrador</span>
                        <span class="admin-user__role">Voeux Media</span>
                    </div>
                    <div class="admin-user__avatar">V</div>
                </div>
            </header>

            <main class="admin-main">
