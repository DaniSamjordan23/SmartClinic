<?php

namespace Utilities;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    // =============================
    // SENDPASSWORDRESET
    // =============================
    static public function sendPasswordReset($toEmail, $toName, $resetLink)
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = Context::getContextByKey("MAIL_HOST");
            $mail->SMTPAuth   = true;
            $mail->Username   = Context::getContextByKey("MAIL_USER");
            $mail->Password   = Context::getContextByKey("MAIL_PASS");
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = Context::getContextByKey("MAIL_PORT");
            $mail->CharSet    = "UTF-8";

            $mail->setFrom(
                Context::getContextByKey("MAIL_FROM"),
                Context::getContextByKey("MAIL_FROM_NAME")
            );
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = "Recupera tu contraseña - SmartClinic";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; max-width:480px; margin:auto;'>
                    <h2 style='color:#1a1a1a;'>SmartClinic</h2>
                    <p>Hola $toName,</p>
                    <p>Recibimos una solicitud para restablecer tu contraseña.
                    Este enlace es válido por 30 minutos:</p>
                    <p style='margin:24px 0;'>
                        <a href='$resetLink'
                           style='background:#000; color:#fff; padding:12px 24px;
                                  text-decoration:none; border-radius:6px;'>
                            Restablecer contraseña
                        </a>
                    </p>
                    <p>Si tú no solicitaste esto, puedes ignorar este correo.</p>
                </div>
            ";
            $mail->AltBody = "Copia y pega este enlace en tu navegador: $resetLink";

            return $mail->send();
        } catch (Exception $e) {
            error_log("ERROR enviando correo: " . $mail->ErrorInfo);
            return false;
        }
    }

    private function __construct()
    {
    }
}
