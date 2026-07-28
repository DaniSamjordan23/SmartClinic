<?php
namespace Controllers\Sec;
class Olvido extends \Controllers\PublicController
{
    private $txtEmail = "";
    private $errorEmail = "";
    private $generalError = "";
    private $successMsg = "";
    private $hasError = false;

    public function run(): void
    {
        \Utilities\Context::setContext('layoutFile', 'authlayout');

        if ($this->isPostBack()) {
            $this->txtEmail = \Utilities\Validators::sanitizeEmail($_POST["txtEmail"] ?? "");

            if ($this->txtEmail === null || \Utilities\Validators::IsEmpty($this->txtEmail)) {
                $this->errorEmail = "¡Debe ingresar un correo electrónico válido!";
                $this->hasError = true;
            } elseif (!\Utilities\Validators::IsValidEmail($this->txtEmail)) {
                $this->errorEmail = "¡Correo no tiene el formato adecuado!";
                $this->hasError = true;
            }

            if (!$this->hasError) {
                $dbUser = \Dao\Security\Security::getUsuarioByEmail($this->txtEmail);

                // Por seguridad, siempre mostramos el mismo mensaje exista o no el correo
                if ($dbUser) {
                    $token = \Dao\Security\PasswordReset::createToken($dbUser["usercod"]);
                    $baseDir = \Utilities\Context::getContextByKey("BASE_DIR");
                    $resetLink = $this->getSiteUrl() . $baseDir
                        . "/index.php?page=Sec_Resetear&token=" . $token;

                    \Utilities\Mailer::sendPasswordReset(
                        $dbUser["useremail"],
                        $dbUser["username"],
                        $resetLink
                    );
                }

                $this->successMsg = "Si el correo existe en nuestro sistema, recibirás un enlace para restablecer tu contraseña.";
                $this->txtEmail = "";
            }
        }

        $dataView = get_object_vars($this);
        \Views\Renderer::render("security/olvido", $dataView);
    }

    private function getSiteUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        return $protocol . $_SERVER['HTTP_HOST'];
    }
}