<?php
$title = 'Nuevo FUEC';
$e = static fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$old = $old ?? [];

$options = static function (array $rows, string $idKey, callable $label, int $selected) use ($e): string {
    $html = '<option value="">-- Seleccione --</option>';
    foreach ($rows as $r) {
        $id = (int) $r[$idKey];
        $html .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $e($label($r)) . '</option>';
    }
    return $html;
};

$contratoLabel = fn($r) => $r['contratante'] . ' (NIT ' . $r['nitcontratante'] . ')';
$vehiculoLabel = fn($r) => $r['placa'] . ' - ' . $r['marca'] . ' - Int. ' . $r['numinterno'] . ' (TO vence ' . $r['vencetarjeta'] . ')';
$conductorLabel = fn($r) => $r['nombcond'] . ' - CC ' . $r['docucond'] . ' (lic. vence ' . $r['vigecond'] . ')';

$faltantes = [];
if (empty($contratos)) { $faltantes[] = '<a href="/contratos/crear">un contrato</a>'; }
if (empty($vehiculos)) { $faltantes[] = '<a href="/vehiculos/crear">un vehículo</a>'; }
if (empty($conductores)) { $faltantes[] = '<a href="/conductores/crear">un conductor</a>'; }

$content = '
<div class="row">
    <div class="col-md-10 col-md-offset-1">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-pdf-o"></i> Crear FUEC</h3>
            </div>
            <div class="panel-body">';

if (!empty($faltantes)) {
    $content .= '<div class="alert alert-warning">Antes de crear un FUEC debe registrar al menos ' . implode(', ', $faltantes) . '.</div>';
}

if (!empty($errors)) {
    $content .= '<div class="alert alert-danger"><ul>';
    foreach ($errors as $err) {
        $content .= '<li>' . $e($err) . '</li>';
    }
    $content .= '</ul></div>';
}

$content .= '
                <form method="POST" action="/fuec">
                    <input type="hidden" name="csrf_token" value="' . $e($csrf_token ?? '') . '">

                    <div class="form-group">
                        <label>Contrato <span class="text-danger">*</span></label>
                        <select class="form-control" name="idcontrato" required>' . $options($contratos ?? [], 'idcontrato', $contratoLabel, (int) ($old['idcontrato'] ?? 0)) . '</select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Origen <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="origen" value="' . $e($old['origen'] ?? '') . '" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Destino <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="destino" value="' . $e($old['destino'] ?? '') . '" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fecha inicial <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="fechainicial" value="' . $e($old['fechainicial'] ?? '') . '" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Fecha final <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="fechafinal" value="' . $e($old['fechafinal'] ?? '') . '" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Vehículo <span class="text-danger">*</span></label>
                        <select class="form-control" name="idvehi" required>' . $options($vehiculos ?? [], 'idvehi', $vehiculoLabel, (int) ($old['idvehi'] ?? 0)) . '</select>
                    </div>

                    <div class="row">';

foreach ([1, 2, 3] as $n) {
    $content .= '
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Conductor ' . $n . ($n === 1 ? ' <span class="text-danger">*</span>' : ' (opcional)') . '</label>
                                <select class="form-control" name="idcond' . $n . '"' . ($n === 1 ? ' required' : '') . '>' . $options($conductores ?? [], 'idcond', $conductorLabel, (int) ($old['idcond' . $n] ?? 0)) . '</select>
                            </div>
                        </div>';
}

$content .= '
                    </div>

                    <div class="form-group text-right">
                        <a href="/fuec" class="btn btn-default">Cancelar</a>
                        <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Generar FUEC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
';

include dirname(__DIR__) . '/layout.php';
