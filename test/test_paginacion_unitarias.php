<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Utilities\Paging;

echo "PRUEBAS UNITARIAS - PAGINACION\n";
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

function obtenerPaginas($totalElements, $itemsPerPage, $currentPage, $url)
{
    $reflection = new ReflectionClass(Paging::class);
    $method = $reflection->getMethod('getPages');
    $method->setAccessible(true);

    return $method->invoke(null, $totalElements, $itemsPerPage, $currentPage, $url);
}

// Caso 1: Sin registros
$paginas = obtenerPaginas(0, 10, 1, "index.php?page=Pacientes");

probar(count($paginas) === 0, "Si no hay registros no deben generarse paginas");

// Caso 2: 30 registros, 10 por pagina = 3 paginas
$paginas = obtenerPaginas(30, 10, 2, "index.php?page=Pacientes");

probar(count($paginas) === 3, "Con 30 registros y 10 por pagina deben generarse 3 paginas");
probar((int)$paginas[0]["page"] === 1, "La primera pagina debe ser 1");
probar((int)$paginas[1]["page"] === 2, "La segunda pagina debe ser 2");
probar($paginas[1]["active"] === true, "La pagina actual debe marcarse como activa");
probar((int)$paginas[2]["page"] === 3, "La tercera pagina debe ser 3");

// Caso 3: Muchas paginas, estando al inicio
$paginas = obtenerPaginas(100, 10, 1, "index.php?page=Citas");

probar(count($paginas) === 7, "Con muchas paginas debe generarse paginacion resumida");
probar((int)$paginas[0]["page"] === 1, "La primera pagina debe mostrarse");
probar($paginas[3]["page"] === "...", "Debe mostrarse separador de paginas");
probar((int)$paginas[6]["page"] === 10, "La ultima pagina debe mostrarse");

// Caso 4: Muchas paginas, estando en una pagina intermedia
$paginas = obtenerPaginas(100, 10, 5, "index.php?page=Citas");

probar(count($paginas) === 7, "La paginacion intermedia debe tener 7 elementos");
probar((int)$paginas[0]["page"] === 1, "Debe mostrarse la primera pagina");
probar($paginas[1]["page"] === "...", "Debe mostrarse separador inicial");
probar((int)$paginas[3]["page"] === 5, "Debe mostrarse la pagina actual en el centro");
probar($paginas[3]["active"] === true, "La pagina intermedia actual debe estar activa");
probar($paginas[5]["page"] === "...", "Debe mostrarse separador final");
probar((int)$paginas[6]["page"] === 10, "Debe mostrarse la ultima pagina");

// Caso 5: Validar URL generada
probar(
    $paginas[3]["url"] === "index.php?page=Citas&pageNum=5",
    "La URL de la pagina actual debe generarse correctamente"
);

echo "==============================\n";
echo "TOTAL: {$aprobadas} / {$total} pruebas aprobadas\n";

if ($aprobadas === $total) {
    echo "RESULTADO GENERAL: APROBADA\n";
} else {
    echo "RESULTADO GENERAL: FALLIDA\n";
}