<?php
namespace Controllers;

use Views\Renderer;
use Dao\Pacientes as DaoPacientes;
use Utilities\Security;
use Utilities\Site;

class PacientesController extends PublicController
{
    private array $viewData = [];

    public function run(): void
    {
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

            case "delete":
                $this->delete();
                break;

            default:
                $this->index();
                break;
        }
    }

    private function index(): void
    {
        $userId = Security::getUserId();
        $isAdmin = $userId === 1 || Security::isInRol($userId, 1);
        $showCrudActions = Security::isAuthorized($userId, 'PacientesController', 'CTR') || $isAdmin;

        $search = \Utilities\Validators::sanitizeString($_GET["search"] ?? "");
        $pacientes = DaoPacientes::getAllPacientes();
        if ($search !== "") {
            $searchLower = strtolower($search);
            $pacientes = array_filter($pacientes, function ($item) use ($searchLower) {
                return strpos(strtolower($item["identidad"] ?? ""), $searchLower) !== false ||
                    strpos(strtolower($item["nombres"] ?? ""), $searchLower) !== false ||
                    strpos(strtolower($item["apellidos"] ?? ""), $searchLower) !== false ||
                    strpos(strtolower($item["telefono"] ?? ""), $searchLower) !== false ||
                    strpos(strtolower($item["direccion"] ?? ""), $searchLower) !== false;
            });
        }
$this->viewData["pacientes"] = array_values($pacientes);
$this->viewData["showCrudActions"] = $showCrudActions;
$this->viewData["searchValue"] = $search;
$this->viewData["success"] = "";
$this->viewData["error"] = "";

$status = trim(strval($_GET["status"] ?? ""));

if ($status === "creado") {
    $this->viewData["success"] =
        "El paciente fue registrado correctamente.";
} elseif ($status === "actualizado") {
    $this->viewData["success"] =
        "El paciente fue actualizado correctamente.";
} elseif ($status === "eliminado") {
    $this->viewData["success"] =
        "El paciente fue eliminado correctamente.";
} elseif ($status === "no_encontrado") {
    $this->viewData["error"] =
        "El paciente que intentas eliminar no existe.";
} elseif ($status === "error_eliminar") {
    $this->viewData["error"] =
        "No fue posible eliminar el paciente. Puede tener citas registradas.";
}

Renderer::render("pacientes", $this->viewData);
    }

    /**
     * Valida el formato de la identidad hondurenya: exactamente 13 digitos numericos.
     */
    private function isIdentidadValida(string $identidad): bool
    {
        return preg_match('/^\d{13}$/', $identidad) === 1;
    }

    /**
     * Valida el formato del telefono hondurenyo: exactamente 8 digitos numericos.
     */
    private function isTelefonoValido(string $telefono): bool
    {
        return preg_match('/^\d{8}$/', $telefono) === 1;
    }

    /**
     * Valida que la fecha de nacimiento no sea futura y sea razonable.
     */
    private function isFechaNacimientoValida(?string $fecha): bool
    {
        if ($fecha === null || $fecha === "") {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$dt) {
            return false;
        }
        $hoy = new \DateTime('today');
        if ($dt > $hoy) {
            return false;
        }
        $minimo = new \DateTime('1900-01-01');
        if ($dt < $minimo) {
            return false;
        }
        return true;
    }

    private function create(): void
    {
        $this->authorizeCrud();

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $identidad = \Utilities\Validators::sanitizeAlphaNum($_POST["identidad"] ?? "");
            $nombres = \Utilities\Validators::sanitizeString($_POST["nombres"] ?? "");
            $apellidos = \Utilities\Validators::sanitizeString($_POST["apellidos"] ?? "");
            $fechaNacimiento = \Utilities\Validators::sanitizeDate($_POST["fecha_nacimiento"] ?? "");
            $telefono = \Utilities\Validators::sanitizeString($_POST["telefono"] ?? "");
            $direccion = \Utilities\Validators::sanitizeString($_POST["direccion"] ?? "");

            // 1) Campos obligatorios
            if ($identidad === "" || $nombres === "" || $apellidos === "" || $telefono === "") {
                $this->viewData["error"] = "Todos los campos obligatorios deben ser completados.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            // 2) Formato de identidad: exactamente 13 digitos numericos
            if (!$this->isIdentidadValida($identidad)) {
                $this->viewData["error"] = "La identidad debe contener exactamente 13 digitos numericos, sin letras ni espacios.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            // 3) Formato de telefono: exactamente 8 digitos numericos
            if (!$this->isTelefonoValido($telefono)) {
                $this->viewData["error"] = "El telefono debe contener exactamente 8 digitos numericos, sin letras ni espacios.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            // 4) Fecha de nacimiento valida (no futura y razonable)
            if (!$this->isFechaNacimientoValida($fechaNacimiento)) {
                $this->viewData["error"] = "La fecha de nacimiento no es valida: no puede estar vacia ni ser una fecha futura.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            // 5) La identidad no se puede repetir entre pacientes
            if (DaoPacientes::existsIdentidad($identidad)) {
                $this->viewData["error"] = "Ya existe un paciente registrado con esa identidad.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            // 6) El telefono es unico por persona: no se puede repetir
            if (DaoPacientes::existsTelefono($telefono)) {
                $this->viewData["error"] = "Ya existe un paciente registrado con ese numero de telefono.";
                Renderer::render("paciente_create", $this->viewData);
                return;
            }

            DaoPacientes::insertPaciente(
                $identidad,
                $nombres,
                $apellidos,
                $fechaNacimiento,
                $telefono,
                $direccion
            );

            Site::redirectTo(
                "index.php?page=PacientesController&action=index&status=creado"
);
            exit;
        }

        Renderer::render("paciente_create", []);
    }

    private function authorizeCrud(): void
    {
        $userId = Security::getUserId();
        $isAdmin = $userId === 1 || Security::isInRol($userId, 1);

        if (!Security::isAuthorized($userId, 'PacientesController', 'CTR') && !$isAdmin) {
            Site::redirectTo("index.php?page=PacientesController&action=index");
            exit;
        }
    }

    private function edit(): void
    {
        $this->authorizeCrud();

        $id = \Utilities\Validators::sanitizeId($_GET["id"] ?? 0);

        if ($id === null || $id <= 0) {
            Site::redirectTo("index.php?page=PacientesController&action=index");
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $identidad = \Utilities\Validators::sanitizeAlphaNum($_POST["identidad"] ?? "");
            $nombres = \Utilities\Validators::sanitizeString($_POST["nombres"] ?? "");
            $apellidos = \Utilities\Validators::sanitizeString($_POST["apellidos"] ?? "");
            $fechaNacimiento = \Utilities\Validators::sanitizeDate($_POST["fecha_nacimiento"] ?? "");
            $telefono = \Utilities\Validators::sanitizeString($_POST["telefono"] ?? "");
            $direccion = \Utilities\Validators::sanitizeString($_POST["direccion"] ?? "");

            // 1) Campos obligatorios
            if ($identidad === "" || $nombres === "" || $apellidos === "" || $telefono === "") {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "Todos los campos obligatorios deben ser completados."]);
                return;
            }

            // 2) Formato de identidad: exactamente 13 digitos numericos
            if (!$this->isIdentidadValida($identidad)) {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "La identidad debe contener exactamente 13 digitos numericos, sin letras ni espacios."]);
                return;
            }

            // 3) Formato de telefono: exactamente 8 digitos numericos
            if (!$this->isTelefonoValido($telefono)) {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "El telefono debe contener exactamente 8 digitos numericos, sin letras ni espacios."]);
                return;
            }

            // 4) Fecha de nacimiento valida
            if (!$this->isFechaNacimientoValida($fechaNacimiento)) {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "La fecha de nacimiento no es valida: no puede estar vacia ni ser una fecha futura."]);
                return;
            }

            // 5) La identidad no se puede repetir en otro paciente
            if (DaoPacientes::existsIdentidad($identidad, $id)) {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "Ya existe otro paciente con esa identidad."]);
                return;
            }

            // 6) El telefono no se puede repetir en otro paciente
            if (DaoPacientes::existsTelefono($telefono, $id)) {
                $paciente = DaoPacientes::getPacienteById($id);
                Renderer::render("paciente_edit", ["paciente" => $paciente, "error" => "Ya existe otro paciente con ese numero de telefono."]);
                return;
            }

            DaoPacientes::updatePaciente(
                $id,
                $identidad,
                $nombres,
                $apellidos,
                $fechaNacimiento,
                $telefono,
                $direccion
            );

            Site::redirectTo(
                "index.php?page=PacientesController&action=index&status=actualizado"
);
            exit;
        }

        $paciente = DaoPacientes::getPacienteById($id);

        Renderer::render(
            "paciente_edit",
            ["paciente" => $paciente]
        );
    }

    private function delete(): void
{
    $this->authorizeCrud();

    $id = \Utilities\Validators::sanitizeId(
        $_GET["id"] ?? 0
    );

    if ($id === null || $id <= 0) {
        Site::redirectTo(
            "index.php?page=PacientesController&action=index&status=no_encontrado"
        );
        exit;
    }

    $paciente = DaoPacientes::getPacienteById($id);

    if (!$paciente) {
        Site::redirectTo(
            "index.php?page=PacientesController&action=index&status=no_encontrado"
        );
        exit;
    }

    try {
        DaoPacientes::deletePaciente($id);

        Site::redirectTo(
            "index.php?page=PacientesController&action=index&status=eliminado"
        );
        exit;
    } catch (\Throwable $error) {
        error_log(
            "Error al eliminar paciente ID {$id}: " .
            $error->getMessage()
        );

        Site::redirectTo(
            "index.php?page=PacientesController&action=index&status=error_eliminar"
        );
        exit;
    }
    }
}