<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102a4c">
    <title><?= htmlspecialchars($title ?? 'Plataforma FUEC · Transcamacho', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/favicon/favicon-32x32.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="/lib/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <link href="/css/portal.css" rel="stylesheet">
</head>
<body class="portal-body">
<a class="portal-skip-link" href="#main-content">Saltar al contenido</a>
<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static function (array $paths) use ($requestPath): string {
    foreach ($paths as $path) {
        if ($requestPath === $path || ($path !== '/' && str_starts_with($requestPath, rtrim($path, '/') . '/'))) {
            return ' is-active';
        }
    }
    return '';
};
?>
<header class="portal-header">
    <div class="portal-header__inner">
        <a class="portal-brand" href="<?= !empty($_SESSION['id_usuario']) ? '/panel' : '/' ?>" aria-label="Transcamacho FUEC, inicio">
            <img src="/img/logo.png" alt="Transcamacho S.A.S.">
            <span>Plataforma <strong>FUEC</strong></span>
        </a>
        <nav class="portal-nav" aria-label="Navegación principal">
            <?php if (!empty($_SESSION['id_usuario'])): ?>
                <a class="<?= $isActive(['/panel']) ?>" href="/panel"><i class="fa fa-th-large" aria-hidden="true"></i><span>Panel</span></a>
                <a class="<?= $isActive(['/contratos', '/contratos/crear']) ?>" href="/contratos"><i class="fa fa-file-text-o" aria-hidden="true"></i><span>Contratos</span></a>
                <a class="<?= $isActive(['/vehiculos', '/vehiculos/crear', '/vehiculos/buscar']) ?>" href="/vehiculos"><i class="fa fa-car" aria-hidden="true"></i><span>Vehículos</span></a>
                <a class="<?= $isActive(['/conductores', '/conductores/crear', '/conductores/buscar']) ?>" href="/conductores"><i class="fa fa-id-card-o" aria-hidden="true"></i><span>Conductores</span></a>
                <a class="<?= $isActive(['/fuec', '/fuec/crear', '/fuec/buscar']) ?>" href="/fuec"><i class="fa fa-file-pdf-o" aria-hidden="true"></i><span>FUEC</span></a>
                <?php if (($_SESSION['tipo_usuario'] ?? '') === 'Administrador'): ?>
                    <a class="<?= $isActive(['/usuarios', '/usuarios/crear']) ?>" href="/usuarios"><i class="fa fa-users" aria-hidden="true"></i><span>Usuarios</span></a>
                <?php endif; ?>
            <?php else: ?>
                <a class="<?= $isActive(['/']) ?>" href="/"><i class="fa fa-home" aria-hidden="true"></i><span>Inicio</span></a>
                <a class="<?= $isActive(['/consultar']) ?>" href="/consultar"><i class="fa fa-search" aria-hidden="true"></i><span>Consultar FUEC</span></a>
            <?php endif; ?>
        </nav>
        <div class="portal-account">
            <?php if (!empty($_SESSION['id_usuario'])): ?>
                <span class="portal-account__name"><span class="portal-account__avatar"><i class="fa fa-user" aria-hidden="true"></i></span><span><?= htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') ?></span></span>
                <form method="POST" action="/logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <button class="portal-logout" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="fa fa-sign-out" aria-hidden="true"></i></button>
                </form>
            <?php else: ?>
                <a class="portal-login" href="/login"><i class="fa fa-lock" aria-hidden="true"></i> Iniciar sesión</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="portal-main" id="main-content" tabindex="-1">
    <div class="container portal-container">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status">
                <?= htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </div>
</main>

<footer class="portal-footer">
    <div class="container portal-footer__inner">
        <span>© 2026 Transcamacho S.A.S.</span>
        <span>Gestión de Extractos de Contrato · Colombia</span>
        <a href="/consultar">Consulta pública de FUEC</a>
    </div>
</footer>

</body>
</html>
