<?php

require_once __DIR__ . "/../vendor/autoload.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

chdir(__DIR__ . "/..");

use Utilities\Site;
use Dao\Citas;
use Dao\Pacientes;
use Dao\Medicos;

function probar($nombrePrueba, $resultado)
{
    echo ($resultado ? "OK" : "FALLO") . " - " . $nombrePrueba . PHP_EOL;
}

echo "PRUEBAS DE VALIDACION - MODULO CITAS" . PHP_EOL;
echo "====================================" . PHP_EOL;

try {
    Site::configure();

    $pacienteId = 1;
    $medicoId = 1;

    $paciente = Pacientes::getPacienteById($pacienteId);
    $medico = Medicos::getMedicoById($medicoId);

    probar("Paciente base existe para la prueba", is_array($paciente));
    probar("Medico base existe para la prueba", is_array($medico));

    if (!$paciente || !$medico) {
        echo "No se puede continuar porque falta paciente o medico base." . PHP_EOL;
        exit;
    }

    $idsCreados = [];

    $fecha = (new DateTime("+10 days"))->format("Y-m-d");

    try {
        // CASO 1: CITA PENDIENTE
        $fechaHoraPendiente = $fecha . " 09:00:00";

        $idPendiente = Citas::insertCita($pacienteId, $medicoId, 1, $fechaHoraPendiente);
        $idsCreados[] = $idPendiente;

        $disponiblePendiente = Citas::checkDisponibilidad($medicoId, $pacienteId, $fechaHoraPendiente);

        probar(
            "Una cita pendiente debe bloquear el horario",
            $disponiblePendiente === false
        );

        $horariosOcupadosPendiente = Citas::getBookedTimeSlots($medicoId, $fecha);

        probar(
            "El horario 09:00 debe aparecer como ocupado",
            in_array("09:00", $horariosOcupadosPendiente, true)
        );

        $totalCitasPendiente = Citas::countCitasMedicoDia($medicoId, $fecha);

        probar(
            "La cita pendiente debe contarse en el total diario del medico",
            $totalCitasPendiente >= 1
        );

        // CASO 2: CITA CONFIRMADA
        $fechaHoraConfirmada = $fecha . " 10:00:00";

        $idConfirmada = Citas::insertCita($pacienteId, $medicoId, 2, $fechaHoraConfirmada);
        $idsCreados[] = $idConfirmada;

        $disponibleConfirmada = Citas::checkDisponibilidad($medicoId, $pacienteId, $fechaHoraConfirmada);

        probar(
            "Una cita confirmada tambien debe bloquear el horario",
            $disponibleConfirmada === false
        );

        $horariosOcupadosConfirmada = Citas::getBookedTimeSlots($medicoId, $fecha);

        probar(
            "El horario 10:00 confirmado debe aparecer como ocupado",
            in_array("10:00", $horariosOcupadosConfirmada, true)
        );

        $totalCitasConfirmada = Citas::countCitasMedicoDia($medicoId, $fecha);

        probar(
            "La cita confirmada debe contarse en el total diario del medico",
            $totalCitasConfirmada >= 2
        );

    } finally {
        foreach ($idsCreados as $id) {
            if ($id) {
                Citas::deleteCita($id);
            }
        }
    }

} catch (Throwable $ex) {
    echo "ERROR - " . $ex->getMessage() . PHP_EOL;
}