<?php

namespace Controllers;

use Dao\Atenciones as DaoAtenciones;
use Dao\Citas as DaoCitas;
use Dao\Medicamentos as DaoMedicamentos;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class AtencionController extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged()) {
            Site::redirectTo("index.php?page=Sec_Login");
            exit;
        }

        $action = trim(strval($_GET["action"] ?? "create"));

        switch ($action) {
            case "create":
                $this->create();
                break;
            case "detalle":
                $this->detalle();
                break;
            default:
                $this->create();
                break;
        }
    }

    private function create(): void
    {
        $citaId = intval($_GET["cita_id"] ?? $_POST["cita_id"] ?? 0);
        $cita = DaoCitas::getCitaById($citaId);

        if (!$cita) {
            Renderer::render("atencion_create", [
                "error" => "La cita indicada no existe.",
                "cita" => [],
                "medicamentos" => [],
                "old" => $this->oldData(),
            ]);
            return;
        }

        $atencionExistente = DaoAtenciones::getAtencionByCita($citaId);
        if ($atencionExistente) {
            Site::redirectTo("index.php?page=AtencionController&action=detalle&id=" . intval($atencionExistente["id"]));
            exit;
        }

        $medicamentos = DaoMedicamentos::getMedicamentosDisponibles();
        $error = "";
        $old = $this->oldData();

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $diagnostico = trim(strval($_POST["diagnostico"] ?? ""));
            $tratamiento = trim(strval($_POST["tratamiento"] ?? ""));
            $observaciones = trim(strval($_POST["observaciones"] ?? ""));

            $old = [
                "diagnostico" => htmlspecialchars($diagnostico),
                "tratamiento" => htmlspecialchars($tratamiento),
                "observaciones" => htmlspecialchars($observaciones),
            ];

            if ($diagnostico === "") {
                $error = "El diagnóstico no puede estar vacío.";
            } elseif ($tratamiento === "") {
                $error = "El tratamiento no puede estar vacío.";
            } elseif (intval($cita["estado_id"] ?? 0) === 3) {
                $error = "La cita ya está completada.";
            } elseif (intval($cita["estado_id"] ?? 0) === 4) {
                $error = "No se puede atender una cita cancelada.";
            }

            $items = $this->leerMedicamentosPost();

            if ($error === "") {
                foreach ($items as $item) {
                    $med = DaoMedicamentos::getMedicamentoById($item["medicamento_id"]);
                    if (!$med || intval($med["activo"] ?? 0) !== 1) {
                        $error = "Uno de los medicamentos seleccionados no está disponible.";
                        break;
                    }
                    if (!DaoMedicamentos::haySuficiente($item["medicamento_id"], $item["cantidad"])) {
                        $error = "No hay suficiente existencia para: " . ($med["nombre"] ?? "medicamento");
                        break;
                    }
                }
            }

            if ($error === "") {
                $atencionId = DaoAtenciones::insertAtencion(
                    $citaId,
                    intval($cita["paciente_id"]),
                    intval($cita["medico_id"]),
                    $diagnostico,
                    $tratamiento,
                    $observaciones
                );

                foreach ($items as $item) {
                    DaoAtenciones::insertMedicamentoAtencion(
                        $atencionId,
                        $item["medicamento_id"],
                        $item["cantidad"],
                        $item["dosis"],
                        $item["frecuencia"],
                        $item["duracion"]
                    );

                    DaoMedicamentos::descontarExistencias($item["medicamento_id"], $item["cantidad"]);
                }

                DaoCitas::updateCita(
                    $citaId,
                    intval($cita["paciente_id"]),
                    intval($cita["medico_id"]),
                    3,
                    strval($cita["fecha_hora"])
                );

                Site::redirectTo("index.php?page=AtencionController&action=detalle&id=" . $atencionId . "&status=guardado");
                exit;
            }
        }

        Renderer::render("atencion_create", [
            "error" => $error,
            "cita" => $cita,
            "medicamentos" => $medicamentos,
            "old" => $old,
        ]);
    }

    private function detalle(): void
    {
        $id = intval($_GET["id"] ?? 0);
        $atencion = DaoAtenciones::getAtencionById($id);

        if (!$atencion) {
            Site::redirectTo("index.php?page=CitasController&action=index");
            exit;
        }

        Renderer::render("atencion_detalle", [
            "atencion" => $atencion,
            "medicamentos" => DaoAtenciones::getMedicamentosByAtencion($id),
            "success" => (($_GET["status"] ?? "") === "guardado") ? "Atención médica guardada correctamente. La cita fue marcada como completada." : "",
        ]);
    }

    private function leerMedicamentosPost(): array
    {
        $ids = $_POST["medicamento_id"] ?? [];
        $cantidades = $_POST["cantidad"] ?? [];
        $dosis = $_POST["dosis"] ?? [];
        $frecuencias = $_POST["frecuencia"] ?? [];
        $duraciones = $_POST["duracion"] ?? [];

        $items = [];

        for ($i = 0; $i < count($ids); $i++) {
            $medicamentoId = intval($ids[$i] ?? 0);
            $cantidad = intval($cantidades[$i] ?? 0);

            if ($medicamentoId <= 0 && $cantidad <= 0) {
                continue;
            }

            if ($medicamentoId <= 0 || $cantidad <= 0) {
                continue;
            }

            $items[] = [
                "medicamento_id" => $medicamentoId,
                "cantidad" => $cantidad,
                "dosis" => trim(strval($dosis[$i] ?? "No indicado")),
                "frecuencia" => trim(strval($frecuencias[$i] ?? "No indicado")),
                "duracion" => trim(strval($duraciones[$i] ?? "No indicado")),
            ];
        }

        return $items;
    }

    private function oldData(): array
    {
        return [
            "diagnostico" => "",
            "tratamiento" => "",
            "observaciones" => "",
        ];
    }
}
