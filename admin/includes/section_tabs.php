<?php
// Tarjetas de resumen que funcionan como pestañas: al hacer clic cambian la
// vista (Proyectos ↔ Hero de inicio). $activeTab define cuál se ve activa.
$tabsProjects = load_projects();
$tabsHero = load_home_hero();
$activeTab = $activeTab ?? 'proyectos';
?>
<div class="stat-cards">
    <a href="index.php" class="stat-card stat-card--link <?php echo $activeTab === 'proyectos' ? 'is-active' : ''; ?>">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        </div>
        <div>
            <div class="stat-card__value"><?php echo count($tabsProjects); ?></div>
            <div class="stat-card__label">Proyectos en el portafolio</div>
        </div>
    </a>
    <a href="hero.php" class="stat-card stat-card--link <?php echo $activeTab === 'hero' ? 'is-active' : ''; ?>">
        <div class="stat-card__icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div>
            <div class="stat-card__value"><?php echo count($tabsHero); ?></div>
            <div class="stat-card__label">Marcas en el hero de inicio</div>
        </div>
    </a>
</div>
