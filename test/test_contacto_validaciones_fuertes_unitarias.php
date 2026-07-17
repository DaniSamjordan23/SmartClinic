<?php

echo "PRUEBAS UNITARIAS - VALIDACIONES FUERTES CONTACTO\n";
echo "=================================================\n";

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

$rutaVista = __DIR__ . "/../src/Views/templates/contacto.view.tpl";
$rutaJs = __DIR__ . "/../public/js/contacto.js";

$vista = file_exists($rutaVista) ? file_get_contents($rutaVista) : "";
$js = file_exists($rutaJs) ? file_get_contents($rutaJs) : "";

$contenido = $vista . "\n" . $js;

probar($vista !== "", "Debe existir la vista contacto.view.tpl");
probar($js !== "", "Debe existir el archivo contacto.js");

// Campos principales
probar(stripos($vista, 'name="nombre"') !== false, "Debe existir el campo nombre");
probar(stripos($vista, 'name="email"') !== false, "Debe existir el campo correo electronico");
probar(stripos($vista, 'name="mensaje"') !== false, "Debe existir el campo mensaje");

// Validacion nativa
$usaNoValidate = stripos($vista, "novalidate") !== false;
$usaCheckValidity = stripos($js, "checkValidity") !== false || stripos($js, "reportValidity") !== false;

probar(
    !$usaNoValidate || $usaCheckValidity,
    "Si el formulario usa novalidate, debe validar manualmente con checkValidity o reportValidity"
);

// Validacion real de correo
$tieneInputEmail = stripos($vista, 'type="email"') !== false || stripos($vista, "type='email'") !== false;

$tieneValidacionCorreoJs =
    stripos($js, "validity") !== false ||
    stripos($js, "checkValidity") !== false ||
    stripos($js, "reportValidity") !== false ||
    stripos($js, "includes('@')") !== false ||
    stripos($js, "FILTER_VALIDATE_EMAIL") !== false ||
    preg_match('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $js);

probar(
    $tieneInputEmail,
    "El campo correo debe estar definido como type email"
);

probar(
    !$usaNoValidate || $tieneValidacionCorreoJs,
    "El correo electronico debe validarse realmente antes de enviar"
);

// Validacion de nombre
$tieneValidacionNombre =
    stripos($vista, "pattern") !== false ||
    preg_match('/nombre.*(match|test|regex|length)/i', $js);

probar(
    $tieneValidacionNombre,
    "El nombre no deberia aceptar  numeros"
);

// Validacion de mensaje
$tieneMinLengthMensaje =
    stripos($vista, "minlength") !== false ||
    stripos($vista, "minLength") !== false ||
    preg_match('/mensaje.*length/i', $js);

probar(
    $tieneMinLengthMensaje,
    "El mensaje debe validar una longitud minima"
);

// Validacion insuficiente: solo campos no vacios
$soloValidaCamposLlenos =
    stripos($js, "required.every") !== false &&
    stripos($js, "trim() !== ''") !== false;

probar(
    !$soloValidaCamposLlenos,
    "El formulario no debe validar solamente que los campos esten llenos"
);

echo "=================================================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}