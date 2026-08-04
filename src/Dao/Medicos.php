<?php

namespace Dao;

class Medicos extends Table
{
    /**
     * Obtiene todos los médicos registrados.
     */
    public static function getAllMedicos(): array
    {
        $sql = "
            SELECT
                m.*,
                e.nombre_especialidad
            FROM medico m
            JOIN especialidad e
                ON m.especialidad_id = e.id
            ORDER BY m.id DESC
        ";

        return parent::obtenerRegistros($sql, []);
    }


    /**
     * Busca médicos por nombre, apellido, nombre completo,
     * número de colegiatura y especialidad.
     * Ambos filtros pueden utilizarse al mismo tiempo.
     */
    public static function searchMedicos(
        string $search = "",
        string $especialidad = ""
    ): array {
        $sql = "
            SELECT
                m.*,
                e.nombre_especialidad
            FROM medico m
            JOIN especialidad e
                ON m.especialidad_id = e.id
            WHERE 1 = 1
        ";

        $params = [];

        $search = trim($search);
        $especialidad = trim($especialidad);

        if ($search !== "") {
            $sql .= "
                AND (
                    m.nombres LIKE :search_nombres
                    OR m.apellidos LIKE :search_apellidos
                    OR CONCAT(m.nombres, ' ', m.apellidos) LIKE :search_completo
                    OR m.num_colegiatura LIKE :search_colegiatura
                )
            ";

            $searchValue = "%" . $search . "%";

            $params["search_nombres"] = $searchValue;
            $params["search_apellidos"] = $searchValue;
            $params["search_completo"] = $searchValue;
            $params["search_colegiatura"] = $searchValue;
        }

        if (
            $especialidad !== ""
            && strcasecmp($especialidad, "Todas") !== 0
        ) {
            $sql .= "
                AND e.nombre_especialidad = :especialidad
            ";

            $params["especialidad"] = $especialidad;
        }

        $sql .= " ORDER BY m.id DESC";

        return parent::obtenerRegistros($sql, $params);
    }

    /**
     * Obtiene un médico por su ID.
     */
    public static function getMedicoById(int $id)
    {
        $sql = "
            SELECT *
            FROM medico
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
        ];

        return parent::obtenerUnRegistro($sql, $params);
    }

    /**
     * Verifica si ya existe un médico
     * con el mismo número de colegiatura.
     *
     * Permite excluir un ID durante la edición.
     */
    public static function existsColegiatura(
        string $numColegiatura,
        int $excludeId = 0
    ): bool {
        $sql = "
            SELECT COUNT(*) AS total
            FROM medico
            WHERE num_colegiatura = :num_colegiatura
        ";

        $params = [
            "num_colegiatura" => $numColegiatura,
        ];

        if ($excludeId > 0) {
            $sql .= " AND id != :exclude_id";

            $params["exclude_id"] = $excludeId;
        }

        $result = parent::obtenerUnRegistro($sql, $params);

        return intval($result["total"] ?? 0) > 0;
    }

    /**
     * Verifica si ya existe un médico
     * con el mismo número de teléfono.
     *
     * Permite excluir un ID durante la edición.
     */
    public static function existsTelefono(
        string $telefono,
        int $excludeId = 0
    ): bool {
        $sql = "
            SELECT COUNT(*) AS total
            FROM medico
            WHERE telefono = :telefono
        ";

        $params = [
            "telefono" => $telefono,
        ];

        if ($excludeId > 0) {
            $sql .= " AND id != :exclude_id";

            $params["exclude_id"] = $excludeId;
        }

        $result = parent::obtenerUnRegistro($sql, $params);

        return intval($result["total"] ?? 0) > 0;
    }

    /**
     * Verifica si el médico tiene citas registradas.
     *
     * Si existen citas relacionadas, el médico
     * no debe eliminarse.
     */
    public static function hasCitas(int $medicoId): bool
    {
        $sql = "
            SELECT COUNT(*) AS total
            FROM cita
            WHERE medico_id = :medico_id
        ";

        $params = [
            "medico_id" => $medicoId,
        ];

        $result = parent::obtenerUnRegistro($sql, $params);

        return intval($result["total"] ?? 0) > 0;
    }

    /**
     * Registra un nuevo médico.
     */
    public static function insertMedico(
        int $especialidad_id,
        string $nombres,
        string $apellidos,
        string $num_colegiatura,
        string $telefono
    ): int {
        $sql = "
            INSERT INTO medico (
                especialidad_id,
                nombres,
                apellidos,
                num_colegiatura,
                telefono
            )
            VALUES (
                :especialidad_id,
                :nombres,
                :apellidos,
                :num_colegiatura,
                :telefono
            )
        ";

        $params = [
            "especialidad_id" => $especialidad_id,
            "nombres" => $nombres,
            "apellidos" => $apellidos,
            "num_colegiatura" => $num_colegiatura,
            "telefono" => $telefono,
        ];

        parent::executeNonQuery($sql, $params);

        return parent::getLastInsertId();
    }

    /**
     * Actualiza la información de un médico.
     */
    public static function updateMedico(
        int $id,
        int $especialidad_id,
        string $nombres,
        string $apellidos,
        string $num_colegiatura,
        string $telefono
    ): int {
        $sql = "
            UPDATE medico
            SET
                especialidad_id = :especialidad_id,
                nombres = :nombres,
                apellidos = :apellidos,
                num_colegiatura = :num_colegiatura,
                telefono = :telefono
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
            "especialidad_id" => $especialidad_id,
            "nombres" => $nombres,
            "apellidos" => $apellidos,
            "num_colegiatura" => $num_colegiatura,
            "telefono" => $telefono,
        ];

        parent::executeNonQuery($sql, $params);

        return 1;
    }

    /**
     * Elimina un médico únicamente cuando
     * no tiene citas relacionadas.
     *
     * Retorna:
     * 1 = Médico eliminado correctamente.
     * 0 = No se eliminó porque tiene citas registradas.
     */
    public static function deleteMedico(int $id): int
    {
        // Evitar el error de clave foránea.
        if (self::hasCitas($id)) {
            return 0;
        }

        $sql = "
            DELETE FROM medico
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
        ];

        parent::executeNonQuery($sql, $params);

        return 1;
    }
}