<?php
namespace Dao;

class MensajesContacto extends Table
{
    public static function getAllMensajes(): array
    {
        $sql = "SELECT * FROM mensaje_contacto ORDER BY fecha_creacion DESC";
        return parent::obtenerRegistros($sql, []);
    }

    public static function getMensajeById(int $id)
    {
        $sql = "SELECT * FROM mensaje_contacto WHERE id = :id";
        $params = ["id" => $id];
        return parent::obtenerUnRegistro($sql, $params);
    }

    public static function countNoLeidos(): int
    {
        $sql = "SELECT COUNT(*) AS total FROM mensaje_contacto WHERE leido = 0";
        $result = parent::obtenerUnRegistro($sql, []);
        return intval($result["total"] ?? 0);
    }

    public static function insertMensaje(
        string $nombre,
        string $email,
        string $asunto,
        string $mensaje
    ): int {
        $sql = "INSERT INTO mensaje_contacto (nombre, email, asunto, mensaje)
                VALUES (:nombre, :email, :asunto, :mensaje)";
        $params = [
            "nombre" => $nombre,
            "email" => $email,
            "asunto" => $asunto,
            "mensaje" => $mensaje,
        ];
        parent::executeNonQuery($sql, $params);
        return parent::getLastInsertId();
    }

    public static function marcarLeido(int $id): int
    {
        $sql = "UPDATE mensaje_contacto SET leido = 1 WHERE id = :id";
        parent::executeNonQuery($sql, ["id" => $id]);
        return 1;
    }

    public static function deleteMensaje(int $id): int
    {
        $sql = "DELETE FROM mensaje_contacto WHERE id = :id";
        parent::executeNonQuery($sql, ["id" => $id]);
        return 1;
    }
}
