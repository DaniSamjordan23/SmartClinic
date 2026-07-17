<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\ArrUtils;

echo "PRUEBAS UNITARIAS - ARRUTILS\n";
echo "============================\n";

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

// mergeArrayTo: solo debe actualizar llaves existentes en destino
$origin = [
    "nombre" => "Juan",
    "edad" => 30,
    "telefono" => "9999-9999"
];

$destiny = [
    "nombre" => "",
    "edad" => 0
];

ArrUtils::mergeArrayTo($origin, $destiny);

probar($destiny["nombre"] === "Juan", "mergeArrayTo debe actualizar el nombre");
probar($destiny["edad"] === 30, "mergeArrayTo debe actualizar la edad");
probar(!array_key_exists("telefono", $destiny), "mergeArrayTo no debe agregar llaves inexistentes");

// mergeFullArrayTo: debe actualizar y agregar nuevas llaves
$origin2 = [
    "codigo" => "MED-001",
    "estado" => "activo"
];

$destiny2 = [
    "codigo" => ""
];

ArrUtils::mergeFullArrayTo($origin2, $destiny2);

probar($destiny2["codigo"] === "MED-001", "mergeFullArrayTo debe actualizar llaves existentes");
probar($destiny2["estado"] === "activo", "mergeFullArrayTo debe agregar llaves nuevas");

// toOptionsArray
$roles = [
    "1" => "Administrador",
    "2" => "Recepcion"
];

$options = ArrUtils::toOptionsArray($roles, "value", "text", "selected", "2");

probar(count($options) === 2, "toOptionsArray debe generar dos opciones");
probar((string)$options[0]["value"] === "1", "La primera opcion debe tener value 1");
probar($options[1]["selected"] === "selected", "La opcion seleccionada debe marcarse correctamente");

// objectArrToOptionsArray
$especialidades = [
    ["id" => 1, "nombre" => "Cardiologia"],
    ["id" => 2, "nombre" => "Pediatria"]
];

$options2 = ArrUtils::objectArrToOptionsArray(
    $especialidades,
    "id",
    "nombre",
    "id",
    2
);

probar(count($options2) === 2, "objectArrToOptionsArray debe generar dos opciones");
probar($options2[0]["text"] === "Cardiologia", "La primera opcion debe mostrar Cardiologia");
probar($options2[1]["selected"] === "selected", "La especialidad seleccionada debe marcarse correctamente");

echo "============================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}