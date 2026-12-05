<?php
declare(strict_types=1);

namespace App\Services;

use chillerlan\QRCode\QRCode;
use FPDF;

/**
 * Genera el PDF oficial del FUEC (Resolución 6652 de 2019), portado del
 * generador del sistema anterior (genpdfqr.php). El QR apunta a la consulta
 * pública del FUEC para su verificación.
 */
class FuecPdf
{
    private const IMG = __DIR__ . '/../../resources/fuec/';

    private FPDF $pdf;

    public function __construct(private array $fuec, private array $empresa, private string $verifyUrl)
    {
        $this->pdf = new FPDF('P', 'mm', 'A4');
    }

    /** Número oficial: prefijo + año de expedición + contrato + consecutivo. */
    public static function officialNumber(array $fuec, string $prefijo): string
    {
        $anio = substr((string) ($fuec['timestamp'] ?? $fuec['created_at'] ?? date('Y')), 0, 4);
        return $prefijo . $anio
            . str_pad((string) ($fuec['idcontrato'] ?? ''), 3, '0', STR_PAD_LEFT)
            . str_pad((string) ($fuec['numfuec'] ?? ''), 4, '0', STR_PAD_LEFT);
    }

    public function output(string $dest = 'I'): string
    {
        $f = $this->fuec;
        $e = $this->empresa;
        $pdf = $this->pdf;

        $pdf->SetMargins(15, 15);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->Rect(10, 10, 190, 270);

        $pdf->Cell(185, 20, '', 0, 1);
        $pdf->Image(self::IMG . 'head.jpg', 16, 16, 180);
        $pdf->Image(self::IMG . 'marca.jpg', 35, 75, 140);
        $pdf->Ln(5);

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(180, 4, $this->t('FORMATO ÚNICO DE EXTRACTO DEL CONTRATO'), 0, 1, 'C');
        $pdf->Cell(180, 4, $this->t('DEL SERVICIO PÚBLICO DE TRANSPORTE TERRESTRE AUTOMOTOR ESPECIAL'), 0, 1, 'C');
        $pdf->Cell(180, 4, 'No. ' . self::officialNumber($f, $e['prefijo_fuec']), 0, 1, 'C');
        $pdf->Ln(4);

        $this->field('RAZÓN SOCIAL DE LA EMPRESA', '', 4);
        $this->field('DE TRANSPORTE ESPECIAL:', $e['razon_social'], 4);
        $this->field('NIT:', $e['nit']);
        $this->field('CONTRATO No:', (string) $f['idcontrato']);
        $this->field('CONTRATANTE:', (string) $f['contratante']);
        $this->field('NIT/CC:', (string) $f['nitcontratante']);

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(60, 6, $this->t('OBJETO CONTRATO:'), 0, 0);
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(120, 4, $this->t((string) $f['objetocontrato']), 0, 'L');

        $pdf->SetXY(15, 104);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(60, 8, $this->t('ORIGEN - DESTINO:'), 0, 0);
        $pdf->SetXY(75, 104);
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(120, 4, $this->t($f['origen'] . ' - ' . $f['destino'] . ' - ' . $f['origen']), 0, 'L');

        $pdf->SetXY(15, 112);
        $this->field('CONVENIO DE COLABORACIÓN:', (string) ($f['emprvehi'] ?? ''), 8);

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(180, 6, $this->t('VIGENCIA DEL CONTRATO'), 1, 1, 'C');
        $pdf->Cell(45, 6, 'FECHA INICIAL', 1, 0);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(45, 6, $this->date($f['fechainicial']), 1, 0, 'C');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(45, 6, 'FECHA VENCIMIENTO', 1, 0);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(45, 6, $this->date($f['fechafinal']), 1, 1, 'C');
        $pdf->Ln(1);

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(180, 6, $this->t('CARACTERÍSTICAS DEL VEHÍCULO'), 1, 1, 'C');
        foreach (['PLACA', 'MODELO', 'MARCA', 'CLASE'] as $i => $h) {
            $pdf->Cell(45, 6, $h, 1, $i === 3 ? 1 : 0, 'C');
        }
        $pdf->SetFont('Arial', '', 9);
        foreach (['placa', 'modelo', 'marca', 'clase'] as $i => $k) {
            $pdf->Cell(45, 6, $this->t((string) $f[$k]), 1, $i === 3 ? 1 : 0, 'C');
        }
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(90, 6, $this->t('NÚMERO INTERNO'), 1, 0, 'C');
        $pdf->Cell(90, 6, $this->t('TARJETA DE OPERACIÓN'), 1, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(90, 6, $this->t((string) $f['numinterno']), 1, 0, 'C');
        $pdf->Cell(90, 6, $this->t((string) $f['numtarjeta']), 1, 1, 'C');

        // Conductores
        $this->tableHeader(164, ['NOMBRES Y APELLIDOS', 'CÉDULA', 'LICENCIA', 'VIGENCIA']);
        foreach ([1, 2, 3] as $n) {
            $y = 170 + ($n - 1) * 12;
            $this->personRow($y, "DATOS DEL CONDUCTOR $n", [
                (string) ($f["nombcond$n"] ?? ''),
                (string) ($f["docucond$n"] ?? ''),
                (string) ($f["licecond$n"] ?? ''),
                $this->date($f["vigecond$n"] ?? null),
            ]);
        }

        // Responsable del contratante
        $this->tableHeader(206, ['NOMBRES Y APELLIDOS', 'CÉDULA', 'TELÉFONO', 'DIRECCIÓN']);
        $this->personRow(212, 'RESPONSABLE DEL CONTRATANTE', [
            (string) $f['respcont'],
            (string) $f['docuresp'],
            (string) $f['teleresp'],
            (string) $f['direresp'],
        ], true);

        // Pie: datos de la empresa, QR y firma
        $pdf->SetXY(15, 225);
        $pdf->Cell(65, 45, '', 1);
        $lines = [
            ['B', $e['razon_social']],
            ['', 'NIT ' . $e['nit']],
            ['', 'RESOLUCIÓN MINTRANSPORTE'],
            ['', $e['resolucion']],
            ['', $e['direccion']],
            ['', $e['ciudad']],
            ['', 'TELÉFONO: ' . $e['telefono']],
            ['', $e['correo']],
        ];
        foreach ($lines as $i => [$style, $text]) {
            $pdf->SetFont('Arial', $style, 8);
            $pdf->SetXY(15, 228 + $i * 4);
            $pdf->Cell(65, 4, $this->t($text), 0, 0, 'C');
        }
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(6, 69, 173);
        $pdf->SetXY(15, 262);
        $pdf->Cell(65, 4, $e['web'], 0, 0, 'C', false, 'https://' . $e['web']);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->SetXY(80, 225);
        $pdf->Cell(45, 45, '', 1);
        $this->qr($this->verifyUrl, 82, 227, 41);

        $pdf->SetXY(125, 225);
        $pdf->Cell(70, 45, '', 1);
        $pdf->Image(self::IMG . 'sign.jpg', 140, 227, 40);
        $pdf->SetFont('Arial', '', 7);
        $pdf->Text(134, 244, $this->t('Firmado digitalmente - ' . self::localTime($f['timestamp'] ?? null)));
        $pdf->SetFont('Arial', '', 9);
        $pdf->Text(132, 245, '______________________________');
        $pdf->Text(142, 250, 'Representante Legal');
        $pdf->Text(136, 254, $this->t($e['razon_social']));
        $pdf->SetFont('Arial', '', 7);
        $pdf->Text(130, 265, $this->t('Firma digital según resolución 6652 de 2019 Art. 8.'));
        $pdf->Text(134, 268, 'Ley 527 de 1999 - Decreto 1074 de 2015.');
        $pdf->Text(15, 278, $this->t('Formato de acuerdo a lo establecido en la resolución 6652 de 2019.'));

        $name = 'FUEC' . str_pad((string) $f['numfuec'], 4, '0', STR_PAD_LEFT) . '.pdf';
        return (string) $pdf->Output($dest, $name);
    }

    private function field(string $label, string $value, int $h = 6): void
    {
        $this->pdf->SetFont('Arial', 'B', 9);
        $this->pdf->Cell(60, $h, $this->t($label), 0, 0);
        $this->pdf->SetFont('Arial', '', 9);
        $this->pdf->Cell(120, $h, $this->t($value), 0, 1);
    }

    private function tableHeader(float $y, array $cols): void
    {
        $this->pdf->SetXY(15, $y);
        $this->pdf->SetFont('Arial', 'B', 9);
        $this->pdf->Cell(40, 6, '', 1, 0, 'C');
        $this->pdf->Cell(50, 6, $this->t($cols[0]), 1, 0, 'C');
        $this->pdf->Cell(30, 6, $this->t($cols[1]), 1, 0, 'C');
        $this->pdf->Cell(30, 6, $this->t($cols[2]), 1, 0, 'C');
        $this->pdf->Cell(30, 6, $this->t($cols[3]), 1, 1, 'C');
    }

    private function personRow(float $y, string $label, array $vals, bool $lastMulti = false): void
    {
        $pdf = $this->pdf;
        $pdf->SetXY(15, $y);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->MultiCell(40, 6, $this->t($label), 1, 'L');

        $pdf->SetFont('Arial', '', 8);
        $this->boxed(55, $y, 50, $vals[0]);
        $this->boxed(105, $y, 30, $vals[1]);
        $this->boxed(135, $y, 30, $vals[2]);
        $this->boxed(165, $y, 30, $vals[3], $lastMulti);
    }

    /** Celda de 12 mm de alto; el texto largo se reparte en dos líneas. */
    private function boxed(float $x, float $y, float $w, string $text, bool $multi = true): void
    {
        $pdf = $this->pdf;
        $pdf->Rect($x, $y, $w, 12);
        $text = $this->t($text);
        if ($multi && $pdf->GetStringWidth($text) > $w - 2) {
            $pdf->SetXY($x, $y);
            $pdf->MultiCell($w, 4, $text, 0, 'C');
        } else {
            $pdf->SetXY($x, $y);
            $pdf->Cell($w, 12, $text, 0, 0, 'C');
        }
    }

    private function qr(string $data, float $x, float $y, float $size): void
    {
        $matrix = (new QRCode())->addByteSegment($data)->getQRMatrix()->getBooleanMatrix();
        $n = count($matrix);
        $cell = $size / $n;
        $this->pdf->SetFillColor(0, 0, 0);
        foreach ($matrix as $row => $cols) {
            foreach ($cols as $col => $dark) {
                if ($dark) {
                    $this->pdf->Rect($x + $col * $cell, $y + $row * $cell, $cell, $cell, 'F');
                }
            }
        }
        $this->pdf->SetFillColor(255, 255, 255);
    }

    /** La base guarda NOW() en UTC; se muestra en hora de Colombia. */
    public static function localTime(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            $dt = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
            return $dt->setTimezone(new \DateTimeZone('America/Bogota'))->format('Y-m-d H:i:s');
        } catch (\Exception) {
            return substr($value, 0, 19);
        }
    }

    private function date(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = strtotime($value);
        return $ts === false ? $value : date('d/m/Y', $ts);
    }

    /** FPDF usa ISO-8859-1. */
    private function t(string $s): string
    {
        return (string) mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
    }
}
