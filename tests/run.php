<?php
declare(strict_types=1);

require __DIR__ . '/../src/Validation/InputValidator.php';
require __DIR__ . '/../src/Security/LoginThrottle.php';
require __DIR__ . '/../vendor/autoload.php';

use App\Security\LoginThrottle;
use App\Validation\InputValidator;

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) {
        fwrite(STDERR, "FALLO: {$message}\n");
        exit(1);
    }
};

$qrMatrix = (new \chillerlan\QRCode\QRCode())
    ->addByteSegment('test')
    ->getQRMatrix()
    ->getBooleanMatrix();
$check(is_array($qrMatrix) && isset($qrMatrix[0]) && is_array($qrMatrix[0]), 'genera una matriz QR con la API de QRCode 6');
$check(is_bool($qrMatrix[0][0] ?? null), 'la matriz QR contiene módulos booleanos');

$fuecData = [
    'numfuec' => 1234, 'timestamp' => '2026-12-05 12:34:56', 'idcontrato' => 1,
    'contratante' => 'Prueba', 'nitcontratante' => '1234567', 'objetocontrato' => 'Transporte de prueba',
    'origen' => 'Bogotá', 'destino' => 'Medellín', 'fechainicial' => '2026-12-01', 'fechafinal' => '2026-12-06',
    'placa' => 'ABC123', 'modelo' => '2025', 'marca' => 'Marca', 'clase' => 'Bus', 'numinterno' => '1',
    'numtarjeta' => 'T-1', 'nombcond1' => 'Conductor de prueba', 'docucond1' => '123456',
    'licecond1' => '654321', 'vigecond1' => '2027-01-01', 'respcont' => 'Responsable',
    'docuresp' => '123456', 'teleresp' => '3000000000', 'direresp' => 'Dirección de prueba',
];
$companyData = [
    'prefijo_fuec' => 'TC', 'razon_social' => 'Transcamacho Pruebas', 'nit' => '900123456',
    'resolucion' => 'Resolución de prueba', 'direccion' => 'Calle 1', 'ciudad' => 'Bogotá',
    'telefono' => '3000000000', 'correo' => 'pruebas@example.com', 'web' => 'example.com',
];
$pdf = (new \App\Services\FuecPdf($fuecData, $companyData, 'https://example.com/fuec/1234'))->output('S');
$check(str_starts_with($pdf, '%PDF-'), 'genera el PDF con QR usando la API de QRCode 6');

$check(InputValidator::date('2024-02-29'), 'acepta fecha bisiesta válida');
$check(!InputValidator::date('2025-02-29'), 'rechaza día inexistente');
$check(!InputValidator::date('2026-13-01'), 'rechaza mes fuera de rango');
$check(!InputValidator::date('2026-2-01'), 'requiere formato ISO completo');
$check(InputValidator::date('', false), 'permite fecha vacía opcional');
$check(!InputValidator::date(''), 'rechaza fecha vacía obligatoria');
$check(InputValidator::digits('123456', 6, 15), 'acepta documento en rango');
$check(!InputValidator::digits('12A456', 6, 15), 'rechaza documento no numérico');
$check(InputValidator::text('José Camacho', 20), 'cuenta caracteres Unicode correctamente');
$check(!InputValidator::text('demasiado largo', 5), 'rechaza texto sobre el límite');
$check(InputValidator::email('persona@example.com'), 'acepta correo válido');
$check(!InputValidator::email('no-es-correo'), 'rechaza correo inválido');
$check(InputValidator::password('una frase larga y segura'), 'acepta contraseña larga');
$check(!InputValidator::password('corta'), 'rechaza contraseña corta');

$now = 1_800_000_000;
$state = [];
for ($attempt = 1; $attempt < LoginThrottle::MAX_ATTEMPTS; $attempt++) {
    $state = LoginThrottle::recordFailure($state, $now + $attempt);
    $check(!LoginThrottle::isLocked($state, $now + $attempt), 'no bloquea antes del máximo de intentos');
}
$state = LoginThrottle::recordFailure($state, $now + LoginThrottle::MAX_ATTEMPTS);
$check(LoginThrottle::isLocked($state, $now + LoginThrottle::MAX_ATTEMPTS), 'bloquea al alcanzar el máximo de intentos');
$check(LoginThrottle::secondsRemaining($state, $now + LoginThrottle::MAX_ATTEMPTS) === LoginThrottle::COOLDOWN_SECONDS, 'aplica el periodo de espera configurado');
$check(!LoginThrottle::isLocked($state, $now + LoginThrottle::MAX_ATTEMPTS + LoginThrottle::COOLDOWN_SECONDS), 'desbloquea al terminar la espera');

fwrite(STDOUT, "{$checks} comprobaciones pasaron.\n");
