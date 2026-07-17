<?php

namespace Controllers;

use Views\Renderer;
use Dao\Medicos as DaoMedicos;
use Dao\Especialidad as DaoEspecialidad;
use Utilities\Security;
use Utilities\Site;

class MedicosController extends PublicController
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
        $search = \Utilities\Validators::sanitizeString(
            $_GET["search"] ?? ""
        );

        $especialidad = \Utilities\Validators::sanitizeString(
            $_GET["especialidad"] ?? ""
        );

        $medicos = DaoMedicos::getAllMedicos();

        if ($search !== "" || $especialidad !== "") {
            $searchLower = strtolower($search);
            $especialidadLower = strtolower($especialidad);

            $medicos = array_filter(
                $medicos,
                function ($item) use ($searchLower, $especialidadLower) {
                    $matchSearch = $searchLower === ""
                        || strpos(
                            strtolower($item["nombres"] ?? ""),
                            $searchLower
                        ) !== false
                        || strpos(
                            strtolower($item["apellidos"] ?? ""),
                            $searchLower
                        ) !== false
                        || strpos(
                            strtolower($item["nombre_especialidad"] ?? ""),
                            $searchLower
                        ) !== false
                        || strpos(
                            strtolower($item["num_colegiatura"] ?? ""),
                            $searchLower
                        ) !== false;

                    $matchEspecialidad = $especialidadLower === ""
                        || strpos(
                            strtolower(
                                $item["nombre_especialidad"] ?? ""
                            ),
                            $especialidadLower
                        ) !== false;

                    return $matchSearch && $matchEspecialidad;
                }
            );
        }

        $this->viewData["medicos"] = array_values($medicos);

        $this->viewData["showCrudActions"] = Security::isAuthorized(
            Security::getUserId(),
            "MedicosController",
            "CTR"
        );

        $this->viewData["canSchedule"] =
            Security::isLogged()
            && !$this->viewData["showCrudActions"];

        $this->viewData["searchValue"] = $search;
        $this->viewData["especialidadFilter"] = $especialidad;

        /*
         * Mensajes relacionados con la eliminación.
         * Estos valores serán enviados a medicos.view.tpl.
         */
        $this->viewData["error"] = "";
        $this->viewData["success"] = "";

        $deleteStatus = trim(
            strval($_GET["delete_status"] ?? "")
        );

        if ($deleteStatus === "has_citas") {
            $this->viewData["error"] =
                "No se puede eliminar este médico porque tiene citas registradas.";
        } elseif ($deleteStatus === "not_found") {
            $this->viewData["error"] =
                "El médico que intentas eliminar no existe.";
        } elseif ($deleteStatus === "error") {
            $this->viewData["error"] =
                "No fue posible eliminar el médico. Inténtalo nuevamente.";
        } elseif ($deleteStatus === "deleted") {
            $this->viewData["success"] =
                "El médico fue eliminado correctamente.";
        }

        $especialidades = DaoEspecialidad::getAllEspecialidades();

        $this->viewData["especialidades"] = array_merge(
            [
                [
                    "id" => 0,
                    "nombre_especialidad" => "Todas",
                    "selected" => $especialidad === "",
                ],
            ],
            array_map(
                function ($especialidadItem) use ($especialidad) {
                    $especialidadItem["selected"] =
                        strcasecmp(
                            $especialidadItem["nombre_especialidad"],
                            $especialidad
                        ) === 0;

                    return $especialidadItem;
                },
                $especialidades
            )
        );

        Renderer::render("medicos", $this->viewData);
    }

    private function create(): void
    {
        $this->authorizeCrud();

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $especialidadId = \Utilities\Validators::sanitizeId(
                $_POST["especialidad_id"] ?? 0
            );

            $nombres = $this->normalizePersonName(
                \Utilities\Validators::sanitizeString(
                    $_POST["nombres"] ?? ""
                )
            );

            $apellidos = $this->normalizePersonName(
                \Utilities\Validators::sanitizeString(
                    $_POST["apellidos"] ?? ""
                )
            );

            $numColegiatura = $this->normalizeColegiatura(
                \Utilities\Validators::sanitizeString(
                    $_POST["num_colegiatura"] ?? ""
                )
            );

            $telefono = trim(
                \Utilities\Validators::sanitizeString(
                    $_POST["telefono"] ?? ""
                )
            );

            $errorMessage = $this->validateMedicoData(
                $especialidadId,
                $nombres,
                $apellidos,
                $numColegiatura,
                $telefono
            );

            if ($errorMessage !== null) {
                Renderer::render(
                    "medico_create",
                    [
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId ?? 0)
                            ),
                        "error" => $errorMessage,
                    ]
                );
                return;
            }

            if (DaoMedicos::existsColegiatura($numColegiatura)) {
                Renderer::render(
                    "medico_create",
                    [
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId)
                            ),
                        "error" =>
                            "Ya existe un médico registrado con ese número de colegiatura.",
                    ]
                );
                return;
            }

            if (DaoMedicos::existsTelefono($telefono)) {
                Renderer::render(
                    "medico_create",
                    [
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId)
                            ),
                        "error" =>
                            "Ya existe un médico registrado con ese número de teléfono.",
                    ]
                );
                return;
            }

            DaoMedicos::insertMedico(
                intval($especialidadId),
                $nombres,
                $apellidos,
                $numColegiatura,
                $telefono
            );

            Site::redirectTo(
                "index.php?page=MedicosController&action=index"
            );
            exit;
        }

        Renderer::render(
            "medico_create",
            [
                "especialidades" =>
                    $this->getEspecialidadesWithSelected(),
            ]
        );
    }

    private function authorizeCrud(): void
    {
        if (
            !Security::isAuthorized(
                Security::getUserId(),
                "MedicosController",
                "CTR"
            )
        ) {
            Site::redirectTo(
                "index.php?page=MedicosController&action=index"
            );
            exit;
        }
    }

    private function edit(): void
    {
        $this->authorizeCrud();

        $id = \Utilities\Validators::sanitizeId(
            $_GET["id"] ?? 0
        );

        if ($id === null || $id <= 0) {
            Site::redirectTo(
                "index.php?page=MedicosController&action=index"
            );
            exit;
        }

        $medicoActual = DaoMedicos::getMedicoById($id);

        if (!$medicoActual) {
            Site::redirectTo(
                "index.php?page=MedicosController&action=index"
            );
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $especialidadId = \Utilities\Validators::sanitizeId(
                $_POST["especialidad_id"] ?? 0
            );

            $nombres = $this->normalizePersonName(
                \Utilities\Validators::sanitizeString(
                    $_POST["nombres"] ?? ""
                )
            );

            $apellidos = $this->normalizePersonName(
                \Utilities\Validators::sanitizeString(
                    $_POST["apellidos"] ?? ""
                )
            );

            $numColegiatura = $this->normalizeColegiatura(
                \Utilities\Validators::sanitizeString(
                    $_POST["num_colegiatura"] ?? ""
                )
            );

            $telefono = trim(
                \Utilities\Validators::sanitizeString(
                    $_POST["telefono"] ?? ""
                )
            );

            $errorMessage = $this->validateMedicoData(
                $especialidadId,
                $nombres,
                $apellidos,
                $numColegiatura,
                $telefono
            );

            if ($errorMessage !== null) {
                Renderer::render(
                    "medico_edit",
                    [
                        "medico" => $medicoActual,
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId ?? 0)
                            ),
                        "error" => $errorMessage,
                    ]
                );
                return;
            }

            if (
                DaoMedicos::existsColegiatura(
                    $numColegiatura,
                    intval($id)
                )
            ) {
                Renderer::render(
                    "medico_edit",
                    [
                        "medico" => $medicoActual,
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId)
                            ),
                        "error" =>
                            "Ya existe otro médico con ese número de colegiatura.",
                    ]
                );
                return;
            }

            if (
                DaoMedicos::existsTelefono(
                    $telefono,
                    intval($id)
                )
            ) {
                Renderer::render(
                    "medico_edit",
                    [
                        "medico" => $medicoActual,
                        "especialidades" =>
                            $this->getEspecialidadesWithSelected(
                                intval($especialidadId)
                            ),
                        "error" =>
                            "Ya existe otro médico con ese número de teléfono.",
                    ]
                );
                return;
            }

            DaoMedicos::updateMedico(
                intval($id),
                intval($especialidadId),
                $nombres,
                $apellidos,
                $numColegiatura,
                $telefono
            );

            Site::redirectTo(
                "index.php?page=MedicosController&action=index"
            );
            exit;
        }

        Renderer::render(
            "medico_edit",
            [
                "medico" => $medicoActual,
                "especialidades" =>
                    $this->getEspecialidadesWithSelected(
                        intval(
                            $medicoActual["especialidad_id"] ?? 0
                        )
                    ),
            ]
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
                "index.php?page=MedicosController&action=index&delete_status=not_found"
            );
            exit;
        }

        $medico = DaoMedicos::getMedicoById($id);

        if (!$medico) {
            Site::redirectTo(
                "index.php?page=MedicosController&action=index&delete_status=not_found"
            );
            exit;
        }

        try {
            /*
             * El DAO devuelve:
             * 0 = No se eliminó porque tiene citas.
             * 1 = Médico eliminado correctamente.
             */
            $resultado = DaoMedicos::deleteMedico($id);

            if ($resultado === 0) {
                Site::redirectTo(
                    "index.php?page=MedicosController&action=index&delete_status=has_citas"
                );
                exit;
            }

            Site::redirectTo(
                "index.php?page=MedicosController&action=index&delete_status=deleted"
            );
            exit;
        } catch (\PDOException $e) {
            /*
             * Protección adicional por si ocurre
             * otro error relacionado con la base de datos.
             */
            error_log(
                "Error al eliminar médico ID {$id}: "
                . $e->getMessage()
            );

            Site::redirectTo(
                "index.php?page=MedicosController&action=index&delete_status=error"
            );
            exit;
        }
    }

    private function validateMedicoData(
        ?int $especialidadId,
        string $nombres,
        string $apellidos,
        string $numColegiatura,
        string $telefono
    ): ?string {
        if ($especialidadId === null || $especialidadId <= 0) {
            return "Selecciona una especialidad.";
        }

        if (!$this->especialidadExists($especialidadId)) {
            return "La especialidad seleccionada no es válida.";
        }

        if ($nombres === "") {
            return "Completa el campo Nombres.";
        }

        if (!$this->isValidPersonName($nombres)) {
            return "El campo Nombres solo puede contener letras, espacios, apóstrofes y guiones.";
        }

        if ($apellidos === "") {
            return "Completa el campo Apellidos.";
        }

        if (!$this->isValidPersonName($apellidos)) {
            return "El campo Apellidos solo puede contener letras, espacios, apóstrofes y guiones.";
        }

        if ($numColegiatura === "") {
            return "Completa el campo N.° de Colegiatura.";
        }

        if (!$this->isValidColegiatura($numColegiatura)) {
            return "El número de colegiatura debe iniciar con MED- y continuar únicamente con números. Ejemplo: MED-12345.";
        }

        if ($telefono === "") {
            return "Completa el campo Teléfono.";
        }

        if (!$this->isValidPhone($telefono)) {
            return "El teléfono debe contener exactamente 8 números.";
        }

        return null;
    }

    private function isValidPersonName(string $value): bool
    {
        $length = mb_strlen($value);

        if ($length < 2 || $length > 60) {
            return false;
        }

        return preg_match(
            "/^[\p{L}]+(?:[ '\-][\p{L}]+)*$/u",
            $value
        ) === 1;
    }

    private function isValidColegiatura(string $value): bool
    {
        return preg_match(
            "/^MED-[0-9]+$/",
            $value
        ) === 1;
    }

    private function isValidPhone(string $value): bool
    {
        return preg_match(
            "/^[0-9]{8}$/",
            $value
        ) === 1;
    }

    private function normalizePersonName(string $value): string
    {
        $value = trim($value);

        return preg_replace(
            "/\s+/u",
            " ",
            $value
        ) ?? "";
    }

    private function normalizeColegiatura(string $value): string
    {
        $value = strtoupper(trim($value));

        if ($value === "") {
            return "";
        }

        // Eliminar espacios internos.
        $value = preg_replace(
            "/\\s+/",
            "",
            $value
        ) ?? $value;

        // Si escribe solo números, agregar MED-.
        if (preg_match("/^[0-9]+$/", $value)) {
            return "MED-" . $value;
        }

        // Normalizar med-123, MED123 o med123.
        if (
            preg_match(
                "/^MED-?([0-9]+)$/",
                $value,
                $matches
            )
        ) {
            return "MED-" . $matches[1];
        }

        return $value;
    }

    private function especialidadExists(
        int $especialidadId
    ): bool {
        $especialidades =
            DaoEspecialidad::getAllEspecialidades();

        foreach ($especialidades as $especialidad) {
            if (
                intval($especialidad["id"] ?? 0)
                === $especialidadId
            ) {
                return true;
            }
        }

        return false;
    }

    private function getEspecialidadesWithSelected(
        int $selectedId = 0
    ): array {
        $especialidades =
            DaoEspecialidad::getAllEspecialidades();

        foreach ($especialidades as &$especialidad) {
            $especialidad["selected"] =
                intval($especialidad["id"] ?? 0)
                === $selectedId;
        }

        unset($especialidad);

        return $especialidades;
    }
}
