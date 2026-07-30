<?php

namespace Dao\Security;

class PasswordReset extends \Dao\Table
{
    // =============================
    // CREATETOKEN
    // =============================
    static public function createToken($usuarioId)
    {
        // Invalida cualquier token previo sin usar de este usuario
        self::invalidateAllForUser($usuarioId);

        $token = bin2hex(random_bytes(32));

        $sqlIns = "INSERT INTO `password_resets`
            (`usuarioId`, `token`, `resetFchCreacion`, `resetFchExpira`, `resetUsado`)
            VALUES
            (:usuarioId, :token, now(), DATE_ADD(now(), INTERVAL 30 MINUTE), 'N');";

        self::executeNonQuery($sqlIns, array(
            "usuarioId" => $usuarioId,
            "token" => $token
        ));

        return $token;
    }

    // =============================
    // GETVALIDTOKEN
    // =============================
    static public function getValidToken($token)
    {
        $sqlstr = "SELECT * FROM `password_resets`
            WHERE `token` = :token
              AND `resetUsado` = 'N'
              AND `resetFchExpira` > now()
            LIMIT 1;";

        return self::obtenerUnRegistro($sqlstr, array("token" => $token));
    }

    // =============================
    // MARKASUSED
    // =============================
    static public function markAsUsed($token)
    {
        $sqlstr = "UPDATE `password_resets` SET `resetUsado` = 'S' WHERE `token` = :token;";
        return self::executeNonQuery($sqlstr, array("token" => $token));
    }

    // =============================
    // INVALIDATEALLFORUSER
    // =============================
    static public function invalidateAllForUser($usuarioId)
    {
        $sqlstr = "UPDATE `password_resets` SET `resetUsado` = 'S'
            WHERE `usuarioId` = :usuarioId AND `resetUsado` = 'N';";
        return self::executeNonQuery($sqlstr, array("usuarioId" => $usuarioId));
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }
}