<?php
/**
 * Funciones compartidas del panel administrativo de Voeux Media.
 */

define('ADMIN_ROOT', dirname(__DIR__));
define('SITE_ROOT', dirname(ADMIN_ROOT));
define('PROJECTS_JSON_PATH', SITE_ROOT . '/data/projects.json');
define('HOME_HERO_JSON_PATH', SITE_ROOT . '/data/home_hero.json');
define('NOSOTROS_JSON_PATH', SITE_ROOT . '/data/nosotros.json');
define('IMAGENES_PATH', SITE_ROOT . '/imagenes');
define('THUMB_WIDTH', 800);
define('THUMB_QUALITY', 78);
define('HERO_WIDTH', 1600);
define('HERO_QUALITY', 80);
define('MAX_UPLOAD_BYTES', 25 * 1024 * 1024); // 25MB por archivo subido
define('LOGIN_ATTEMPTS_PATH', ADMIN_ROOT . '/login_attempts.json');
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 60);

// Sube este número al cambiar admin.css / admin.js / hero.js, para que el
// navegador no siga mostrando una versión vieja cacheada tras subir cambios.
define('ADMIN_ASSET_VERSION', '4');

function load_json_file(string $path, array $default = []): array
{
    if (!file_exists($path)) {
        return $default;
    }
    $raw = file_get_contents($path);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function save_json_file(string $path, array $data): bool
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    // Escritura atómica simple: escribir a un temporal y renombrar.
    $tmpPath = $path . '.tmp';
    if (file_put_contents($tmpPath, $json) === false) {
        return false;
    }
    return rename($tmpPath, $path);
}

function load_projects(): array
{
    return load_json_file(PROJECTS_JSON_PATH, []);
}

function save_projects(array $projects): bool
{
    return save_json_file(PROJECTS_JSON_PATH, $projects);
}

function load_home_hero(): array
{
    // Es un array de entradas (no un diccionario por id como projects.json),
    // así que reindexamos a 0..n-1 por si quedó un "hueco" tras borrar una.
    return array_values(load_json_file(HOME_HERO_JSON_PATH, []));
}

function save_home_hero(array $entries): bool
{
    return save_json_file(HOME_HERO_JSON_PATH, array_values($entries));
}

function load_nosotros(): array
{
    return load_json_file(NOSOTROS_JSON_PATH, [
        'manifestoHeadline' => '',
        'manifestoParagraphs' => [],
        'aboutLabel' => '',
        'aboutParagraphs' => [],
        'clientsTitle' => 'ALIADOS',
        'clientLogos' => [],
    ]);
}

function save_nosotros(array $data): bool
{
    return save_json_file(NOSOTROS_JSON_PATH, $data);
}

function slugify(string $text): string
{
    $text = trim($text);
    // Transliterar acentos comunes en español
    $map = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ñ' => 'n', 'ü' => 'u', 'Ü' => 'u'
    ];
    $text = strtr($text, $map);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text === '' ? 'proyecto-' . substr(md5((string) microtime(true)), 0, 6) : $text;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Guarda un archivo subido en imagenes/<slug>/ con nombre seguro y genera su
 * thumbnail (800px de ancho, JPEG 78%) en imagenes/<slug>/thumbs/, igual que
 * scripts/generate-thumbs.js para que ambos caminos sean consistentes.
 *
 * @return array{path:string,thumb:string}|array{error:string}
 */
function handle_image_upload(array $file, string $slug, ?string $forcedName = null): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir el archivo (código ' . ($file['error'] ?? '?') . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['error' => 'El archivo supera el límite de ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . 'MB.'];
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        return ['error' => 'Tipo de archivo no permitido. Usa JPG, PNG o WEBP.'];
    }

    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '', $slug);
    if ($slug === '') {
        return ['error' => 'Carpeta de proyecto inválida.'];
    }

    $targetDir = IMAGENES_PATH . '/' . $slug;
    $thumbDir = $targetDir . '/thumbs';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['error' => 'No se pudo crear la carpeta del proyecto.'];
    }
    if (!is_dir($thumbDir) && !mkdir($thumbDir, 0755, true)) {
        return ['error' => 'No se pudo crear la carpeta de thumbnails.'];
    }

    $ext = $allowedMime[$mime];

    if ($forcedName !== null) {
        // Caso portada/logo: nombre fijo, se sobreescribe a propósito (y su thumb).
        $baseName = preg_replace('/[^a-zA-Z0-9_\-]/', '', $forcedName);
        $fileName = $baseName . '.' . $ext;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $otherExt) {
            if ($otherExt !== $ext) {
                @unlink($targetDir . '/' . $baseName . '.' . $otherExt);
            }
        }
    } else {
        // Nombre de archivo seguro: quitamos acentos/espacios y evitamos colisiones.
        $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
        $baseName = slugify($originalName);
        $fileName = $baseName . '.' . $ext;
        $counter = 1;
        while (file_exists($targetDir . '/' . $fileName)) {
            $fileName = $baseName . '-' . $counter . '.' . $ext;
            $counter++;
        }
    }

    $destPath = $targetDir . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['error' => 'No se pudo guardar el archivo en el servidor.'];
    }

    $thumbFileName = preg_replace('/\.[^.]+$/', '.jpg', $fileName);
    $thumbPath = $thumbDir . '/' . $thumbFileName;
    $thumbOk = generate_thumbnail($destPath, $thumbPath, $mime, THUMB_WIDTH, THUMB_QUALITY);

    // La portada también alimenta el hero de la página de detalle del proyecto
    // (secciones/proyecto/proyecto.js espera thumbs/portada-hero.jpg), que necesita
    // más resolución que el thumbnail de 800px del grid.
    if ($forcedName === 'portada') {
        generate_thumbnail($destPath, $thumbDir . '/portada-hero.jpg', $mime, HERO_WIDTH, HERO_QUALITY);
    }

    return [
        'path' => "imagenes/{$slug}/{$fileName}",
        'thumb' => $thumbOk ? "imagenes/{$slug}/thumbs/{$thumbFileName}" : null,
    ];
}

function generate_thumbnail(string $srcPath, string $destPath, string $mime, int $width = THUMB_WIDTH, int $quality = THUMB_QUALITY): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($srcPath),
        'image/png' => @imagecreatefrompng($srcPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
        default => false,
    };

    if (!$src) {
        return false;
    }

    $srcWidth = imagesx($src);
    $srcHeight = imagesy($src);

    if ($srcWidth <= $width) {
        // La imagen ya es más chica que el tamaño objetivo: solo copiar tal cual a JPEG.
        $thumb = $src;
    } else {
        $ratio = $width / $srcWidth;
        $destWidth = $width;
        $destHeight = (int) round($srcHeight * $ratio);

        $thumb = imagecreatetruecolor($destWidth, $destHeight);
        // Fondo blanco por si la fuente tiene transparencia (PNG) y se exporta a JPEG.
        $white = imagecolorallocate($thumb, 255, 255, 255);
        imagefill($thumb, 0, 0, $white);
        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $destWidth, $destHeight, $srcWidth, $srcHeight);
    }

    $ok = imagejpeg($thumb, $destPath, $quality);

    if ($thumb !== $src) {
        imagedestroy($thumb);
    }
    imagedestroy($src);

    return $ok;
}

/**
 * Sube la imagen de un slot del hero de inicio (poster de fondo o logo de
 * marca). Vive en imagenes/hero/<slug>/ — una carpeta independiente de los
 * proyectos del portafolio, porque el hero puede mostrar marcas/ramas que ni
 * siquiera tengan un proyecto en el portafolio (ej. una rama nueva).
 *
 * @return array{path:string}|array{error:string}
 */
function handle_hero_image_upload(array $file, string $slug, string $kind): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir el archivo (código ' . ($file['error'] ?? '?') . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['error' => 'El archivo supera el límite de ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . 'MB.'];
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        return ['error' => 'Tipo de archivo no permitido. Usa JPG, PNG o WEBP.'];
    }

    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '', $slug);
    if ($slug === '' || !in_array($kind, ['poster', 'logo'], true)) {
        return ['error' => 'Datos inválidos.'];
    }

    $targetDir = IMAGENES_PATH . '/hero/' . $slug;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['error' => 'No se pudo crear la carpeta del hero.'];
    }

    if ($kind === 'poster') {
        // El poster es la imagen de fondo a pantalla completa antes de que cargue
        // el video — siempre se guarda como JPEG comprimido, no necesita transparencia.
        $destPath = $targetDir . '/poster.jpg';
        $ok = generate_thumbnail($file['tmp_name'], $destPath, $mime, HERO_WIDTH, HERO_QUALITY);
        if (!$ok) {
            return ['error' => 'No se pudo procesar la imagen (¿está instalada la extensión GD?).'];
        }
        return ['path' => "imagenes/hero/{$slug}/poster.jpg"];
    }

    // El logo sí puede necesitar transparencia (PNG), así que se guarda tal cual,
    // solo renombrado de forma segura y predecible.
    $ext = $allowedMime[$mime];
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $otherExt) {
        if ($otherExt !== $ext) {
            @unlink($targetDir . '/logo.' . $otherExt);
        }
    }
    $destPath = $targetDir . '/logo.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['error' => 'No se pudo guardar el archivo en el servidor.'];
    }

    return ['path' => "imagenes/hero/{$slug}/logo.{$ext}"];
}

/**
 * Sube un logo de aliado (sección "Nosotros") a imagenes/nosotros/. Se guarda
 * tal cual (sin recomprimir) para preservar la transparencia de los PNG, con un
 * nombre único basado en el original.
 *
 * @return array{path:string}|array{error:string}
 */
function handle_nosotros_logo_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir el archivo (código ' . ($file['error'] ?? '?') . ').'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['error' => 'El archivo supera el límite de ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . 'MB.'];
    }

    $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        return ['error' => 'Tipo de archivo no permitido. Usa JPG, PNG o WEBP.'];
    }

    $targetDir = IMAGENES_PATH . '/nosotros';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['error' => 'No se pudo crear la carpeta de logos.'];
    }

    $ext = $allowedMime[$mime];
    $baseName = slugify(pathinfo($file['name'], PATHINFO_FILENAME));
    $fileName = $baseName . '.' . $ext;
    $counter = 1;
    while (file_exists($targetDir . '/' . $fileName)) {
        $fileName = $baseName . '-' . $counter . '.' . $ext;
        $counter++;
    }

    $destPath = $targetDir . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['error' => 'No se pudo guardar el archivo en el servidor.'];
    }

    return ['path' => "imagenes/nosotros/{$fileName}"];
}

/**
 * Borra un archivo de imagen del proyecto (original + su thumbnail si existe).
 * Solo permite borrar dentro de imagenes/ para evitar path traversal.
 */
function delete_project_image(string $relativePath): bool
{
    $relativePath = ltrim($relativePath, '/');
    if (!str_starts_with($relativePath, 'imagenes/') || str_contains($relativePath, '..')) {
        return false;
    }

    $fullPath = SITE_ROOT . '/' . $relativePath;
    $deletedAny = false;

    if (is_file($fullPath)) {
        $deletedAny = unlink($fullPath) || $deletedAny;
    }

    // Intentar borrar también el thumbnail correspondiente, si existe.
    $dir = dirname($fullPath);
    $base = pathinfo($fullPath, PATHINFO_FILENAME);
    $thumbPath = $dir . '/thumbs/' . $base . '.jpg';
    if (is_file($thumbPath)) {
        unlink($thumbPath);
    }

    return $deletedAny;
}

/**
 * IP del visitante, para el rate-limit de login. Nota: si en el futuro el
 * sitio se pone detrás de un proxy/CDN (Cloudflare, etc.), REMOTE_ADDR
 * dejaría de ser la IP real del visitante y habría que leer la cabecera
 * que ese proxy agregue (ej. CF-Connecting-IP) en vez de esta.
 */
function get_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * Rate-limit de intentos de login, persistido en archivo (no en sesión) para
 * que no se pueda burlar simplemente descartando la cookie de sesión entre
 * intentos. Usa flock para evitar condiciones de carrera entre requests
 * concurrentes del mismo o distintos visitantes.
 *
 * @return array{allowed:bool, retryAfterSeconds:int}
 */
function check_login_rate_limit(string $ip): array
{
    $data = read_login_attempts();
    $entry = $data[$ip] ?? null;

    if ($entry && $entry['lockedUntil'] > time()) {
        return ['allowed' => false, 'retryAfterSeconds' => $entry['lockedUntil'] - time()];
    }

    return ['allowed' => true, 'retryAfterSeconds' => 0];
}

function record_failed_login(string $ip): void
{
    $fp = fopen(LOGIN_ATTEMPTS_PATH, 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) {
        if ($fp) fclose($fp);
        return;
    }

    $data = read_login_attempts_locked($fp);
    $now = time();
    $entry = $data[$ip] ?? ['count' => 0, 'lockedUntil' => 0, 'lastAttempt' => $now];

    $entry['count']++;
    $entry['lastAttempt'] = $now;
    if ($entry['count'] >= LOGIN_MAX_ATTEMPTS) {
        $entry['lockedUntil'] = $now + LOGIN_LOCKOUT_SECONDS;
        $entry['count'] = 0;
    }
    $data[$ip] = $entry;

    write_login_attempts_locked($fp, prune_login_attempts($data, $now));
}

function clear_login_attempts(string $ip): void
{
    $fp = fopen(LOGIN_ATTEMPTS_PATH, 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) {
        if ($fp) fclose($fp);
        return;
    }

    $data = read_login_attempts_locked($fp);
    unset($data[$ip]);
    write_login_attempts_locked($fp, $data);
}

function read_login_attempts(): array
{
    if (!file_exists(LOGIN_ATTEMPTS_PATH)) {
        return [];
    }
    $raw = file_get_contents(LOGIN_ATTEMPTS_PATH);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function read_login_attempts_locked($fp): array
{
    rewind($fp);
    $raw = stream_get_contents($fp);
    $data = json_decode((string) $raw, true);
    return is_array($data) ? $data : [];
}

function write_login_attempts_locked($fp, array $data): void
{
    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

// Quita entradas de visitantes que no han fallado un login en 24h, para que
// el archivo no crezca sin límite con el paso del tiempo.
function prune_login_attempts(array $data, int $now): array
{
    return array_filter($data, fn($entry) => ($now - $entry['lastAttempt']) < 86400);
}
