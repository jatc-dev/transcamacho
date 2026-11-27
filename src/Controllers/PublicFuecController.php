<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Fuec;
use App\Services\FuecPdf;

/**
 * Consulta pública del FUEC (como fuecpublic.php del sistema anterior).
 * Es el destino del código QR impreso en el PDF, para que la autoridad de
 * tránsito pueda verificar el extracto sin iniciar sesión.
 */
class PublicFuecController extends Controller
{
    public function consult(): void
    {
        $numfuec = trim((string) ($_GET['numfuec'] ?? ''));
        $fuec = null;
        $error = null;

        if ($numfuec !== '') {
            if (!ctype_digit($numfuec) || strlen($numfuec) > 9) {
                $error = 'Ingrese un número de FUEC válido.';
            } else {
                $fuec = (new Fuec())->findByNumFuec((string) (int) $numfuec);
                if ($fuec === null) {
                    $error = 'El FUEC solicitado no se encuentra en la base de datos.';
                }
            }
        }

        $config = require __DIR__ . '/../../config/database.php';

        echo $this->render('fuec/public', [
            'numfuec' => $numfuec,
            'fuec' => $fuec,
            'error' => $error,
            'numero_oficial' => $fuec ? FuecPdf::officialNumber($fuec, $config['empresa']['prefijo_fuec']) : null,
        ]);
    }

    public function pdf(string $numfuec): void
    {
        $fuec = strlen($numfuec) <= 9 ? (new Fuec())->findByNumFuec((string) (int) $numfuec) : null;
        if ($fuec === null) {
            http_response_code(404);
            echo $this->render('fuec/error', ['message' => 'El FUEC solicitado no se encuentra.']);
            return;
        }

        $config = require __DIR__ . '/../../config/database.php';
        $verifyUrl = rtrim($config['app']['url'], '/') . '/consultar?numfuec=' . (int) $fuec['numfuec'];

        $pdf = new FuecPdf($fuec, $config['empresa'], $verifyUrl);
        // 'I' = mostrar en el navegador (con opción de descargar)
        $pdf->output('I');
        exit;
    }
}
