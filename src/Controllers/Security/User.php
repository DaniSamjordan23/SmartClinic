<?php

namespace Controllers\Security;

use Controllers\PrivateController;
use Views\Renderer;
use Dao\Security\Users as DaoUsers;
use Dao\Security\Security as DaoSecurity;
use Dao\Security\Roles as DaoRoles;
use Dao\Security\GeneralAlertas;
use Utilities\Site;
use Utilities\Validators;

// CRUD de usuario del sistema
class User extends PrivateController
{
    private $viewData = [];
    private $mode = "DSP";

    private $modeDescriptions = [
        "DSP" => "Detalle del Usuario %s",
        "INS" => "Nuevo Usuario",
        "UPD" => "Editar Usuario %s",
        "DEL" => "Eliminar Usuario %s"
    ];

    private $readonly = "";
    private $showCommitBtn = true;

    private $user = [
        "usercod" => 0,
        "username" => "",
        "useremail" => "",
        "userpswd" => "",
        "userfching" => "",
        "userpswdest" => "ACT",
        "userpswdexp" => "",
        "userest" => "ACT",
        "useractcod" => "",
        "userpswdchg" => "",
        "usertipo" => "NOR",
        "rolId" => 0
    ];

    // =============================
    // RUN
    // =============================
    public function run(): void
    {
        // Orquesta carga, validaciaIn y guardado del formulario de usuario
        try {
            $this->getData();
            if ($this->isPostBack() && $this->validateData()) {
                $this->handlePost();
            }
            $this->setViewData();
            Renderer::render("security/user", $this->viewData);
        } catch (\Exception $ex) {
            Site::redirectToWithMsg(
                "index.php?page=Security_Users",
                $ex->getMessage()
            );
        }
    }

    // =============================
    // GETDATA
    // =============================
    private function getData()
    {
        // Carga datos iniciales segaUn modo y usuario objetivo
        $this->mode = \Utilities\Validators::sanitizeAlphaNum($_GET["mode"] ?? "NOF");

        if (!isset($this->modeDescriptions[$this->mode])) {
            throw new \Exception("Modo inválido");
        }

        $this->readonly = ($this->mode === "DEL" || $this->mode === "DSP") ? "readonly" : "";
        $this->showCommitBtn = $this->mode !== "DSP";

        if ($this->mode === "INS") {
            $this->user = [
                "usercod" => 0,
                "username" => "",
                "useremail" => "",
                "userpswd" => "",
                "userfching" => "",
                "userpswdest" => "ACT",
                "userpswdexp" => "",
                "userest" => "ACT",
                "useractcod" => "",
                "userpswdchg" => "",
                "usertipo" => "NOR",
                "rolId" => 0
            ];
        } else {
            $id = \Utilities\Validators::sanitizeId($_GET["id"] ?? 0);
            if ($id === null) {
                throw new \Exception("ID de usuario inválido");
            }
            $userData = DaoUsers::getUserById($id);
            if (!$userData) {
                throw new \Exception("Usuario no encontrado");
            }
            $this->user = array_merge($this->user, $userData);
        }
    }

    /**
     * Devuelve true si el usuario logueado esta editando su propio perfil
     * Usa $_SESSION["login"]["userId"] guardado por Utilities\Security::login()
     */
    // =============================
    // ISEDITINGSELF
    // =============================
    private function isEditingSelf(): bool
    {
        $loggedUserId = \Utilities\Security::getUserId();
        return intval($this->user["usercod"]) === intval($loggedUserId);
    }

    // =============================
    // VALIDATEDATA
    // =============================
    private function validateData(): bool
    {
        // Valida entradas y aplica restricciones de autoediciaIn
        $errors = [];

        $this->user["usercod"] = \Utilities\Validators::sanitizeInt($_POST["usercod"] ?? 0);
        $this->user["username"] = \Utilities\Validators::sanitizeString($_POST["username"] ?? "");
        $this->user["useractcod"] = "admin";
        $this->user["userfching"] = date("Y-m-d H:i:s");
        $this->user["userpswdexp"] = date("Y-m-d H:i:s", strtotime("+90 days"));

        // Email: solo editable en INS, en UPD/DEL se conserva el de la BD
        if ($this->mode === "INS") {
            $this->user["useremail"] = \Utilities\Validators::sanitizeEmail($_POST["useremail"] ?? "");
        }

        // En eliminar, los selects están deshabilitados y no se envían por POST.
        // Se conservan el estado y el rol que ya fueron cargados desde la BD.
        if ($this->mode === "DEL") {
            // No modificar los datos del usuario antes de eliminarlo.
        } elseif ($this->isEditingSelf() && $this->mode === "UPD") {
            $currentData = DaoUsers::getUserById($this->user["usercod"]);
            $this->user["userest"] = $currentData["userest"];
            $this->user["usertipo"] = $currentData["usertipo"];
        } else {
            $this->user["userest"] = \Utilities\Validators::sanitizeAlphaNum($_POST["userest"] ?? "ACT");
            $this->user["rolId"] = \Utilities\Validators::sanitizeInt($_POST["rolId"] ?? 0) ?? 0;

            $selectedRole = DaoRoles::getRoleByNumericId(intval($this->user["rolId"]));
            if ($selectedRole && strtoupper(trim($selectedRole["rolStatus"] ?? "")) === "ACT") {
                $this->user["usertipo"] = $this->buildUserTypeCode($selectedRole["rolNombre"] ?? "");
            } else {
                $this->user["usertipo"] = "";
            }
        }

        if ($this->mode === "INS") {
            $this->user["userpswd"] = trim($_POST["userpswd"] ?? "");
        }

        if (\Utilities\Validators::IsEmpty($this->user["username"]))
            $errors["username_error"] = "Nombre requerido";
        if ($this->mode === "INS" && ($this->user["useremail"] === null || \Utilities\Validators::IsEmpty($this->user["useremail"])))
            $errors["useremail_error"] = "Email requerido";
        if ($this->mode === "INS" && \Utilities\Validators::IsEmpty($this->user["userpswd"]))
            $errors["userpswd_error"] = "Password requerido";
        if (!in_array($this->user["userest"], ["ACT", "INA"]))
            $errors["userest_error"] = "Estado inválido";
        if ($this->mode !== "DEL" && (!$this->isEditingSelf() || $this->mode !== "UPD")) {
            if (intval($this->user["rolId"] ?? 0) <= 0 || $this->user["usertipo"] === "") {
                $errors["usertipo_error"] = "Seleccione un rol válido";
            }
        }

        if (count($errors) > 0) {
            foreach ($errors as $k => $v) {
                $this->user[$k] = $v;
            }
            return false;
        }
        return true;
    }

    // =============================
    // HANDLEPOST
    // =============================
    private function handlePost()
    {
        // Ejecuta accion INS/UPD/DEL segaUn modo
        switch ($this->mode) {
            case "INS":
                $hashedPswd = \Dao\Security\Security::hashPasswordPublic($this->user["userpswd"]);
                $now = date("Y-m-d H:i:s");
                $newId = DaoUsers::insertUser(
                    $this->user["username"],
                    $this->user["useremail"],
                    $hashedPswd,
                    $this->user["userfching"],
                    $this->user["userpswdest"],
                    $this->user["userpswdexp"],
                    $this->user["userest"],
                    $this->user["useractcod"],
                    $now,  // userpswdchg should be datetime, not password hash
                    $this->user["usertipo"]
                );
                $this->assignRole(intval($newId), intval($this->user["rolId"]));
                GeneralAlertas::insertAlert(
                    "USUARIO",
                    "Usuario creado",
                    "Se creó la cuenta " . $this->user["username"] . " (" . $this->user["useremail"] . ").",
                    "usuario-creado-" . intval($newId)
                );
                Site::redirectToWithMsg("index.php?page=Security_Users", "Usuario creado correctamente");
                break;

            case "UPD":
                DaoUsers::updateUser(
                    $this->user["usercod"],
                    $this->user["username"],
                    $this->user["useremail"],
                    "",
                    $this->user["userfching"],
                    $this->user["userpswdest"] ?? "ACT",
                    $this->user["userpswdexp"],
                    $this->user["userest"],
                    $this->user["useractcod"],
                    "",
                    $this->user["usertipo"]
                );
                if (!$this->isEditingSelf()) {
                    $this->assignRole($this->user["usercod"], intval($this->user["rolId"]));
                }
                GeneralAlertas::insertAlert(
                    "USUARIO",
                    "Usuario actualizado",
                    "Se actualizaron los datos de la cuenta " . $this->user["username"] . ".",
                    "usuario-actualizado-" . intval($this->user["usercod"]) . "-" . date("YmdHis")
                );
                Site::redirectToWithMsg("index.php?page=Security_Users", "Usuario actualizado correctamente");
                break;

            case "DEL":
                $deletedName = $this->user["username"];
                $deletedEmail = $this->user["useremail"];
                $deletedId = intval($this->user["usercod"]);
                \Dao\Security\Security::removeAllRolesFromUser($deletedId);
                DaoUsers::deleteUser($deletedId);
                GeneralAlertas::insertAlert(
                    "USUARIO",
                    "Usuario eliminado",
                    "Se eliminó la cuenta " . $deletedName . " (" . $deletedEmail . ").",
                    "usuario-eliminado-" . $deletedId . "-" . date("YmdHis")
                );
                Site::redirectToWithMsg("index.php?page=Security_Users", "Usuario eliminado correctamente");
                break;
        }
    }

    /**
     * Elimina todos los roles del usuario y asigna el que corresponde
     * segaUn el tipo (usertipo) seleccionado en el formulario
     *



     * Mapa de tipos -> IDs de rol en la tabla roles:
     *   ADM => 1  (Administrador)
     *   NOR => 2  (Normal)
     *   CON => 3  (Consulta)
     */
    // =============================
    // ASSIGNROLE
    // =============================
    private function assignRole(int $usercod, int $rolId): void
    {
        $role = DaoRoles::getRoleByNumericId($rolId);

        if (!$role || strtoupper(trim($role["rolStatus"] ?? "")) !== "ACT") {
            throw new \Exception("Seleccione un rol activo y válido");
        }

        DaoSecurity::removeAllRolesFromUser($usercod);
        DaoSecurity::assignRolToUser($usercod, $rolId);
    }

    // =============================
    // BUILDUSERTYPECODE
    // =============================
    private function buildUserTypeCode(string $roleName): string
    {
        $normalized = strtoupper(trim($roleName));
        $known = [
            "ADMINISTRADOR" => "ADM",
            "ADMIN" => "ADM",
            "NORMAL" => "NOR",
            "RECEPCION" => "NOR",
            "RECEPCIÓN" => "NOR",
            "USUARIO" => "NOR",
            "CONSULTOR" => "CON",
            "CONSULTA" => "CON",
            "CONTADOR" => "CON"
        ];

        if (isset($known[$normalized])) {
            return $known[$normalized];
        }

        $code = preg_replace('/[^A-Z0-9]/', '', $normalized);
        return substr(str_pad($code, 3, "X"), 0, 3);
    }

    // =============================
    // SETVIEWDATA
    // =============================
    private function setViewData(): void
    {
        $this->viewData["FormTitle"] = sprintf(
            $this->modeDescriptions[$this->mode],
            $this->user["username"] ?? ""
        );
        $this->viewData["mode"] = $this->mode;

        $isSelf       = $this->isEditingSelf() && $this->mode === "UPD";
        $isReadonly   = ($this->mode === "DEL" || $this->mode === "DSP");
        $selectsLocked = ($this->mode === "DEL" || $this->mode === "DSP" || $isSelf);

        // Valores de los campos
        $this->viewData["val_username"]  = htmlspecialchars($this->user["username"] ?? "", ENT_QUOTES);
        $this->viewData["val_useremail"] = htmlspecialchars($this->user["useremail"] ?? "", ENT_QUOTES);
        $this->viewData["val_userest"]   = $this->user["userest"] ?? "ACT";
        $this->viewData["val_usertipo"]  = $this->user["usertipo"] ?? "NOR";

        // Flags de estado para la vista
        $this->viewData["field_readonly"]      = $isReadonly;
        $this->viewData["email_readonly"]      = ($this->mode !== "INS");
        $this->viewData["selects_locked"]      = $selectsLocked;
        $this->viewData["is_insert"]           = ($this->mode === "INS");
        $this->viewData["is_delete"]           = ($this->mode === "DEL");
        $this->viewData["show_commit"]         = ($this->mode !== "DSP");
        $this->viewData["warn_self"]           = $isSelf;

        // Estado seleccionado y catálogo dinámico de roles activos.
        $this->viewData["est_ACT"] = ($this->user["userest"] ?? "ACT") === "ACT";
        $this->viewData["est_INA"] = ($this->user["userest"] ?? "ACT") === "INA";

        $selectedRoleId = intval($this->user["rolId"] ?? 0);
        $roles = DaoRoles::getActiveRoles();
        foreach ($roles as &$role) {
            $role["selected"] = intval($role["rolId"]) === $selectedRoleId;
        }
        unset($role);
        $this->viewData["roles"] = $roles;

        // Mensajes de error
        $this->viewData["errorNombre"]  = $this->user["username_error"] ?? "";
        $this->viewData["errorEmail"]   = $this->user["useremail_error"] ?? "";
        $this->viewData["errorPswd"]    = $this->user["userpswd_error"] ?? "";
        $this->viewData["errorEstado"]  = $this->user["userest_error"] ?? "";
        $this->viewData["errorTipo"]    = $this->user["usertipo_error"] ?? "";

        // usercod para la action del form
        $this->viewData["u_usercod"] = $this->user["usercod"] ?? 0;
    }
}