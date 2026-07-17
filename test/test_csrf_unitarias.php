<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Validators;

echo "PRUEBAS UNITARIAS - TOKEN CSRF\n";
echo "==============================\n";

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

// Generacion de token
$sessionToken = Validators::generateCsrfToken();

probar(!empty($sessionToken), "El token generado no debe estar vacio");

probar(strlen($sessionToken) === 64, "El token generado debe tener 64 caracteres");

// Validacion de token correcto
probar(
    Validators::validateCsrfToken($sessionToken, $sessionToken) === true,
    "Un token correcto debe ser aceptado"
);

// Validacion de token falso
probar(
    Validators::validateCsrfToken("token_falso", $sessionToken) === false,
    "Un token falso debe ser rechazado"
);

// Validacion de token vacio
probar(
    Validators::validateCsrfToken("", $sessionToken) === false,
    "Un token vacio debe ser rechazado"
);

// Validacion con token de sesion vacio
probar(
    Validators::validateCsrfToken($sessionToken, "") === false,
    "Un token de sesion vacio debe ser rechazado"
);

echo "==============================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}