<?php

chdir(__DIR__ . '/..');

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\CitasController;

$_GET['page'] = 'CitasController';
$_SERVER['REQUEST_METHOD'] = 'GET';

echo "PRUEBAS UNITARIAS - FECHAS EN CITAS\n";
echo "===================================\n";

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

function invocarMetodoPrivado($objeto, $metodo, ...$argumentos)
{
    $reflexion = new ReflectionClass($objeto);
    $metodoPrivado = $reflexion->getMethod($metodo);
    $metodoPrivado->setAccessible(true);

    return $metodoPrivado->invokeArgs($objeto, $argumentos);
}

$controller = new CitasController();

// Fechas validas
$fechaValida = invocarMetodoPrivado($controller, 'parseFechaHora', '2026-07-17T07:30');

probar(
    $fechaValida instanceof DateTime,
    "Una fecha valida debe convertirse en DateTime"
);

probar(
    $fechaValida instanceof DateTime && $fechaValida->format('Y-m-d H:i') === '2026-07-17 07:30',
    "Una fecha valida debe conservar el valor ingresado"
);

// Entradas invalidas
probar(
    invocarMetodoPrivado($controller, 'parseFechaHora', 'texto_invalido') === null,
    "Un texto invalido debe ser rechazado"
);

probar(
    invocarMetodoPrivado($controller, 'parseFechaHora', '2026-02-30T07:30') === null,
    "Una fecha inexistente como 2026-02-30 debe ser rechazada"
);

probar(
    invocarMetodoPrivado($controller, 'parseFechaHora', '2026-13-01T07:30') === null,
    "Un mes invalido como 13 debe ser rechazado"
);

probar(
    invocarMetodoPrivado($controller, 'parseFechaHora', '2026-07-17T25:00') === null,
    "Una hora invalida como 25:00 debe ser rechazada"
);

echo "===================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}