<?php
declare(strict_types=1);

require __DIR__ . '/../src/Validation/InputValidator.php';
require __DIR__ . '/../src/Security/LoginThrottle.php';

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
