<?php

require_once __DIR__ . "/../vendor/autoload.php";

use Utilities\Validators;

function probar($nombrePrueba, $resultado)
{
    echo ($resultado ? "OK" : "FALLO") . " - " . $nombrePrueba . PHP_EOL;
}

echo "PRUEBAS UNITARIAS - VALIDATORS" . PHP_EOL;
echo "==============================" . PHP_EOL;

probar(
    "Correo válido",
    Validators::IsValidEmail("admin@smartclinic.com") === true
);

probar(
    "Correo inválido",
    Validators::IsValidEmail("admin@") === false
);

probar(
    "Contraseña fuerte válida",
    Validators::IsValidPassword("SmartClinic#2026") === true
);

probar(
    "Contraseña débil inválida",
    Validators::IsValidPassword("12345678") === false
);

probar(
    "Fecha válida",
    Validators::sanitizeDate("2026-07-01") === "2026-07-01"
);

probar(
    "Fecha inválida",
    Validators::sanitizeDate("2026-99-99") === null
);

probar(
    "Hora válida",
    Validators::sanitizeTime("08:30") === "08:30"
);

probar(
    "Hora inválida",
    Validators::sanitizeTime("25:00") === null
);

probar(
    "ID válido",
    Validators::sanitizeId("1") === 1
);

probar(
    "ID inválido en cero",
    Validators::sanitizeId("0") === null
);

probar(
    "ID inválido con texto",
    Validators::sanitizeId("abc") === null
);

probar(
    "Sanitizar texto con HTML",
    Validators::sanitizeString("<script>alert('x')</script>") !== "<script>alert('x')</script>"
);

echo PHP_EOL;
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

echo PHP_EOL;
echo "PRUEBAS DE VALIDACION - MODULO PACIENTES" . PHP_EOL;
echo "========================================" . PHP_EOL;

$identidadInvalida = "ABC123";
$nombresInvalidosPaciente = "123456";
$apellidosInvalidosPaciente = "78910";
$telefonoInvalidoPaciente = "telefonoABC";
$fechaNacimientoFutura = "2099-01-01";

$identidadSanitizada = Validators::sanitizeAlphaNum($identidadInvalida);
$nombresPacienteSanitizados = Validators::sanitizeString($nombresInvalidosPaciente);
$apellidosPacienteSanitizados = Validators::sanitizeString($apellidosInvalidosPaciente);
$telefonoPacienteSanitizado = Validators::sanitizeString($telefonoInvalidoPaciente);
$fechaFuturaSanitizada = Validators::sanitizeDate($fechaNacimientoFutura);

probar(
    "Identidad deberia contener solo 13 digitos numericos",
    preg_match('/^\d{13}$/', $identidadSanitizada) === 1
);

probar(
    "Nombres de paciente no deberian aceptar solo numeros",
    !preg_match('/^\d+$/', $nombresPacienteSanitizados)
);

probar(
    "Apellidos de paciente no deberian aceptar solo numeros",
    !preg_match('/^\d+$/', $apellidosPacienteSanitizados)
);

probar(
    "Telefono de paciente no deberia aceptar letras",
    !preg_match('/[a-zA-Z]/', $telefonoPacienteSanitizado)
);

probar(
    "Fecha de nacimiento futura no deberia aceptarse",
    $fechaFuturaSanitizada !== null && strtotime($fechaFuturaSanitizada) <= time()
);