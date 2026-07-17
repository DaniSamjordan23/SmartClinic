<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\Security\Funcion;

echo "PRUEBAS UNITARIAS - MODULO FUNCIONES\n";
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

function crearControladorFuncion()
{
    $reflexion = new ReflectionClass(Funcion::class);
    $controller = $reflexion->newInstanceWithoutConstructor();

    $mode = $reflexion->getProperty("mode");
    $mode->setAccessible(true);
    $mode->setValue($controller, "INS");

    $originalFncod = $reflexion->getProperty("originalFncod");
    $originalFncod->setAccessible(true);
    $originalFncod->setValue($controller, "");

    $funcion = $reflexion->getProperty("funcion");
    $funcion->setAccessible(true);
    $funcion->setValue($controller, [
        "fncod" => "",
        "fndsc" => "",
        "fnest" => "ACT",
        "fntyp" => "FNC"
    ]);

    return $controller;
}

function validarFuncion($postData)
{
    $_POST = $postData;

    $controller = crearControladorFuncion();

    $reflexion = new ReflectionClass($controller);
    $metodo = $reflexion->getMethod("validateData");
    $metodo->setAccessible(true);

    return $metodo->invoke($controller);
}

// Caso 1: Funcion valida
probar(
    validarFuncion([
        "fncod" => "FNC001",
        "fncod_original" => "",
        "fndsc" => "Gestion de pacientes",
        "fnest" => "ACT",
        "fntyp" => "FNC"
    ]) === true,
    "Una funcion con datos validos debe ser aceptada"
);

// Caso 2: Codigo vacio
probar(
    validarFuncion([
        "fncod" => "",
        "fncod_original" => "",
        "fndsc" => "Gestion de pacientes",
        "fnest" => "ACT",
        "fntyp" => "FNC"
    ]) === false,
    "Una funcion sin codigo debe ser rechazada"
);

// Caso 3: Descripcion vacia
probar(
    validarFuncion([
        "fncod" => "FNC001",
        "fncod_original" => "",
        "fndsc" => "",
        "fnest" => "ACT",
        "fntyp" => "FNC"
    ]) === false,
    "Una funcion sin descripcion debe ser rechazada"
);

// Caso 4: Estado invalido
probar(
    validarFuncion([
        "fncod" => "FNC001",
        "fncod_original" => "",
        "fndsc" => "Gestion de pacientes",
        "fnest" => "XXX",
        "fntyp" => "FNC"
    ]) === false,
    "Una funcion con estado invalido debe ser rechazada"
);

// Caso 5: Tipo invalido
probar(
    validarFuncion([
        "fncod" => "FNC001",
        "fncod_original" => "",
        "fndsc" => "Gestion de pacientes",
        "fnest" => "ACT",
        "fntyp" => "XXX"
    ]) === false,
    "Una funcion con tipo invalido debe ser rechazada"
);

// Caso 6: Codigo con caracteres especiales
probar(
    validarFuncion([
        "fncod" => "FNC-@@@",
        "fncod_original" => "",
        "fndsc" => "Gestion de pacientes",
        "fnest" => "ACT",
        "fntyp" => "FNC"
    ]) === false,
    "Una funcion con codigo de caracteres especiales debe ser rechazada"
);

echo "====================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}