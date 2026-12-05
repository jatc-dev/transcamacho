<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Controllers\AuthController;
use App\Controllers\ContratoController;
use App\Controllers\VehiculoController;
use App\Controllers\ConductorController;
use App\Controllers\UsuarioController;
use App\Controllers\FuecController;
use App\Controllers\FuecDownloadController;
use App\Controllers\PanelController;
use App\Controllers\PublicFuecController;

$config = require __DIR__ . '/../config/database.php';

// Readiness probe checks the critical database dependency without starting a session.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($path === '/health' && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        Database::connection()->query('SELECT 1');
        echo json_encode(['status' => 'ok']);
    } catch (\Throwable $e) {
        error_log('[health] database check failed (' . get_class($e) . ')');
        http_response_code(503);
        echo json_encode(['status' => 'unavailable']);
    }
    exit;
}

// Start a session only for application routes.
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (getenv('APP_ENV') === 'production') {
    ini_set('session.cookie_secure', '1');
}
session_start();

// Página de inicio pública (no necesita base de datos)
if ($path === '/' || $path === '/inicio') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/home.html');
    exit;
}
date_default_timezone_set($config['app']['timezone'] ?? 'America/Bogota');

// Verificar conexión a la base de datos
try {
    Database::connection();
} catch (\PDOException $e) {
    error_log('[DB] ' . $e->getMessage());
    http_response_code(500);
    echo 'Error de conexión a la base de datos.';
    if (!empty($config['app']['debug'])) {
        echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    exit;
}

// Enrutador simple
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Quitar trailing slash excepto en raíz
if ($uri !== '/' && substr($uri, -1) === '/') {
    $uri = rtrim($uri, '/');
}

$routes = [
    'GET' => [
        '/panel' => [PanelController::class, 'index'],
        '/consultar' => [PublicFuecController::class, 'consult'],
        '/login' => [AuthController::class, 'login'],

        // Contratos
        '/contratos' => [ContratoController::class, 'list'],
        '/contratos/crear' => [ContratoController::class, 'create'],

        // Vehículos
        '/vehiculos' => [VehiculoController::class, 'list'],
        '/vehiculos/crear' => [VehiculoController::class, 'create'],
        '/vehiculos/buscar' => [VehiculoController::class, 'search'],

        // Conductores
        '/conductores' => [ConductorController::class, 'list'],
        '/conductores/crear' => [ConductorController::class, 'create'],
        '/conductores/buscar' => [ConductorController::class, 'search'],

        // Usuarios (solo administradores)
        '/usuarios' => [UsuarioController::class, 'list'],
        '/usuarios/crear' => [UsuarioController::class, 'create'],

        // FUEC
        '/fuec' => [FuecController::class, 'list'],
        '/fuec/crear' => [FuecController::class, 'create'],
        '/fuec/buscar' => [FuecDownloadController::class, 'search'],
    ],
    'POST' => [
        '/login' => [AuthController::class, 'authenticate'],
        '/logout' => [AuthController::class, 'logout'],
        '/contratos' => [ContratoController::class, 'store'],
        '/vehiculos' => [VehiculoController::class, 'store'],
        '/conductores' => [ConductorController::class, 'store'],
        '/usuarios' => [UsuarioController::class, 'store'],
        '/fuec' => [FuecController::class, 'store'],
    ],
];

// Manejar rutas con parámetros (ID en la URL)
$handler = null;
$routeParams = [];

if (isset($routes[$method][$uri])) {
    $handler = $routes[$method][$uri];
} elseif (preg_match('#^/contratos/(\d+)/editar$#', $uri, $m) && $method === 'GET') {
    $handler = [ContratoController::class, 'edit'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/contratos/(\d+)/actualizar$#', $uri, $m) && $method === 'POST') {
    $handler = [ContratoController::class, 'update'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/contratos/(\d+)/eliminar$#', $uri, $m) && $method === 'POST') {
    $handler = [ContratoController::class, 'delete'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/vehiculos/(\d+)/editar$#', $uri, $m) && $method === 'GET') {
    $handler = [VehiculoController::class, 'edit'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/vehiculos/(\d+)/actualizar$#', $uri, $m) && $method === 'POST') {
    $handler = [VehiculoController::class, 'update'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/vehiculos/(\d+)/eliminar$#', $uri, $m) && $method === 'POST') {
    $handler = [VehiculoController::class, 'delete'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/conductores/(\d+)/editar$#', $uri, $m) && $method === 'GET') {
    $handler = [ConductorController::class, 'edit'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/conductores/(\d+)/actualizar$#', $uri, $m) && $method === 'POST') {
    $handler = [ConductorController::class, 'update'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/conductores/(\d+)/eliminar$#', $uri, $m) && $method === 'POST') {
    $handler = [ConductorController::class, 'delete'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/usuarios/(\d+)/editar$#', $uri, $m) && $method === 'GET') {
    $handler = [UsuarioController::class, 'edit'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/usuarios/(\d+)/actualizar$#', $uri, $m) && $method === 'POST') {
    $handler = [UsuarioController::class, 'update'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/usuarios/(\d+)/eliminar$#', $uri, $m) && $method === 'POST') {
    $handler = [UsuarioController::class, 'delete'];
    $routeParams['id'] = (int) $m[1];
} elseif (preg_match('#^/fuec/(\d+)/pdf$#', $uri, $m) && $method === 'GET') {
    $handler = [PublicFuecController::class, 'pdf'];
    $routeParams['numfuec'] = $m[1];
} elseif (preg_match('#^/fuec/(\d+)$#', $uri, $m) && $method === 'GET') {
    $handler = [FuecDownloadController::class, 'view'];
    $routeParams['numfuec'] = $m[1];
}

if ($handler === null) {
    http_response_code(404);
    echo '<h1>404 - Ruta no encontrada</h1><p><a href="/">Volver al inicio</a></p>';
    exit;
}

// Instanciar controlador y ejecutar acción
$controllerClass = $handler[0];
$action = $handler[1];
$controller = new $controllerClass();

if (!method_exists($controller, $action)) {
    http_response_code(500);
    echo 'Acción no encontrada en el controlador.';
    exit;
}

if (!empty($routeParams)) {
    $controller->$action(...array_values($routeParams));
} else {
    $controller->$action();
}
