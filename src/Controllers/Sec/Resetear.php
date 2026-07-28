<?php
namespace Controllers\Sec;
class Resetear extends \Controllers\PublicController
{
    private $token = "";
    private $txtPswd = "";
    private $txtPswdConfirm = "";
    private $errorPswd = "";
    private $errorPswdConfirm = "";
    private $generalError = "";
    private $successMsg = "";
    private $tokenValido = false;
    private $hasError = false;

    public function run(): void
    {
        \Utilities\Context::setContext('layoutFile', 'authlayout');

        $this->token = trim($_GET["token"] ?? $_POST["token"] ?? "");
        $resetRecord = \Dao\Security\PasswordReset::getValidToken($this->token);
        $this->tokenValido = $resetRecord !== false;

        if (!$this->tokenValido) {
            $this->generalError = "Este enlace no es válido o ha expirado. Solicita uno nuevo.";
        } elseif ($this->isPostBack()) {
            $this->txtPswd = trim($_POST["txtPswd"] ?? "");
            $this->txtPswdConfirm = trim($_POST["txtPswdConfirm"] ?? "");

            if (!\Utilities\Validators::IsValidPassword($this->txtPswd)) {
                $this->errorPswd = "La contraseña debe tener al menos 8 caracteres, 1 número, 1 mayúscula y 1 símbolo especial.";
                $this->hasError = true;
            } elseif ($this->txtPswd !== $this->txtPswdConfirm) {
                $this->errorPswdConfirm = "Las contraseñas no coinciden.";
                $this->hasError = true;
            }

            if (!$this->hasError) {
                \Dao\Security\Security::updateUsuarioPassword(
                    $resetRecord["usuarioId"],
                    $this->txtPswd
                );
                \Dao\Security\PasswordReset::markAsUsed($this->token);

                $this->successMsg = "¡Contraseña actualizada! Ya puedes iniciar sesión.";
                $this->tokenValido = false;
            }
        }

        $dataView = get_object_vars($this);
        \Views\Renderer::render("security/resetear", $dataView);
    }
}