<?php

require_once __DIR__ . "/../vendor/autoload.php";

use Utilities\Validators;

function probar($nombrePrueba, $resultado)
{
    echo ($resultado ? "OK" : "FALLO") . " - " . $nombrePrueba . PHP_EOL;
}

echo "PRUEBAS DE VALIDACION - MODULO MEDICOS" . PHP_EOL;
echo "======================================" . PHP_EOL;

$nombresInvalidos = "567890";
$apellidosInvalidos = "45678";
$telefonoInvalido = "dfghj";
$colegiaturaSinFormato = "fghnjgfdxxdcv";

$nombresSanitizados = Validators::sanitizeString($nombresInvalidos);
$apellidosSanitizados = Validators::sanitizeString($apellidosInvalidos);
$telefonoSanitizado = Validators::sanitizeString($telefonoInvalido);
$colegiaturaSanitizada = Validators::sanitizeString($colegiaturaSinFormato);

probar(
    "Nombres no deberian aceptar solo numeros",
    !preg_match('/^\d+$/', $nombresSanitizados)
);

probar(
    "Apellidos no deberian aceptar solo numeros",
    !preg_match('/^\d+$/', $apellidosSanitizados)
);

probar(
    "Telefono no deberia aceptar letras",
    !preg_match('/[a-zA-Z]/', $telefonoSanitizado)
);

probar(
    "Colegiatura deberia tener formato MED-00000",
    preg_match('/^MED-\d{5}$/', $colegiaturaSanitizada) === 1
);