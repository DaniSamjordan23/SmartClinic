<?php

echo "PRUEBAS UNITARIAS - VALIDACIONES CONTACTO\n";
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

function buscarArchivoConTexto($directorio, $textoBuscado)
{
    if (!is_dir($directorio)) {
        return null;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directorio)
    );

    foreach ($iterator as $archivo) {
        if ($archivo->isFile()) {
            $contenido = file_get_contents($archivo->getPathname());

            if ($contenido !== false && stripos($contenido, $textoBuscado) !== false) {
                return $archivo->getPathname();
            }
        }
    }

    return null;
}

$rutaViews = __DIR__ . "/../src/Views";
$rutaPublic = __DIR__ . "/../public";

$rutaVista = buscarArchivoConTexto($rutaViews, "contacto");
$rutaJs = buscarArchivoConTexto($rutaPublic, "contacto");

$contenidoVista = $rutaVista ? file_get_contents($rutaVista) : "";
$contenidoJs = $rutaJs ? file_get_contents($rutaJs) : "";

$contenidoTotal = $contenidoVista . "\n" . $contenidoJs;

probar(
    $rutaVista !== null,
    "Debe existir una vista relacionada con contacto"
);

probar(
    stripos($contenidoTotal, "nombre") !== false ||
    stripos($contenidoTotal, "name") !== false,
    "El formulario debe contener campo de nombre"
);

probar(
    stripos($contenidoTotal, "email") !== false ||
    stripos($contenidoTotal, "correo") !== false,
    "El formulario debe contener campo de correo electronico"
);

probar(
    stripos($contenidoTotal, "mensaje") !== false ||
    stripos($contenidoTotal, "message") !== false,
    "El formulario debe contener campo de mensaje"
);

probar(
    stripos($contenidoTotal, "required") !== false,
    "El formulario debe marcar campos obligatorios"
);

$tieneValidacionCorreo =
    stripos($contenidoTotal, "type=\"email\"") !== false ||
    stripos($contenidoTotal, "type='email'") !== false ||
    stripos($contenidoTotal, "filter_var") !== false ||
    stripos($contenidoTotal, "FILTER_VALIDATE_EMAIL") !== false ||
    stripos($contenidoTotal, "checkValidity") !== false;

probar(
    $tieneValidacionCorreo,
    "El correo electronico debe tener validacion de formato"
);

$tieneValidacionLongitudMensaje =
    stripos($contenidoTotal, "minlength") !== false ||
    stripos($contenidoTotal, "minLength") !== false ||
    stripos($contenidoTotal, "length") !== false;

probar(
    $tieneValidacionLongitudMensaje,
    "El mensaje deberia validar una longitud minima"
);

echo "=========================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}