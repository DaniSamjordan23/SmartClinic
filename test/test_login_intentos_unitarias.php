<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Controllers\Sec\Login;

echo "PRUEBAS UNITARIAS - INTENTOS FALLIDOS LOGIN\n";
echo "===========================================\n";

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

$login = new Login();

$reflexion = new ReflectionClass(Login::class);
$archivoIntentos = $reflexion->getConstant('ATTEMPTS_FILE');

$backupExiste = file_exists($archivoIntentos);
$backupContenido = $backupExiste ? file_get_contents($archivoIntentos) : null;

register_shutdown_function(function () use ($archivoIntentos, $backupExiste, $backupContenido) {
    if ($backupExiste) {
        file_put_contents($archivoIntentos, $backupContenido);
    } elseif (file_exists($archivoIntentos)) {
        unlink($archivoIntentos);
    }
});

if (!is_dir(dirname($archivoIntentos))) {
    mkdir(dirname($archivoIntentos), 0755, true);
}

file_put_contents($archivoIntentos, json_encode([]));

$ipPrueba = "192.168.100.50";

// Caso 1: IP sin intentos fallidos
probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === true,
    "Una IP sin intentos fallidos debe poder intentar iniciar sesion"
);

// Caso 2: Registrar 4 intentos fallidos
for ($i = 0; $i < 4; $i++) {
    invocarMetodoPrivado($login, 'recordFailedAttempt', $ipPrueba);
}

probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === true,
    "Con 4 intentos fallidos aun debe permitir intentar iniciar sesion"
);

// Caso 3: Registrar el quinto intento fallido
invocarMetodoPrivado($login, 'recordFailedAttempt', $ipPrueba);

probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === false,
    "Con 5 intentos fallidos debe bloquear temporalmente el login"
);

// Caso 4: Limpiar intentos fallidos
invocarMetodoPrivado($login, 'clearAttempts', $ipPrueba);

probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === true,
    "Despues de limpiar intentos debe permitir iniciar sesion nuevamente"
);

// Caso 5: Intento antiguo fuera de la ventana de 15 minutos
$intentosAntiguos = [
    $ipPrueba => [
        time() - (16 * 60)
    ]
];

file_put_contents($archivoIntentos, json_encode($intentosAntiguos));

probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === true,
    "Un intento antiguo fuera de los 15 minutos no debe bloquear el login"
);

// Caso 6: Archivo de intentos corrupto
file_put_contents($archivoIntentos, "{contenido_invalido");

probar(
    invocarMetodoPrivado($login, 'checkRateLimit', $ipPrueba) === true,
    "Un archivo de intentos corrupto no debe bloquear el login"
);

echo "===========================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}