<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Validators;

echo "PRUEBAS DE VALIDACION - MODULO MEDICOS\n";
echo "======================================\n";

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

// Datos invalidos para probar reglas del modulo Medicos
$especialidadInvalida = "abc";
$nombreInvalido = "567890";
$apellidoInvalido = "45678";
$telefonoInvalido = "dfghj";
$colegiaturaInvalida = "fghnjgfdxxdcv";

// 1. Especialidad: debe ser un ID valido
$especialidadProcesada = Validators::sanitizeId($especialidadInvalida);

probar(
    $especialidadProcesada !== null && $especialidadProcesada > 0,
    "Especialidad deberia ser un ID numerico valido"
);

// 2. Nombres: no deberian aceptar solo numeros
$nombreProcesado = Validators::sanitizeString($nombreInvalido);

probar(
    preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/u', $nombreProcesado) === 1,
    "Nombres de medico no deberian aceptar caracteres invalidos"
);

// 3. Apellidos: no deberian aceptar solo numeros
$apellidoProcesado = Validators::sanitizeString($apellidoInvalido);

probar(
    preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/u', $apellidoProcesado) === 1,
    "Apellidos de medico no deberian aceptar caracteres o numeros."
);

// 4. Telefono: no deberia aceptar letras
$telefonoProcesado = Validators::sanitizeString($telefonoInvalido);

probar(
    preg_match('/^[0-9+\-\s]+$/', $telefonoProcesado) === 1,
    "Telefono de medico no deberia aceptar letras u ciertos caracteres"
);

// 5. Colegiatura: deberia tener formato definido, por ejemplo MED-00125
$colegiaturaProcesada = Validators::sanitizeString($colegiaturaInvalida);

probar(
    preg_match('/^MED-[0-9]{5}$/', $colegiaturaProcesada) === 1,
    "Numero de colegiatura deberia tener formato MED-00000"
);

echo "======================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}