<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\Security\User;

echo "PRUEBAS UNITARIAS - VALIDACION DE PASSWORD EN USUARIOS\n";
echo "======================================================\n";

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

function crearControladorUsuario()
{
    $reflexion = new ReflectionClass(User::class);
    $controller = $reflexion->newInstanceWithoutConstructor();

    $mode = $reflexion->getProperty("mode");
    $mode->setAccessible(true);
    $mode->setValue($controller, "INS");

    $user = $reflexion->getProperty("user");
    $user->setAccessible(true);
    $user->setValue($controller, [
        "usercod" => 0,
        "username" => "",
        "useremail" => "",
        "userpswd" => "",
        "userfching" => "",
        "userpswdest" => "ACT",
        "userpswdexp" => "",
        "userest" => "ACT",
        "useractcod" => "",
        "userpswdchg" => "",
        "usertipo" => "NOR"
    ]);

    return $controller;
}

function validarUsuario($postData)
{
    $_POST = $postData;

    $controller = crearControladorUsuario();

    $reflexion = new ReflectionClass($controller);
    $metodo = $reflexion->getMethod("validateData");
    $metodo->setAccessible(true);

    return $metodo->invoke($controller);
}

// Caso 1: Usuario valido
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "Admin123!",
        "userest" => "ACT",
        "usertipo" => "NOR"
    ]) === true,
    "Un usuario con datos validos debe ser aceptado"
);

// Caso 2: Nombre vacio
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "Admin123!",
        "userest" => "ACT",
        "usertipo" => "NOR"
    ]) === false,
    "Un usuario sin nombre debe ser rechazado"
);

// Caso 3: Correo invalido
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "correo_invalido",
        "userpswd" => "Admin123!",
        "userest" => "ACT",
        "usertipo" => "NOR"
    ]) === false,
    "Un correo invalido debe ser rechazado"
);

// Caso 4: Password vacio
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "",
        "userest" => "ACT",
        "usertipo" => "NOR"
    ]) === false,
    "Un password vacio debe ser rechazado"
);

// Caso 5: Estado invalido
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "Admin123!",
        "userest" => "XXX",
        "usertipo" => "NOR"
    ]) === false,
    "Un estado invalido debe ser rechazado"
);

// Caso 6: Tipo de usuario invalido
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "Admin123!",
        "userest" => "ACT",
        "usertipo" => "XXX"
    ]) === false,
    "Un tipo de usuario invalido debe ser rechazado"
);

// Caso 7: Password debil
probar(
    validarUsuario([
        "usercod" => 0,
        "username" => "Usuario Prueba",
        "useremail" => "usuario.prueba@gmail.com",
        "userpswd" => "123456",
        "userest" => "ACT",
        "usertipo" => "NOR"
    ]) === false,
    "Una contrasena debil debe ser rechazada"
);

echo "======================================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}