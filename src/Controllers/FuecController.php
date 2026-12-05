<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Conductor;
use App\Models\Contrato;
use App\Models\Fuec;
use App\Models\Vehiculo;

class FuecController extends Controller
{
    public function list(): void
    {
        $this->requireAuth();

        $contratante = trim((string) ($this->input('contratante') ?? ''));
        $fuecModel = new Fuec();

        $registros = $contratante !== ''
            ? $fuecModel->listByContratante($contratante, 50)
            : $fuecModel->all(50, 0);

        echo $this->render('fuec/list', [
            'registros' => $registros,
            'contratante' => $contratante,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        echo $this->render('fuec/create', $this->formData());
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->requireCsrf('fuec/error');

        $old = [
            'idcontrato' => (int) ($this->input('idcontrato') ?? 0),
            'idvehi' => (int) ($this->input('idvehi') ?? 0),
            'idcond1' => (int) ($this->input('idcond1') ?? 0),
            'idcond2' => (int) ($this->input('idcond2') ?? 0),
            'idcond3' => (int) ($this->input('idcond3') ?? 0),
            'origen' => trim((string) ($this->input('origen') ?? '')),
            'destino' => trim((string) ($this->input('destino') ?? '')),
            'fechainicial' => trim((string) ($this->input('fechainicial') ?? '')),
            'fechafinal' => trim((string) ($this->input('fechafinal') ?? '')),
        ];

        $contrato = $old['idcontrato'] > 0 ? (new Contrato())->find($old['idcontrato']) : null;
        $vehiculo = $old['idvehi'] > 0 ? (new Vehiculo())->find($old['idvehi']) : null;

        $conductorModel = new Conductor();
        $conductores = [];
        foreach (['idcond1', 'idcond2', 'idcond3'] as $key) {
            if ($old[$key] > 0 && !isset($conductores[$old[$key]])) {
                $c = $conductorModel->find($old[$key]);
                if ($c !== null) {
                    $conductores[$old[$key]] = $c;
                }
            }
        }
        $conductores = array_values($conductores);

        $errors = [];
        if ($contrato === null) { $errors[] = 'Seleccione un contrato válido'; }
        if ($vehiculo === null) { $errors[] = 'Seleccione un vehículo válido'; }
        if (empty($conductores)) { $errors[] = 'Seleccione al menos un conductor'; }
        if ($old['origen'] === '') { $errors[] = 'El origen es obligatorio'; }
        if ($old['destino'] === '') { $errors[] = 'El destino es obligatorio'; }

        $ini = $this->parseDate($old['fechainicial']);
        $fin = $this->parseDate($old['fechafinal']);
        if ($ini === null) { $errors[] = 'La fecha inicial no es válida'; }
        if ($fin === null) { $errors[] = 'La fecha final no es válida'; }
        if ($ini !== null && $fin !== null && $fin < $ini) {
            $errors[] = 'La fecha final no puede ser anterior a la inicial';
        }

        // Advertencias de vigencia de documentos durante el viaje
        if ($fin !== null && $vehiculo !== null && !empty($vehiculo['vencetarjeta'])
            && $vehiculo['vencetarjeta'] < $old['fechafinal']) {
            $errors[] = 'La tarjeta de operación del vehículo vence antes de la fecha final del viaje';
        }
        foreach ($conductores as $c) {
            if ($fin !== null && !empty($c['vigecond']) && $c['vigecond'] < $old['fechafinal']) {
                $errors[] = 'La licencia de ' . $c['nombcond'] . ' vence antes de la fecha final del viaje';
            }
        }

        if (!empty($errors)) {
            echo $this->render('fuec/create', $this->formData() + ['errors' => $errors, 'old' => $old]);
            return;
        }

        $data = [
            'idcontrato' => (int) $contrato['idcontrato'],
            'contratante' => $contrato['contratante'],
            'nitcontratante' => $contrato['nitcontratante'],
            'objetocontrato' => $contrato['objetocontrato'],
            'origen' => $old['origen'],
            'destino' => $old['destino'],
            'emprvehi' => $vehiculo['emprvehi'] ?? null,
            'fechainicial' => $old['fechainicial'],
            'fechafinal' => $old['fechafinal'],
            'placa' => $vehiculo['placa'],
            'modelo' => $vehiculo['modelo'],
            'marca' => $vehiculo['marca'],
            'clase' => $vehiculo['clase'],
            'numinterno' => $vehiculo['numinterno'],
            'numtarjeta' => $vehiculo['numtarjeta'],
            'respcont' => $contrato['respcont'],
            'docuresp' => $contrato['docuresp'],
            'teleresp' => $contrato['teleresp'],
            'direresp' => $contrato['direresp'],
            'usercrea' => (string) ($_SESSION['nombre_usuario'] ?? 'desconocido'),
        ];
        foreach ($conductores as $i => $c) {
            $n = $i + 1;
            $data["nombcond{$n}"] = $c['nombcond'];
            $data["docucond{$n}"] = $c['docucond'];
            $data["licecond{$n}"] = $c['licecond'];
            $data["vigecond{$n}"] = $c['vigecond'];
        }

        $numfuec = (new Fuec())->create($data);
        $this->redirect('/fuec/' . (int) $numfuec);
    }

    private function formData(): array
    {
        return [
            'csrf_token' => $this->csrfToken(),
            'contratos' => (new Contrato())->query('SELECT idcontrato, contratante, nitcontratante FROM contratos ORDER BY contratante'),
            'vehiculos' => (new Vehiculo())->query('SELECT idvehi, placa, marca, numinterno, vencetarjeta FROM vehiculos ORDER BY placa'),
            'conductores' => (new Conductor())->query('SELECT idcond, nombcond, docucond, vigecond FROM conductores ORDER BY nombcond'),
        ];
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date->format('Y-m-d') === $value ? $date : null;
    }
}
