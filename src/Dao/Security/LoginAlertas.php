<?php

namespace Dao\Security;

use Dao\Table;

class LoginAlertas extends Table
{
    public static function insertAlert(
        string $ip,
        string $email,
        int $blockCount,
        string $action
    ): bool {
        $sql = "
            INSERT INTO login_alertas (
                alertaIp,
                alertaEmail,
                alertaBloqueos,
                alertaAccion,
                alertaFecha,
                alertaEstado
            )
            VALUES (
                :alertaIp,
                :alertaEmail,
                :alertaBloqueos,
                :alertaAccion,
                CURRENT_TIMESTAMP,
                'NUE'
            )
        ";

        $params = [
            "alertaIp" => $ip,
            "alertaEmail" => $email,
            "alertaBloqueos" => $blockCount,
            "alertaAccion" => $action
        ];

        return self::executeNonQuery(
            $sql,
            $params
        );
    }

    public static function getAllAlerts(): array
    {
        $sql = "
            SELECT
                alertaId,
                alertaIp,
                alertaEmail,
                alertaBloqueos,
                alertaAccion,
                alertaFecha,
                alertaEstado
            FROM login_alertas
            ORDER BY alertaFecha DESC, alertaId DESC
        ";

        return self::obtenerRegistros(
            $sql,
            []
        );
    }

    public static function markAsReviewed(
        int $alertaId
    ): bool {
        $sql = "
            UPDATE login_alertas
            SET alertaEstado = 'REV'
            WHERE alertaId = :alertaId
        ";

        return self::executeNonQuery(
            $sql,
            [
                "alertaId" => $alertaId
            ]
        );
    }

    public static function deleteAlert(
        int $alertaId
    ): bool {
        $sql = "
            DELETE FROM login_alertas
            WHERE alertaId = :alertaId
        ";

        return self::executeNonQuery(
            $sql,
            [
                "alertaId" => $alertaId
            ]
        );
    }
}