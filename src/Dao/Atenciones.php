<?php

namespace Dao;

class Atenciones extends Table
{
    public static function existsByCita(int $citaId): bool
    {
        $sql = "SELECT COUNT(*) AS total FROM atencion_medica WHERE cita_id = :cita_id";
        $row = parent::obtenerUnRegistro($sql, ["cita_id" => $citaId]);
        return intval($row["total"] ?? 0) > 0;
    }

    public static function insertAtencion(
        int $citaId,
        int $pacienteId,
        int $medicoId,
        string $diagnostico,
        string $tratamiento,
        string $observaciones
    ): int {
        $sql = "INSERT INTO atencion_medica
                (cita_id, paciente_id, medico_id, diagnostico, tratamiento, observaciones)
                VALUES
                (:cita_id, :paciente_id, :medico_id, :diagnostico, :tratamiento, :observaciones)";

        parent::executeNonQuery($sql, [
            "cita_id" => $citaId,
            "paciente_id" => $pacienteId,
            "medico_id" => $medicoId,
            "diagnostico" => $diagnostico,
            "tratamiento" => $tratamiento,
            "observaciones" => $observaciones,
        ]);

        return intval(parent::getLastInsertId());
    }

    public static function insertMedicamentoAtencion(
        int $atencionId,
        int $medicamentoId,
        int $cantidad,
        string $dosis,
        string $frecuencia,
        string $duracion
    ): void {
        $sql = "INSERT INTO atencion_medicamento
                (atencion_id, medicamento_id, cantidad, dosis, frecuencia, duracion)
                VALUES
                (:atencion_id, :medicamento_id, :cantidad, :dosis, :frecuencia, :duracion)";

        parent::executeNonQuery($sql, [
            "atencion_id" => $atencionId,
            "medicamento_id" => $medicamentoId,
            "cantidad" => $cantidad,
            "dosis" => $dosis,
            "frecuencia" => $frecuencia,
            "duracion" => $duracion,
        ]);
    }

    public static function getAtencionById(int $id): ?array
    {
        $sql = "SELECT a.*,
                       p.nombres AS paciente_nombres,
                       p.apellidos AS paciente_apellidos,
                       m.nombres AS medico_nombres,
                       m.apellidos AS medico_apellidos,
                       c.fecha_hora
                FROM atencion_medica a
                INNER JOIN paciente p ON a.paciente_id = p.id
                INNER JOIN medico m ON a.medico_id = m.id
                INNER JOIN cita c ON a.cita_id = c.id
                WHERE a.id = :id";

        $row = parent::obtenerUnRegistro($sql, ["id" => $id]);
        return $row ?: null;
    }

    public static function getAtencionByCita(int $citaId): ?array
    {
        $sql = "SELECT * FROM atencion_medica WHERE cita_id = :cita_id";
        $row = parent::obtenerUnRegistro($sql, ["cita_id" => $citaId]);
        return $row ?: null;
    }

    public static function getMedicamentosByAtencion(int $atencionId): array
    {
        $sql = "SELECT am.*, med.codigo, med.nombre, med.presentacion
                FROM atencion_medicamento am
                INNER JOIN medicamento med ON am.medicamento_id = med.id
                WHERE am.atencion_id = :atencion_id
                ORDER BY am.id ASC";

        return parent::obtenerRegistros($sql, ["atencion_id" => $atencionId]);
    }

    public static function getHistorialByPaciente(int $pacienteId): array
    {
        $sql = "SELECT a.*, m.nombres AS medico_nombres, m.apellidos AS medico_apellidos, c.fecha_hora
                FROM atencion_medica a
                INNER JOIN medico m ON a.medico_id = m.id
                INNER JOIN cita c ON a.cita_id = c.id
                WHERE a.paciente_id = :paciente_id
                ORDER BY a.fecha_atencion DESC";

        return parent::obtenerRegistros($sql, ["paciente_id" => $pacienteId]);
    }
}
