<?php

namespace Controllers;

use Views\Renderer;
use Dao\Medicamentos as DaoMedicamentos;
use Utilities\Security;
use Utilities\Site;

class InventarioController extends PublicController
{
    private array $viewData = [];

    public function run(): void
    {
        // Requiere sesión iniciada.
        if (!Security::isLogged()) {
            Site::redirectTo("index.php?page=Sec_Login");
            exit;
        }

        $action = $_GET["action"] ?? "index";
        $action = trim(strval($action));

        switch ($action) {
            case "index":
                $this->index();
                break;

            case "create":
                $this->create();
                break;

            case "edit":
                $this->edit();
                break;

            case "toggle":
                $this->toggle();
                break;

            case "stock":
                $this->stock();
                break;

            default:
                $this->index();
                break;
        }
    }

    // =============================
    // LISTADO + BUSCADOR + FILTROS + RESUMEN
    // =============================
    private function index(): void
    {
        $search = \Utilities\Validators::sanitizeString($_GET["search"] ?? "");
        $estadoFilter = trim(strval($_GET["estado"] ?? ""));

        $medicamentos = DaoMedicamentos::getAllMedicamentos();

        // Calcular el estado de cada medicamento y adjuntarlo.
        $medicamentos = array_map(function ($item) {
            $estado = $this->calcularEstado($item);
            $item["estado_codigo"] = $estado["codigo"];
            $item["estado_label"] = $estado["label"];
            return $item;
        }, $medicamentos);

        // Filtro por texto (nombre, código, descripción, presentación).
        if ($search !== "") {
            $searchLower = strtolower($search);
            $medicamentos = array_filter(
                $medicamentos,
                function ($item) use ($searchLower) {
                    return strpos(strtolower($item["nombre"] ?? ""), $searchLower) !== false
                        || strpos(strtolower($item["codigo"] ?? ""), $searchLower) !== false
                        || strpos(strtolower($item["descripcion"] ?? ""), $searchLower) !== false
                        || strpos(strtolower($item["presentacion"] ?? ""), $searchLower) !== false;
                }
            );
        }

        // Filtro por estado.
        if ($estadoFilter !== "") {
            $medicamentos = array_filter(
                $medicamentos,
                function ($item) use ($estadoFilter) {
                    return $item["estado_codigo"] === $estadoFilter;
                }
            );
        }

        $this->viewData["medicamentos"] = array_values($medicamentos);
        $this->viewData["resumen"] = DaoMedicamentos::getResumen();
        $this->viewData["showCrudActions"] = $this->canManage();
        $this->viewData["searchValue"] = $search;

        $this->viewData["estadoOptions"] = [
            ["value" => "", "label" => "Todos", "selected" => $estadoFilter === ""],
            ["value" => "disponible", "label" => "Disponible", "selected" => $estadoFilter === "disponible"],
            ["value" => "pocas", "label" => "Pocas existencias", "selected" => $estadoFilter === "pocas"],
            ["value" => "agotado", "label" => "Agotado", "selected" => $estadoFilter === "agotado"],
            ["value" => "inactivo", "label" => "Inactivo", "selected" => $estadoFilter === "inactivo"],
        ];

        // Mensajes de estado (vía querystring tras una acción).
        $this->viewData["error"] = "";
        $this->viewData["success"] = "";

        $status = trim(strval($_GET["status"] ?? ""));

        if ($status === "creado") {
            $this->viewData["success"] = "El medicamento fue registrado correctamente.";
        } elseif ($status === "actualizado") {
            $this->viewData["success"] = "El medicamento fue actualizado correctamente.";
        } elseif ($status === "desactivado") {
            $this->viewData["success"] = "El medicamento fue desactivado.";
        } elseif ($status === "activado") {
            $this->viewData["success"] = "El medicamento fue activado nuevamente.";
        } elseif ($status === "stock_ok") {
            $this->viewData["success"] = "Las existencias se actualizaron correctamente.";
        } elseif ($status === "stock_insuficiente") {
            $this->viewData["error"] = "No hay suficientes existencias para descontar esa cantidad.";
        } elseif ($status === "not_found") {
            $this->viewData["error"] = "El medicamento indicado no existe.";
        }

        Renderer::render("inventario", $this->viewData);
    }

    // =============================
    // REGISTRAR MEDICAMENTO
    // =============================
    private function create(): void
    {
        $this->authorizeCrud();

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $codigo = $this->normalizeCodigo(
                \Utilities\Validators::sanitizeString($_POST["codigo"] ?? "")
            );
            $nombre = trim(\Utilities\Validators::sanitizeString($_POST["nombre"] ?? ""));
            $descripcion = trim(\Utilities\Validators::sanitizeString($_POST["descripcion"] ?? ""));
            $presentacion = trim(\Utilities\Validators::sanitizeString($_POST["presentacion"] ?? ""));
            $cantidad = \Utilities\Validators::sanitizeInt($_POST["cantidad"] ?? 0, 0, 1000000);
            $stockMinimo = \Utilities\Validators::sanitizeInt($_POST["stock_minimo"] ?? 5, 0, 1000000);

            $errorMessage = $this->validateMedicamento(
                $codigo,
                $nombre,
                $cantidad,
                $stockMinimo
            );

            if ($errorMessage !== null) {
                Renderer::render("medicamento_create", [
                    "error" => $errorMessage,
                    "old" => $this->buildOld($codigo, $nombre, $descripcion, $presentacion, $cantidad, $stockMinimo),
                ]);
                return;
            }

            if (DaoMedicamentos::existsCodigo($codigo)) {
                Renderer::render("medicamento_create", [
                    "error" => "Ya existe un medicamento registrado con ese código.",
                    "old" => $this->buildOld($codigo, $nombre, $descripcion, $presentacion, $cantidad, $stockMinimo),
                ]);
                return;
            }

            DaoMedicamentos::insertMedicamento(
                $codigo,
                $nombre,
                $descripcion,
                $presentacion,
                intval($cantidad),
                intval($stockMinimo)
            );

            Site::redirectTo("index.php?page=InventarioController&action=index&status=creado");
            exit;
        }

        Renderer::render("medicamento_create", [
            "old" => $this->buildOld("", "", "", "", 0, 5),
        ]);
    }

    // =============================
    // EDITAR MEDICAMENTO
    // =============================
    private function edit(): void
    {
        $this->authorizeCrud();

        $id = \Utilities\Validators::sanitizeId($_GET["id"] ?? 0);

        if ($id === null || $id <= 0) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        $medicamento = DaoMedicamentos::getMedicamentoById($id);

        if (!$medicamento) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $codigo = $this->normalizeCodigo(
                \Utilities\Validators::sanitizeString($_POST["codigo"] ?? "")
            );
            $nombre = trim(\Utilities\Validators::sanitizeString($_POST["nombre"] ?? ""));
            $descripcion = trim(\Utilities\Validators::sanitizeString($_POST["descripcion"] ?? ""));
            $presentacion = trim(\Utilities\Validators::sanitizeString($_POST["presentacion"] ?? ""));
            $stockMinimo = \Utilities\Validators::sanitizeInt($_POST["stock_minimo"] ?? 5, 0, 1000000);

            // Al editar no se toca la cantidad; se valida con la cantidad actual.
            $cantidadActual = intval($medicamento["cantidad"] ?? 0);

            $errorMessage = $this->validateMedicamento(
                $codigo,
                $nombre,
                $cantidadActual,
                $stockMinimo
            );

            if ($errorMessage !== null) {
                Renderer::render("medicamento_edit", [
                    "medicamento" => $medicamento,
                    "error" => $errorMessage,
                ]);
                return;
            }

            if (DaoMedicamentos::existsCodigo($codigo, intval($id))) {
                Renderer::render("medicamento_edit", [
                    "medicamento" => $medicamento,
                    "error" => "Ya existe otro medicamento con ese código.",
                ]);
                return;
            }

            DaoMedicamentos::updateMedicamento(
                intval($id),
                $codigo,
                $nombre,
                $descripcion,
                $presentacion,
                intval($stockMinimo)
            );

            Site::redirectTo("index.php?page=InventarioController&action=index&status=actualizado");
            exit;
        }

        Renderer::render("medicamento_edit", [
            "medicamento" => $medicamento,
        ]);
    }

    // =============================
    // DESACTIVAR / ACTIVAR (sin borrado físico)
    // =============================
    private function toggle(): void
    {
        $this->authorizeCrud();

        $id = \Utilities\Validators::sanitizeId($_GET["id"] ?? 0);

        if ($id === null || $id <= 0) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        $medicamento = DaoMedicamentos::getMedicamentoById($id);

        if (!$medicamento) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        $estabaActivo = intval($medicamento["activo"] ?? 1) === 1;
        DaoMedicamentos::setActivo(intval($id), !$estabaActivo);

        $status = $estabaActivo ? "desactivado" : "activado";
        Site::redirectTo("index.php?page=InventarioController&action=index&status=" . $status);
        exit;
    }

    // =============================
    // REGISTRAR / AUMENTAR / DESCONTAR EXISTENCIAS
    // =============================
    private function stock(): void
    {
        $this->authorizeCrud();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            Site::redirectTo("index.php?page=InventarioController&action=index");
            exit;
        }

        $id = \Utilities\Validators::sanitizeId($_POST["id"] ?? 0);
        $tipo = trim(strval($_POST["tipo"] ?? ""));
        $cantidad = \Utilities\Validators::sanitizeInt($_POST["cantidad"] ?? 0, 1, 1000000);

        if ($id === null || $id <= 0) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        $medicamento = DaoMedicamentos::getMedicamentoById($id);

        if (!$medicamento) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=not_found");
            exit;
        }

        if ($cantidad === null) {
            Site::redirectTo("index.php?page=InventarioController&action=index&status=stock_insuficiente");
            exit;
        }

        if ($tipo === "descontar") {
            // Evita que el inventario quede en negativo.
            $exito = DaoMedicamentos::descontarExistencias(intval($id), intval($cantidad));

            if (!$exito) {
                Site::redirectTo("index.php?page=InventarioController&action=index&status=stock_insuficiente");
                exit;
            }
        } else {
            // Por defecto, aumentar existencias.
            DaoMedicamentos::aumentarExistencias(intval($id), intval($cantidad));
        }

        Site::redirectTo("index.php?page=InventarioController&action=index&status=stock_ok");
        exit;
    }

    // =============================
    // AUTORIZACIÓN
    // =============================
    private function canManage(): bool
    {
        return Security::isAuthorized(
            Security::getUserId(),
            "InventarioController",
            "CTR"
        );
    }

    private function authorizeCrud(): void
    {
        if (!$this->canManage()) {
            Site::redirectTo("index.php?page=InventarioController&action=index");
            exit;
        }
    }

    // =============================
    // VALIDACIONES
    // =============================
    private function validateMedicamento(
        string $codigo,
        string $nombre,
        ?int $cantidad,
        ?int $stockMinimo
    ): ?string {
        if ($codigo === "") {
            return "Completa el campo Código.";
        }

        if (!preg_match("/^[A-Za-z0-9\\-]{2,30}$/", $codigo)) {
            return "El código solo puede contener letras, números y guiones (entre 2 y 30 caracteres).";
        }

        if ($nombre === "") {
            return "Completa el campo Nombre.";
        }

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            return "El nombre debe tener entre 2 y 120 caracteres.";
        }

        if ($cantidad === null || $cantidad < 0) {
            return "La cantidad debe ser un número igual o mayor a cero.";
        }

        if ($stockMinimo === null || $stockMinimo < 0) {
            return "El stock mínimo debe ser un número igual o mayor a cero.";
        }

        return null;
    }

    private function normalizeCodigo(string $value): string
    {
        $value = strtoupper(trim($value));
        $value = preg_replace("/\\s+/", "", $value) ?? $value;
        return $value;
    }

    private function buildOld(
        string $codigo,
        string $nombre,
        string $descripcion,
        string $presentacion,
        $cantidad,
        $stockMinimo
    ): array {
        return [
            "codigo" => $codigo,
            "nombre" => $nombre,
            "descripcion" => $descripcion,
            "presentacion" => $presentacion,
            "cantidad" => intval($cantidad ?? 0),
            "stock_minimo" => intval($stockMinimo ?? 5),
        ];
    }

    // =============================
    // CÁLCULO DE ESTADO
    // =============================
    private function calcularEstado(array $item): array
    {
        $activo = intval($item["activo"] ?? 1) === 1;
        $cantidad = intval($item["cantidad"] ?? 0);
        $stockMinimo = intval($item["stock_minimo"] ?? 0);

        if (!$activo) {
            return ["codigo" => "inactivo", "label" => "Inactivo"];
        }

        if ($cantidad === 0) {
            return ["codigo" => "agotado", "label" => "Agotado"];
        }

        if ($cantidad <= $stockMinimo) {
            return ["codigo" => "pocas", "label" => "Pocas existencias"];
        }

        return ["codigo" => "disponible", "label" => "Disponible"];
    }
}
