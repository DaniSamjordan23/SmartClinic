<?php
namespace Controllers;

use Views\Renderer;
use Dao\MensajesContacto as DaoMensajes;
use Utilities\Security;
use Utilities\Site;
use Utilities\Validators;

class MensajesController extends PublicController
{
    private array $viewData = [];

    public function run(): void
    {
        $this->authorize();

        $action = $_GET["action"] ?? "index";
        $action = trim(strval($action));

        switch ($action) {
            case "marcarLeido":
                $this->marcarLeido();
                break;

            case "delete":
                $this->delete();
                break;

            case "index":
            default:
                $this->index();
                break;
        }
    }

    private function authorize(): void
    {
        $userId = Security::getUserId();
        if (!Security::isLogged() || !Security::isAuthorized($userId, 'MensajesController', 'CTR')) {
            Site::redirectTo("index.php?page=HomeController");
            exit;
        }
    }

    private function index(): void
    {
        $this->viewData["mensajes"] = DaoMensajes::getAllMensajes();
        $this->viewData["totalNoLeidos"] = DaoMensajes::countNoLeidos();
        Renderer::render("mensajes", $this->viewData);
    }

    private function marcarLeido(): void
    {
        $id = Validators::sanitizeId($_GET["id"] ?? 0);

        if ($id !== null && $id > 0) {
            DaoMensajes::marcarLeido($id);
        }

        Site::redirectTo("index.php?page=MensajesController&action=index");
        exit;
    }

    private function delete(): void
    {
        $id = Validators::sanitizeId($_GET["id"] ?? 0);

        if ($id !== null && $id > 0) {
            DaoMensajes::deleteMensaje($id);
        }

        Site::redirectTo("index.php?page=MensajesController&action=index");
        exit;
    }
}
