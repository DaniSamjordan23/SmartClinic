<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Validators;

echo "PRUEBAS DE VALIDACION - MODULO PACIENTES\n";
echo "========================================\n";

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

// Datos invalidos para probar el modulo Pacientes
$identidadInvalida = "0801ABC@@@";
$nombreInvalido = "123456";
$apellidoInvalido = "78910";
$telefonoInvalido = "abcde123";
$fechaNacimientoFutura = "2099-01-01";

// 1. Identidad: deberia contener solo 13 digitos numericos
$identidadProcesada = Validators::sanitizeAlphaNum($identidadInvalida);

probar(
    preg_match('/^[0-9]{13}$/', $identidadProcesada) === 1,
    "Identidad deberia contener solo 13 digitos numericos"
);

// 2. Nombres: no deberian aceptar solo numeros
$nombreProcesado = Validators::sanitizeString($nombreInvalido);

probar(
    preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/u', $nombreProcesado) === 1,
    "Nombres de paciente no deberian aceptar caracteres,numeros"
);

// 3. Apellidos: no deberian aceptar solo numeros
$apellidoProcesado = Validators::sanitizeString($apellidoInvalido);

probar(
    preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/u', $apellidoProcesado) === 1,
    "Apellidos de paciente no deberian aceptar caracteres, numeros"
);

// 4. Telefono: no deberia aceptar caracteretes incorrectos o numeros.
$telefonoProcesado = Validators::sanitizeString($telefonoInvalido);

probar(
    preg_match('/^[0-9+\-\s]+$/', $telefonoProcesado) === 1,
    "Telefono de paciente no deberia aceptar letras,caracteres"
);

// 5. Fecha de nacimiento: no deberia aceptar fechas futuras
$fechaProcesada = Validators::sanitizeDate($fechaNacimientoFutura);
$fechaActual = date('Y-m-d');

probar(
    $fechaProcesada !== null && $fechaProcesada <= $fechaActual,
    "Fecha de nacimiento futura no deberia aceptarse"
);

echo "========================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}