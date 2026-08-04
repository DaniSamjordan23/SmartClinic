<?php

namespace Dao\Security;

use Dao\Table;

class GeneralAlertas extends Table
{
    private static bool $tableReady = false;

    private static function ensureTable(): void
    {
        if (self::$tableReady) {
            return;
        }

        $sql = "CREATE TABLE IF NOT EXISTS sistema_alertas (
                    alertaId INT AUTO_INCREMENT PRIMARY KEY,
                    alertaTipo VARCHAR(30) NOT NULL,
                    alertaTitulo VARCHAR(150) NOT NULL,
                    alertaMensaje VARCHAR(500) NOT NULL,
                    alertaFecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    alertaEstado CHAR(3) NOT NULL DEFAULT 'NUE',
                    alertaClave VARCHAR(190) NOT NULL,
                    UNIQUE KEY uq_sistema_alerta_clave (alertaClave)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

        self::executeNonQuery($sql, []);
        self::$tableReady = true;
    }

    public static function insertAlert(
        string $type,
        string $title,
        string $message,
        string $key
    ): bool {
        self::ensureTable();

        $sql = "INSERT IGNORE INTO sistema_alertas
                    (alertaTipo, alertaTitulo, alertaMensaje, alertaFecha, alertaEstado, alertaClave)
                VALUES
                    (:tipo, :titulo, :mensaje, CURRENT_TIMESTAMP, 'NUE', :clave)";

        return self::executeNonQuery($sql, [
            "tipo" => mb_substr($type, 0, 30),
            "titulo" => mb_substr($title, 0, 150),
            "mensaje" => mb_substr($message, 0, 500),
            "clave" => mb_substr($key, 0, 190)
        ]);
    }

    public static function generateAppointmentAlerts(): void
    {
        self::ensureTable();

        // Citas que ocurrirán durante las próximas 24 horas.
        $upcomingSql = "SELECT
                            c.id,
                            c.fecha_hora,
                            CONCAT(p.nombres, ' ', p.apellidos) AS paciente,
                            CONCAT(m.nombres, ' ', m.apellidos) AS medico,
                            COALESCE(ec.nombre_estado, 'Sin estado') AS estado
                        FROM cita c
                        INNER JOIN paciente p ON p.id = c.paciente_id
                        INNER JOIN medico m ON m.id = c.medico_id
                        LEFT JOIN estado_cita ec ON ec.id = c.estado_id
                        WHERE c.fecha_hora BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
                          AND UPPER(COALESCE(ec.nombre_estado, '')) NOT IN ('CANCELADA', 'FINALIZADA')";

        $upcoming = self::obtenerRegistros($upcomingSql, []);
        foreach ($upcoming as $row) {
            $dateText = date('d/m/Y h:i A', strtotime($row['fecha_hora']));
            self::insertAlert(
                'CITA',
                'Recordatorio de cita próxima',
                'La cita de ' . $row['paciente'] . ' con ' . $row['medico'] . ' está programada para ' . $dateText . '.',
                'cita-proxima-' . intval($row['id']) . '-' . date('YmdH', strtotime($row['fecha_hora']))
            );
        }

        // Citas cuya fecha ya pasó y aún no aparecen finalizadas o canceladas.
        $expiredSql = "SELECT
                           c.id,
                           c.fecha_hora,
                           CONCAT(p.nombres, ' ', p.apellidos) AS paciente,
                           CONCAT(m.nombres, ' ', m.apellidos) AS medico,
                           COALESCE(ec.nombre_estado, 'Sin estado') AS estado
                       FROM cita c
                       INNER JOIN paciente p ON p.id = c.paciente_id
                       INNER JOIN medico m ON m.id = c.medico_id
                       LEFT JOIN estado_cita ec ON ec.id = c.estado_id
                       WHERE c.fecha_hora < NOW()
                         AND UPPER(COALESCE(ec.nombre_estado, '')) NOT IN ('CANCELADA', 'FINALIZADA')";

        $expired = self::obtenerRegistros($expiredSql, []);
        foreach ($expired as $row) {
            $dateText = date('d/m/Y h:i A', strtotime($row['fecha_hora']));
            self::insertAlert(
                'VENCIMIENTO',
                'Cita pendiente después de su hora',
                'La cita de ' . $row['paciente'] . ' con ' . $row['medico'] . ' estaba programada para ' . $dateText . ' y continúa con estado "' . $row['estado'] . '".',
                'cita-vencida-' . intval($row['id'])
            );
        }
    }

    public static function getAllAlerts(): array
    {
        self::ensureTable();

        $sql = "SELECT
                    alertaId,
                    alertaTipo,
                    alertaTitulo,
                    alertaMensaje,
                    alertaFecha,
                    alertaEstado
                FROM sistema_alertas
                WHERE alertaEstado <> 'ELI'
                ORDER BY alertaFecha DESC, alertaId DESC";

        return self::obtenerRegistros($sql, []);
    }

    public static function markAsReviewed(int $alertaId): bool
    {
        self::ensureTable();
        return self::executeNonQuery(
            "UPDATE sistema_alertas SET alertaEstado = 'REV' WHERE alertaId = :id",
            ["id" => $alertaId]
        );
    }

    public static function deleteAlert(int $alertaId): bool
    {
        self::ensureTable();
        // Se conserva la clave única para evitar que una alerta automática
        // eliminada vuelva a generarse al recargar la pantalla.
        return self::executeNonQuery(
            "UPDATE sistema_alertas SET alertaEstado = 'ELI' WHERE alertaId = :id",
            ["id" => $alertaId]
        );
    }
}
