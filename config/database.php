<?php
declare(strict_types=1);

/**
 * Lee una variable de entorno. getenv() devuelve false (no null) cuando no existe,
 * por eso no sirve encadenarlo con ?? para dar un valor por defecto.
 */
$env = static function (string $key, string $default = ''): string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    return ($value === false || $value === null || $value === '') ? $default : (string) $value;
};

return [
    'app' => [
        'name' => 'Transcamacho FUEC',
        'env' => $env('APP_ENV', 'production'),
        'debug' => filter_var($env('APP_DEBUG', '0'), FILTER_VALIDATE_BOOLEAN),
        'url' => $env('APP_URL', 'https://transcamacho.onrender.com'),
        'timezone' => 'America/Bogota',
    ],
    'database' => [
        'driver' => 'pgsql',
        'host' => $env('DB_HOST'),
        'port' => $env('DB_PORT', '5432'),
        'database' => $env('DB_NAME'),
        'username' => $env('DB_USER'),
        'password' => $env('DB_PASSWORD'),
        'sslmode' => $env('DB_SSLMODE', 'require'),
        'url' => $env('DATABASE_URL'),
        'charset' => 'utf8',
    ],
    // Datos que aparecen en el FUEC oficial (tomados del sistema anterior)
    'empresa' => [
        'razon_social' => 'TRANS CAMACHO TOURS S.A.S.',
        'nit' => '901.363.632-0',
        'resolucion' => '20203040012045',
        'direccion' => 'CRA 79F No 51A-12 S BQ1 IN3 AP203',
        'ciudad' => 'BOGOTA D.C. - COLOMBIA',
        'telefono' => '3125780760',
        'correo' => 'transcamachotours@outlook.com',
        'web' => 'www.transcamacho.com',
        'prefijo_fuec' => '208204520',
    ],
    'session' => [
        'lifetime' => 3600,
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ],
];
