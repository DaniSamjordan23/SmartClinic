<?php

chdir(__DIR__ . '/..');

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\CitasController;

echo "PRUEBAS UNITARIAS - HORARIOS DE CITAS\n";
echo "=====================================\n";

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

$_GET['page'] = 'CitasController';
$_SERVER['REQUEST_METHOD'] = 'GET';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$controller = new CitasController();

// Validar opciones de horario
$opciones = invocarMetodoPrivado($controller, 'getTimeOptions');
$horarios = array_column($opciones, 'value');

probar(count($horarios) === 18, "Deben existir 18 horarios disponibles en el dia");
probar(in_array("07:00", $horarios), "El horario 07:00 debe estar disponible");
probar(in_array("11:30", $horarios), "El horario 11:30 debe estar disponible");
probar(in_array("13:00", $horarios), "El horario 13:00 debe estar disponible");
probar(in_array("16:30", $horarios), "El horario 16:30 debe estar disponible");

probar(!in_array("12:00", $horarios), "El horario 12:00 no debe estar disponible por almuerzo");
probar(!in_array("12:30", $horarios), "El horario 12:30 no debe estar disponible por almuerzo");
probar(!in_array("17:00", $horarios), "El horario 17:00 no debe estar disponible");

// Validar normalizacion de horas
probar(
    invocarMetodoPrivado($controller, 'normalizeTime', "07:30:00") === "07:30",
    "Una hora con segundos debe convertirse a formato HH:MM"
);

probar(
    invocarMetodoPrivado($controller, 'normalizeTime', "07:30") === "07:30",
    "Una hora en formato HH:MM debe mantenerse igual"
);

probar(
    invocarMetodoPrivado($controller, 'normalizeTime', "hora_invalida") === "",
    "Una hora invalida debe devolver cadena vacia"
);

// Validar fecha y hora
$fechaValida = invocarMetodoPrivado($controller, 'parseFechaHora', "2026-07-17T07:30");

probar(
    $fechaValida instanceof DateTime,
    "Una fecha y hora valida debe convertirse en objeto DateTime"
);

probar(
    $fechaValida instanceof DateTime && $fechaValida->format("Y-m-d H:i") === "2026-07-17 07:30",
    "La fecha y hora valida debe conservar el formato correcto"
);

$fechaInvalida = invocarMetodoPrivado($controller, 'parseFechaHora', "texto_invalido");

probar(
    $fechaInvalida === null,
    "Una fecha y hora invalida debe ser rechazada"
);

echo "=====================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}