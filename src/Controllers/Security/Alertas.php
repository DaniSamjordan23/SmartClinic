<?php

namespace Controllers\Security;

use Controllers\PrivateController;
use Dao\Security\LoginAlertas;
use Utilities\Security;
use Views\Renderer;

class Alertas extends PrivateController
{
    private array $viewData = [];

    public function run(): void
    {
        /*
         * Solo los usuarios que pertenecen al rol
         * Administrador pueden entrar.
         */
        if (!Security::isInRol(
            Security::getUserId(),
            1
        )) {
            throw new \Controllers\PrivateNoAuthException();
        }

        /*
         * Procesa las acciones de los botones.
         */
        $action = $_GET["action"] ?? "";
        $alertaId = intval(
            $_GET["id"] ?? 0
        );

        if (
            $action === "review"
            && $alertaId > 0
        ) {
            LoginAlertas::markAsReviewed(
                $alertaId
            );

            \Utilities\Site::redirectTo(
                "index.php?page=Security_Alertas"
            );

            return;
        }

        if (
            $action === "delete"
            && $alertaId > 0
        ) {
            LoginAlertas::deleteAlert(
                $alertaId
            );

            \Utilities\Site::redirectTo(
                "index.php?page=Security_Alertas"
            );

            return;
        }

        $alerts = LoginAlertas::getAllAlerts();

        foreach ($alerts as &$alert) {
            $alert["estadoTexto"] =
                $alert["alertaEstado"] === "REV"
                    ? "Revisada"
                    : "Nueva";

            $alert["estadoClase"] =
                $alert["alertaEstado"] === "REV"
                    ? "badge-revisada"
                    : "badge-nueva";
        }

        unset($alert);

        $this->viewData["alerts"] = $alerts;
        $this->viewData["totalAlerts"] =
            count($alerts);

        Renderer::render(
            "security/alertas",
            $this->viewData
        );
    }
}