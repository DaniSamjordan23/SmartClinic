<?php

namespace Controllers\Security;

use Controllers\PrivateController;
use Dao\Security\GeneralAlertas;
use Utilities\Security;
use Views\Renderer;

class Alertas extends PrivateController
{
    private array $viewData = [];

    public function run(): void
    {
        if (!Security::isInRol(Security::getUserId(), 1)) {
            throw new \Controllers\PrivateNoAuthException();
        }

        $action = $_GET["action"] ?? "";
        $alertId = intval($_GET["id"] ?? 0);

        if ($alertId > 0 && in_array($action, ["review", "delete"], true)) {
            if ($action === "review") {
                GeneralAlertas::markAsReviewed($alertId);
            } else {
                GeneralAlertas::deleteAlert($alertId);
            }

            \Utilities\Site::redirectTo("index.php?page=Security_Alertas");
            return;
        }

        // Las citas se revisan al abrir la pantalla. No requiere pagos ni tareas programadas.
        GeneralAlertas::generateAppointmentAlerts();

        $alerts = GeneralAlertas::getAllAlerts();
        $newCount = 0;

        foreach ($alerts as &$alert) {
            $isReviewed = ($alert["alertaEstado"] ?? "NUE") === "REV";
            $alert["estadoTexto"] = $isReviewed ? "Revisada" : "Nueva";
            $alert["estadoClase"] = $isReviewed ? "badge-revisada" : "badge-nueva";
            $alert["tipoClase"] = "tipo-" . strtolower($alert["alertaTipo"] ?? "SISTEMA");

            if (!$isReviewed) {
                $newCount++;
            }
        }
        unset($alert);

        $this->viewData["alerts"] = $alerts;
        $this->viewData["totalAlerts"] = count($alerts);
        $this->viewData["newAlerts"] = $newCount;

        Renderer::render("security/alertas", $this->viewData);
    }
}
