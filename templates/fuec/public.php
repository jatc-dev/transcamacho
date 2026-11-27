<?php
$title = 'Consultar FUEC';
$e = static fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fecha = static function ($v) use ($e): string {
    $ts = $v ? strtotime((string) $v) : false;
    return $ts ? date('d/m/Y', $ts) : $e($v);
};

$content = '
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-search"></i> Consultar FUEC</h3>
            </div>
            <div class="panel-body">
                <p class="text-muted">Verifique la validez de un Formato Único de Extracto del Contrato emitido por Trans Camacho Tours S.A.S.</p>
                <form method="GET" action="/consultar" class="form-inline">
                    <div class="form-group">
                        <label for="numfuec">Número de FUEC:</label>
                        <input type="text" class="form-control" id="numfuec" name="numfuec" value="' . $e($numfuec ?? '') . '" pattern="[0-9]+" inputmode="numeric" placeholder="Ej: 0172" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Consultar</button>
                </form>';

if (!empty($error)) {
    $content .= '<div class="alert alert-danger" style="margin-top:15px">' . $e($error) . '</div>';
}

$content .= '
            </div>
        </div>';

if (!empty($fuec)) {
    $vigente = !empty($fuec['fechafinal']) && $fuec['fechafinal'] >= date('Y-m-d');
    $conductores = '';
    foreach ([1, 2, 3] as $n) {
        if (!empty($fuec["nombcond$n"])) {
            $conductores .= '<tr><td>' . $e($fuec["nombcond$n"]) . '</td><td>' . $e($fuec["docucond$n"]) . '</td><td>' . $fecha($fuec["vigecond$n"]) . '</td></tr>';
        }
    }

    $content .= '
        <div class="panel panel-' . ($vigente ? 'success' : 'warning') . '">
            <div class="panel-heading">
                <h3 class="panel-title">
                    FUEC No. ' . $e($numero_oficial) . '
                    <span class="label label-' . ($vigente ? 'success' : 'warning') . ' pull-right">' . ($vigente ? 'VIGENTE' : 'VENCIDO') . '</span>
                </h3>
            </div>
            <div class="panel-body">
                <table class="table table-condensed">
                    <tr><th style="width:35%">Contratante</th><td>' . $e($fuec['contratante']) . '</td></tr>
                    <tr><th>Origen - Destino</th><td>' . $e($fuec['origen']) . ' - ' . $e($fuec['destino']) . '</td></tr>
                    <tr><th>Vigencia</th><td>' . $fecha($fuec['fechainicial']) . ' al ' . $fecha($fuec['fechafinal']) . '</td></tr>
                    <tr><th>Vehículo</th><td>' . $e($fuec['placa']) . ' - ' . $e($fuec['marca']) . ' ' . $e($fuec['modelo']) . ' (' . $e($fuec['clase']) . ')</td></tr>
                    <tr><th>Número interno / Tarjeta de operación</th><td>' . $e($fuec['numinterno']) . ' / ' . $e($fuec['numtarjeta']) . '</td></tr>
                </table>
                <h5><strong>Conductores</strong></h5>
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Nombre</th><th>Cédula</th><th>Vigencia licencia</th></tr></thead>
                    <tbody>' . $conductores . '</tbody>
                </table>
                <div class="text-right">
                    <a href="/fuec/' . (int) $fuec['numfuec'] . '/pdf" target="_blank" class="btn btn-danger"><i class="fa fa-file-pdf-o"></i> Ver / Descargar PDF</a>
                </div>
            </div>
        </div>';
}

$content .= '
        <p class="text-center"><a href="/">&larr; Volver al inicio</a></p>
    </div>
</div>';

include dirname(__DIR__) . '/layout.php';
