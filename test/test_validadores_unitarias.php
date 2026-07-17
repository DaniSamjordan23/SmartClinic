<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Validators;

echo "PRUEBAS UNITARIAS - VALIDADORES GENERALES\n";
echo "=========================================\n";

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

// Campos vacíos
probar(Validators::IsEmpty("") === true, "Una cadena vacía debe detectarse como vacía");
probar(Validators::IsEmpty("   ") === true, "Una cadena con espacios debe detectarse como vacía");
probar(Validators::IsEmpty("Juan") === false, "Un texto válido no debe detectarse como vacío");

// Correos electrónicos
probar(Validators::IsValidEmail("usuario@gmail.com") === true, "Un correo válido debe aceptarse");
probar(Validators::IsValidEmail("usuariogmail.com") === false, "Un correo sin @ debe rechazarse");
probar(Validators::IsValidEmail("usuario@") === false, "Un correo incompleto debe rechazarse");

// Contraseñas
probar(Validators::IsValidPassword("Admin123!") === true, "Una contraseña fuerte debe aceptarse");
probar(Validators::IsValidPassword("123456") === false, "Una contraseña débil debe rechazarse");
probar(Validators::IsValidPassword("admin123") === false, "Una contraseña sin mayúscula ni símbolo debe rechazarse");

// Fechas
probar(Validators::sanitizeDate("2026-07-17") === "2026-07-17", "Una fecha válida debe aceptarse");
probar(Validators::sanitizeDate("2026-02-30") === null, "Una fecha inexistente debe rechazarse");
probar(Validators::sanitizeDate("17-07-2026") === null, "Una fecha con formato incorrecto debe rechazarse");

// Horas
probar(Validators::sanitizeTime("07:30") === "07:30", "Una hora válida debe aceptarse");
probar(Validators::sanitizeTime("25:00") === null, "Una hora mayor a 23 debe rechazarse");
probar(Validators::sanitizeTime("12:99") === null, "Una hora con minutos inválidos debe rechazarse");

// Identificadores
probar(Validators::sanitizeId("5") === 5, "Un ID válido debe aceptarse");
probar(Validators::sanitizeId("0") === null, "El ID cero debe rechazarse");
probar(Validators::sanitizeId("abc") === null, "Un ID con texto debe rechazarse");

// Sanitización
$textoLimpio = Validators::sanitizeString("<script>alert(\"x\")</script>");

probar(
    strpos($textoLimpio, "<script>") === false,
    "El texto con HTML debe ser escapado correctamente"
);

probar(
    Validators::sanitizeEmail("TEST@GMAIL.COM") === "test@gmail.com",
    "El correo debe convertirse a minúsculas"
);

echo "=========================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}