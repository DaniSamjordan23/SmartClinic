<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Context;
use Dao\Security\Security;

echo "PRUEBAS UNITARIAS - SEGURIDAD DE CONTRASENAS\n";
echo "============================================\n";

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

// Se define la clave usada por el sistema para el hash interno
Context::setContext("PWD_HASH", "ChangeThisSecretAsap");

$passwordCorrecta = "Admin123!";
$passwordIncorrecta = "Admin1234!";

// Generar hash
$hash = Security::hashPasswordPublic($passwordCorrecta);

probar(!empty($hash), "El hash generado no debe estar vacio");

probar($hash !== $passwordCorrecta, "El hash no debe ser igual a la contrasena original");

probar(
    Security::verifyPassword($passwordCorrecta, $hash) === true,
    "La contrasena correcta debe ser verificada correctamente"
);

probar(
    Security::verifyPassword($passwordIncorrecta, $hash) === false,
    "Una contrasena incorrecta debe ser rechazada"
);

// Generar otro hash con la misma contraseña
$hash2 = Security::hashPasswordPublic($passwordCorrecta);

probar(
    $hash !== $hash2,
    "Dos hashes de la misma contrasena deben ser diferentes por seguridad"
);

probar(
    Security::verifyPassword($passwordCorrecta, $hash2) === true,
    "La contrasena correcta debe validar tambien con el segundo hash"
);

echo "============================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}