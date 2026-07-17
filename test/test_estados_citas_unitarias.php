<?php

chdir(__DIR__ . '/..');

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\CitasController;

echo "PRUEBAS UNITARIAS - ESTADOS DE CITAS\n";
echo "====================================\n";

$total = 0;
$aprobadas = 0;

function probar($condicion, $mensaje)
{
    global $total, $aprobadas;

    $total++;

    if ($condicion) {
        $aprobadas++;
        echo "OK - {$mensaje}\n";
    } else {
        echo "FALLO - {$mensaje}\n";
    }
}

function obtenerTransicionesPermitidas()
{
    $reflection = new ReflectionClass(CitasController::class);
    $constant = $reflection->getReflectionConstant('ALLOWED_TRANSITIONS');

    return $constant->getValue();
}

function cambioPermitido($estadoActual, $nuevoEstado, $transiciones)
{
    return in_array($nuevoEstado, $transiciones[$estadoActual] ?? [], true);
}

$transiciones = obtenerTransicionesPermitidas();

// Estados:
// 1 = Pendiente
// 2 = Confirmada
// 3 = Completada
// 4 = Cancelada
// 5 = No Asistio

probar(
    cambioPermitido(1, 2, $transiciones) === true,
    "Pendiente debe poder cambiar a Confirmada"
);

probar(
    cambioPermitido(1, 4, $transiciones) === true,
    "Pendiente debe poder cambiar a Cancelada"
);

probar(
    cambioPermitido(1, 3, $transiciones) === false,
    "Pendiente no debe poder cambiar directamente a Completada"
);

probar(
    cambioPermitido(2, 3, $transiciones) === true,
    "Confirmada debe poder cambiar a Completada"
);

probar(
    cambioPermitido(2, 4, $transiciones) === true,
    "Confirmada debe poder cambiar a Cancelada"
);

probar(
    cambioPermitido(2, 5, $transiciones) === true,
    "Confirmada debe poder cambiar a No Asistio"
);

probar(
    cambioPermitido(3, 1, $transiciones) === false,
    "Completada no debe poder cambiar a Pendiente"
);

probar(
    cambioPermitido(4, 2, $transiciones) === false,
    "Cancelada no debe poder cambiar a Confirmada"
);

probar(
    cambioPermitido(5, 2, $transiciones) === false,
    "No Asistio no debe poder cambiar a Confirmada"
);

echo "====================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}