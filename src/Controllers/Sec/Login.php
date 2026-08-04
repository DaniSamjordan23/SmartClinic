<?php

namespace Controllers\Sec;

class Login extends \Controllers\PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $generalError = "";
    private $hasError = false;

    /*
     * Cantidad de intentos incorrectos permitidos
     * antes de aplicar cada bloqueo.
     */
    private const MAX_ATTEMPTS = 3;

    /*
     * Duración de cada bloqueo en minutos.
     */
    private const FIRST_BLOCK_MINUTES = 5;
    private const SECOND_BLOCK_MINUTES = 15;
    private const THIRD_BLOCK_MINUTES = 60;
    private const FOURTH_BLOCK_MINUTES = 1440; // 24 horas
    private const FIFTH_BLOCK_MINUTES = 2880;  // 48 horas

    /*
     * En el sexto bloqueo, el equipo queda bloqueado
     * de forma permanente.
     */
    private const PERMANENT_BLOCK_NUMBER = 6;

    /*
     * Archivo donde se guardan los intentos y bloqueos.
     */
    private const ATTEMPTS_FILE =
        __DIR__ . '/../../../data/login_attempts.json';

    public function run(): void
    {
        \Utilities\Context::setContext(
            'layoutFile',
            'authlayout'
        );

        if ($this->isPostBack()) {
            $clientIp = $this->getClientIp();
            $blockStatus = $this->getBlockStatus($clientIp);

            /*
             * Antes de revisar correo y contraseña,
             * comprobamos si el equipo está bloqueado.
             */
            if ($blockStatus["permanent"]) {
                $this->generalError =
                    "Este equipo fue bloqueado definitivamente. "
                    . "Comuníquese con el administrador.";

                $this->hasError = true;
            } elseif ($blockStatus["blocked"]) {
                $this->generalError =
                    "Equipo bloqueado temporalmente. "
                    . "Intente nuevamente en "
                    . $this->formatRemainingTime(
                        $blockStatus["secondsRemaining"]
                    )
                    . ".";

                $this->hasError = true;
            } else {
                $this->txtEmail =
                    \Utilities\Validators::sanitizeEmail(
                        $_POST["txtEmail"] ?? ""
                    );

                $this->txtPswd =
                    trim($_POST["txtPswd"] ?? "");

                /*
                 * Validación del correo.
                 */
                if (
                    $this->txtEmail === null
                    || \Utilities\Validators::IsEmpty(
                        $this->txtEmail
                    )
                ) {
                    $this->errorEmail =
                        "¡Debe ingresar un correo electrónico válido!";

                    $this->hasError = true;
                } elseif (
                    !\Utilities\Validators::IsValidEmail(
                        $this->txtEmail
                    )
                ) {
                    $this->errorEmail =
                        "¡Correo no tiene el formato adecuado!";

                    $this->hasError = true;
                }

                /*
                 * Validación de la contraseña.
                 */
                if (
                    \Utilities\Validators::IsEmpty(
                        $this->txtPswd
                    )
                ) {
                    $this->errorPswd =
                        "¡Debe ingresar una contraseña!";

                    $this->hasError = true;
                } elseif (strlen($this->txtPswd) > 72) {
                    $this->errorPswd =
                        "La contraseña es demasiado larga.";

                    $this->hasError = true;
                }

                /*
                 * Solo consultamos la base de datos cuando
                 * los campos pasaron las validaciones.
                 */
                if (!$this->hasError) {
                    $dbUser =
                        \Dao\Security\Security::getUsuarioByEmail(
                            $this->txtEmail
                        );

                    if (!$dbUser) {
                        /*
                         * El correo no existe.
                         */
                        $this->handleFailedLogin(
                            $clientIp,
                            $this->txtEmail
                        );
                    } elseif (
                        $dbUser["userest"]
                        != \Dao\Security\Estados::ACTIVO
                    ) {
                        /*
                         * La cuenta existe, pero no está activa.
                         */
                        error_log(
                            sprintf(
                                "ERROR LOGIN: usuario %d, correo %s, "
                                . "estado de cuenta %s.",
                                $dbUser["usercod"],
                                $dbUser["useremail"],
                                $dbUser["userest"]
                            )
                        );

                        $this->handleFailedLogin(
                            $clientIp,
                            $this->txtEmail
                        );
                    } elseif (
                        !\Dao\Security\Security::verifyPassword(
                            $this->txtPswd,
                            $dbUser["userpswd"]
                        )
                    ) {
                        /*
                         * La contraseña es incorrecta.
                         */
                        error_log(
                            sprintf(
                                "ERROR LOGIN: usuario %d, correo %s, "
                                . "contraseña incorrecta.",
                                $dbUser["usercod"],
                                $dbUser["useremail"]
                            )
                        );

                        $this->handleFailedLogin(
                            $clientIp,
                            $this->txtEmail
                        );
                    } else {
                        /*
                         * Inicio de sesión correcto.
                         * Se limpian los intentos de esa IP.
                         */
                        $this->clearAttempts($clientIp);

                        \Utilities\Security::login(
                            $dbUser["usercod"],
                            $dbUser["username"],
                            $dbUser["useremail"]
                        );

                        if (
                            \Utilities\Context::getContextByKey(
                                "redirto"
                            ) !== ""
                        ) {
                            \Utilities\Site::redirectTo(
                                \Utilities\Context::getContextByKey(
                                    "redirto"
                                )
                            );
                        } elseif (
                            \Utilities\Security::isInRol(
                                $dbUser["usercod"],
                                1
                            )
                        ) {
                            \Utilities\Site::redirectTo(
                                "index.php?page=HomeController"
                            );
                        } else {
                            \Utilities\Site::redirectTo(
                                "index.php"
                            );
                        }
                    }
                }
            }
        }

        $dataView = get_object_vars($this);

        \Views\Renderer::render(
            "security/login",
            $dataView
        );
    }

    /*
     * Procesa cualquier intento de inicio de sesión incorrecto.
     */
    private function handleFailedLogin(
        string $ip,
        string $email
    ): void {
        $result = $this->recordFailedAttempt(
            $ip,
            $email
        );

        $this->hasError = true;

        if ($result["permanent"]) {
            $this->generalError =
                "Este equipo fue bloqueado definitivamente "
                . "por múltiples intentos fallidos. "
                . "Comuníquese con el administrador.";

            return;
        }

        if ($result["newBlock"]) {
            $this->generalError =
                "Se alcanzó el límite de intentos. "
                . "Este equipo fue bloqueado durante "
                . $this->formatBlockDuration(
                    $result["blockMinutes"]
                )
                . ".";

            return;
        }

        $remainingAttempts =
            self::MAX_ATTEMPTS
            - $result["failedAttempts"];

        if ($remainingAttempts === 1) {
            $this->generalError =
                "¡Credenciales incorrectas! "
                . "Le queda 1 intento antes del bloqueo.";
        } else {
            $this->generalError =
                "¡Credenciales incorrectas! Le quedan "
                . $remainingAttempts
                . " intentos antes del bloqueo.";
        }
    }

    /*
     * Obtiene la IP del equipo que intenta entrar.
     */
    private function getClientIp(): string
    {
        $ipKeys = [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(
                    ',',
                    $_SERVER[$key]
                );

                $ip = trim($ips[0]);

                if ($ip !== '') {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }

    /*
     * Comprueba si la IP está bloqueada.
     */
    private function getBlockStatus(
        string $ip
    ): array {
        $attempts = $this->loadAttempts();

        if (!isset($attempts[$ip])) {
            return [
                "blocked" => false,
                "permanent" => false,
                "secondsRemaining" => 0
            ];
        }

        $record = $this->normalizeAttemptRecord(
            $attempts[$ip]
        );

        if ($record["permanent"]) {
            return [
                "blocked" => true,
                "permanent" => true,
                "secondsRemaining" => 0
            ];
        }

        $now = time();
        $blockedUntil =
            (int) $record["blockedUntil"];

        if ($blockedUntil > $now) {
            return [
                "blocked" => true,
                "permanent" => false,
                "secondsRemaining" =>
                    $blockedUntil - $now
            ];
        }

        /*
         * Si el tiempo ya terminó, se permite
         * el siguiente grupo de tres intentos.
         */
        if ($blockedUntil > 0) {
            $record["blockedUntil"] = 0;
            $record["failedAttempts"] = 0;

            $attempts[$ip] = $record;
            $this->saveAttempts($attempts);
        }

        return [
            "blocked" => false,
            "permanent" => false,
            "secondsRemaining" => 0
        ];
    }

    /*
     * Registra un intento incorrecto.
     */
    private function recordFailedAttempt(
        string $ip,
        string $email
    ): array {
        $attempts = $this->loadAttempts();
        $now = time();

        if (isset($attempts[$ip])) {
            $record =
                $this->normalizeAttemptRecord(
                    $attempts[$ip]
                );
        } else {
            $record =
                $this->createEmptyAttemptRecord();
        }

        /*
         * Si ya está bloqueado permanentemente,
         * no se modifica el registro.
         */
        if ($record["permanent"]) {
            return [
                "newBlock" => false,
                "permanent" => true,
                "failedAttempts" =>
                    $record["failedAttempts"],
                "blockCount" =>
                    $record["blockCount"],
                "blockMinutes" => 0
            ];
        }

        /*
         * Si el bloqueo anterior ya terminó,
         * comienza otro grupo de tres intentos.
         */
        if (
            $record["blockedUntil"] > 0
            && $record["blockedUntil"] <= $now
        ) {
            $record["failedAttempts"] = 0;
            $record["blockedUntil"] = 0;
        }

        $record["failedAttempts"]++;
        $record["lastAttempt"] = $now;
        $record["lastEmail"] = $email;

        $newBlock = false;
        $blockMinutes = 0;

        /*
         * Al llegar a tres intentos fallidos,
         * se aplica el siguiente bloqueo.
         */
        if (
            $record["failedAttempts"]
            >= self::MAX_ATTEMPTS
        ) {
            $record["blockCount"]++;
            $record["failedAttempts"] = 0;
            $newBlock = true;

            /*
             * Sexto bloqueo: definitivo.
             */
            if (
                $record["blockCount"]
                >= self::PERMANENT_BLOCK_NUMBER
            ) {
                $record["permanent"] = true;
                $record["blockedUntil"] = 0;

                $this->notifyAdministrator(
                    $ip,
                    $email,
                    $record["blockCount"],
                    "BLOQUEO DEFINITIVO"
                );
            } else {
                /*
                 * Bloqueos temporales.
                 */
                $blockMinutes =
                    $this->getBlockMinutes(
                        $record["blockCount"]
                    );

                $record["blockedUntil"] =
                    $now + ($blockMinutes * 60);

                error_log(
                    sprintf(
                        "LOGIN BLOQUEADO: IP %s, correo %s, "
                        . "bloqueo número %d, duración %d minutos.",
                        $ip,
                        $email,
                        $record["blockCount"],
                        $blockMinutes
                    )
                );

                /*
                 * Cada vez que el sistema aplica un bloqueo,
                 * se genera una alerta visible para el administrador.
                 */
                $this->notifyAdministrator(
                    $ip,
                    $email,
                    $record["blockCount"],
                    "Bloqueo temporal de "
                    . $blockMinutes
                    . " minutos"
                );
            }
        }

        $attempts[$ip] = $record;
        $this->saveAttempts($attempts);

        return [
            "newBlock" => $newBlock,
            "permanent" =>
                $record["permanent"],
            "failedAttempts" =>
                $record["failedAttempts"],
            "blockCount" =>
                $record["blockCount"],
            "blockMinutes" =>
                $blockMinutes
        ];
    }

    /*
     * Determina cuánto dura cada bloqueo.
     */
    private function getBlockMinutes(
        int $blockCount
    ): int {
        switch ($blockCount) {
            case 1:
                return self::FIRST_BLOCK_MINUTES;

            case 2:
                return self::SECOND_BLOCK_MINUTES;

            case 3:
                return self::THIRD_BLOCK_MINUTES;

            case 4:
                return self::FOURTH_BLOCK_MINUTES;

            case 5:
                return self::FIFTH_BLOCK_MINUTES;

            default:
                return 0;
        }
    }

    /*
     * Registra una alerta en el log de Apache/PHP
     * y también en la base de datos.
     */
    private function notifyAdministrator(
        string $ip,
        string $email,
        int $blockCount,
        string $action
    ): void {
        $safeEmail = $email !== ''
            ? $email
            : 'correo no disponible';

        /*
         * Guarda la alerta en el archivo de registros
         * de Apache/PHP.
         */
        error_log(
            sprintf(
                "ALERTA ADMINISTRADOR: posible intento "
                    . "de acceso forzado. IP: %s; correo: %s; "
                    . "bloqueos acumulados: %d; acción: %s.",
                $ip,
                $safeEmail,
                $blockCount,
                $action
            )
        );

        /*
         * Guarda la alerta en la base de datos para que
         * aparezca en la pantalla del administrador.
         */
        try {
            $alertKey = "bloqueo-login-"
                . sha1($ip . "|" . strtolower($safeEmail) . "|" . $blockCount . "|" . $action);

            \Dao\Security\GeneralAlertas::insertAlert(
                "SEGURIDAD",
                "Usuario bloqueado por intentos fallidos",
                "La cuenta " . $safeEmail
                    . " fue bloqueada después de varios intentos fallidos. "
                    . "Bloqueo acumulado: " . $blockCount
                    . ". Acción aplicada: " . $action
                    . ". IP: " . $ip . ".",
                $alertKey
            );
        } catch (\Throwable $error) {
            error_log(
                "No se pudo guardar la alerta de seguridad: "
                    . $error->getMessage()
            );
        }
    }

    /*
     * Limpia los intentos cuando el usuario
     * inicia sesión correctamente.
     */
    private function clearAttempts(
        string $ip
    ): void {
        $attempts = $this->loadAttempts();

        if (isset($attempts[$ip])) {
            unset($attempts[$ip]);
            $this->saveAttempts($attempts);
        }
    }

    /*
     * Crea la estructura inicial de una IP.
     */
    private function createEmptyAttemptRecord(): array
    {
        return [
            "failedAttempts" => 0,
            "blockCount" => 0,
            "blockedUntil" => 0,
            "permanent" => false,
            "lastAttempt" => 0,
            "lastEmail" => ""
        ];
    }

    /*
     * Garantiza que el registro tenga todos
     * los campos necesarios.
     */
    private function normalizeAttemptRecord(
        $record
    ): array {
        if (
            !is_array($record)
            || array_is_list($record)
        ) {
            return $this->createEmptyAttemptRecord();
        }

        return [
            "failedAttempts" =>
                (int) (
                    $record["failedAttempts"]
                    ?? 0
                ),

            "blockCount" =>
                (int) (
                    $record["blockCount"]
                    ?? 0
                ),

            "blockedUntil" =>
                (int) (
                    $record["blockedUntil"]
                    ?? 0
                ),

            "permanent" =>
                (bool) (
                    $record["permanent"]
                    ?? false
                ),

            "lastAttempt" =>
                (int) (
                    $record["lastAttempt"]
                    ?? 0
                ),

            "lastEmail" =>
                (string) (
                    $record["lastEmail"]
                    ?? ""
                )
        ];
    }

    /*
     * Lee el archivo JSON.
     */
    private function loadAttempts(): array
    {
        $file = self::ATTEMPTS_FILE;

        if (!file_exists($file)) {
            return [];
        }

        $content = file_get_contents($file);

        if (
            $content === false
            || trim($content) === ''
        ) {
            return [];
        }

        $data = json_decode(
            $content,
            true
        );

        return is_array($data)
            ? $data
            : [];
    }

    /*
     * Guarda el archivo JSON.
     */
    private function saveAttempts(
        array $attempts
    ): void {
        $file = self::ATTEMPTS_FILE;
        $directory = dirname($file);

        if (!is_dir($directory)) {
            mkdir(
                $directory,
                0755,
                true
            );
        }

        $json = json_encode(
            $attempts,
            JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            error_log(
                "No se pudo convertir el registro "
                . "de intentos de inicio de sesión a JSON."
            );

            return;
        }

        file_put_contents(
            $file,
            $json,
            LOCK_EX
        );
    }

    /*
     * Convierte minutos a un mensaje entendible.
     */
    private function formatBlockDuration(
        int $minutes
    ): string {
        if ($minutes === 60) {
            return "1 hora";
        }

        if ($minutes === 1440) {
            return "24 horas";
        }

        if ($minutes === 2880) {
            return "48 horas";
        }

        if ($minutes === 1) {
            return "1 minuto";
        }

        return $minutes . " minutos";
    }

    /*
     * Muestra cuánto tiempo falta para terminar
     * un bloqueo activo.
     */
    private function formatRemainingTime(
        int $seconds
    ): string {
        if ($seconds <= 60) {
            return "menos de 1 minuto";
        }

        $minutes =
            (int) ceil($seconds / 60);

        if ($minutes < 60) {
            return $minutes === 1
                ? "1 minuto"
                : $minutes . " minutos";
        }

        $hours =
            (int) ceil($minutes / 60);

        if ($hours < 24) {
            return $hours === 1
                ? "1 hora"
                : $hours . " horas";
        }

        $days =
            (int) ceil($hours / 24);

        return $days === 1
            ? "1 día"
            : $days . " días";
    }
}