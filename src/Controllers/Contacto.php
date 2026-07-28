<?php

namespace Controllers;

use Dao\MensajesContacto as DaoMensajes;
use Utilities\Validators;

class Contacto extends PublicController
{
    private const ASUNTOS_VALIDOS = [
        'Consulta sobre el sistema',
        'Reporte de error',
        'Solicitud de acceso',
        'Colaboración académica',
        'Otro',
    ];

    public function run(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->enviarMensaje();
            return;
        }

        \Utilities\Context::setContext('navDark', true);
        \Utilities\Context::setContext('login', \Utilities\Security::isLogged());
        \Utilities\Site::addLink('public/css/contacto.css');
        \Utilities\Site::addEndScript('public/js/contacto.js');
        \Views\Renderer::render('contacto', []);
    }

    private function enviarMensaje(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $nombre = Validators::sanitizeString($_POST['nombre'] ?? '', 100);
        $email = Validators::sanitizeEmail($_POST['email'] ?? '');
        $asunto = Validators::sanitizeString($_POST['asunto'] ?? '', 100);
        $mensaje = Validators::sanitizeText($_POST['mensaje'] ?? '', 1000);

        if ($nombre === '' || $email === null || $asunto === '' || $mensaje === '') {
            echo json_encode([
                'success' => false,
                'message' => 'Por favor completa todos los campos requeridos.',
            ]);
            return;
        }

        if (preg_match('/\d/', $nombre)) {
            echo json_encode([
                'success' => false,
                'message' => 'El nombre no debe contener números.',
            ]);
            return;
        }

        if (!in_array($asunto, self::ASUNTOS_VALIDOS, true)) {
            echo json_encode([
                'success' => false,
                'message' => 'Selecciona un asunto válido.',
            ]);
            return;
        }

        if (mb_strlen($mensaje, 'UTF-8') < 10) {
            echo json_encode([
                'success' => false,
                'message' => 'El mensaje debe tener al menos 10 caracteres.',
            ]);
            return;
        }

        DaoMensajes::insertMensaje($nombre, $email, $asunto, $mensaje);

        echo json_encode([
            'success' => true,
            'message' => '¡Mensaje enviado correctamente! Te contactaremos pronto.',
        ]);
    }
}
