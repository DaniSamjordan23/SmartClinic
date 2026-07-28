<?php

namespace Dao;

class Medicamentos extends Table
{
    /**
     * Obtiene todos los medicamentos (activos e inactivos).
     */
    public static function getAllMedicamentos(): array
    {
        $sql = "
            SELECT *
            FROM medicamento
            ORDER BY nombre ASC
        ";

        return parent::obtenerRegistros($sql, []);
    }

    /**
     * Consulta únicamente los medicamentos disponibles:
     * activos y con existencias mayores a cero.
     */
    public static function getMedicamentosDisponibles(): array
    {
        $sql = "
            SELECT *
            FROM medicamento
            WHERE activo = 1
              AND cantidad > 0
            ORDER BY nombre ASC
        ";

        return parent::obtenerRegistros($sql, []);
    }

    /**
     * Obtiene un medicamento por su ID.
     */
    public static function getMedicamentoById(int $id)
    {
        $sql = "
            SELECT *
            FROM medicamento
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
        ];

        return parent::obtenerUnRegistro($sql, $params);
    }

    /**
     * Verifica si ya existe un medicamento con el mismo código.
     * Permite excluir un ID durante la edición.
     */
    public static function existsCodigo(
        string $codigo,
        int $excludeId = 0
    ): bool {
        $sql = "
            SELECT COUNT(*) AS total
            FROM medicamento
            WHERE codigo = :codigo
        ";

        $params = [
            "codigo" => $codigo,
        ];

        if ($excludeId > 0) {
            $sql .= " AND id != :exclude_id";
            $params["exclude_id"] = $excludeId;
        }

        $result = parent::obtenerUnRegistro($sql, $params);

        return intval($result["total"] ?? 0) > 0;
    }

    /**
     * Registra un nuevo medicamento.
     */
    public static function insertMedicamento(
        string $codigo,
        string $nombre,
        string $descripcion,
        string $presentacion,
        int $cantidad,
        int $stockMinimo
    ): int {
        $sql = "
            INSERT INTO medicamento (
                codigo,
                nombre,
                descripcion,
                presentacion,
                cantidad,
                stock_minimo,
                activo
            )
            VALUES (
                :codigo,
                :nombre,
                :descripcion,
                :presentacion,
                :cantidad,
                :stock_minimo,
                1
            )
        ";

        $params = [
            "codigo" => $codigo,
            "nombre" => $nombre,
            "descripcion" => $descripcion,
            "presentacion" => $presentacion,
            "cantidad" => $cantidad,
            "stock_minimo" => $stockMinimo,
        ];

        parent::executeNonQuery($sql, $params);

        return parent::getLastInsertId();
    }

    /**
     * Actualiza la información de un medicamento.
     * No modifica la cantidad; para eso se usan
     * aumentarExistencias y descontarExistencias.
     */
    public static function updateMedicamento(
        int $id,
        string $codigo,
        string $nombre,
        string $descripcion,
        string $presentacion,
        int $stockMinimo
    ): int {
        $sql = "
            UPDATE medicamento
            SET
                codigo = :codigo,
                nombre = :nombre,
                descripcion = :descripcion,
                presentacion = :presentacion,
                stock_minimo = :stock_minimo
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
            "codigo" => $codigo,
            "nombre" => $nombre,
            "descripcion" => $descripcion,
            "presentacion" => $presentacion,
            "stock_minimo" => $stockMinimo,
        ];

        parent::executeNonQuery($sql, $params);

        return 1;
    }

    /**
     * Cambia el estado activo/inactivo del medicamento.
     * En lugar de eliminar físicamente, se desactiva.
     */
    public static function setActivo(int $id, bool $activo): int
    {
        $sql = "
            UPDATE medicamento
            SET activo = :activo
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
            "activo" => $activo ? 1 : 0,
        ];

        parent::executeNonQuery($sql, $params);

        return 1;
    }

    /**
     * Registra o aumenta existencias del medicamento.
     */
    public static function aumentarExistencias(
        int $id,
        int $cantidad
    ): int {
        $sql = "
            UPDATE medicamento
            SET cantidad = cantidad + :cantidad
            WHERE id = :id
        ";

        $params = [
            "id" => $id,
            "cantidad" => $cantidad,
        ];

        parent::executeNonQuery($sql, $params);

        return 1;
    }

    /**
     * Descuenta existencias del medicamento evitando números negativos.
     *
     * Primero comprueba que exista y que tenga existencias suficientes.
     * El UPDATE incluye además la condición "AND cantidad >= :cantidad_check",
     * lo que garantiza a nivel de base de datos que la resta nunca deje el
     * stock en negativo, incluso ante operaciones simultáneas.
     *
     * Retorna:
     *   true  = se descontó correctamente.
     *   false = no existe o no había existencias suficientes (no se modificó nada).
     */
    public static function descontarExistencias(
        int $id,
        int $cantidad
    ): bool {
        if ($cantidad <= 0) {
            return false;
        }

        // Verificación previa: debe existir y tener suficiente cantidad.
        if (!self::haySuficiente($id, $cantidad)) {
            return false;
        }

        $sql = "
            UPDATE medicamento
            SET cantidad = cantidad - :cantidad
            WHERE id = :id
              AND cantidad >= :cantidad_check
        ";

        $params = [
            "id" => $id,
            "cantidad" => $cantidad,
            "cantidad_check" => $cantidad,
        ];

        parent::executeNonQuery($sql, $params);

        return true;
    }

    /**
     * Comprueba si un medicamento tiene existencias suficientes
     * para descontar la cantidad indicada.
     */
    public static function haySuficiente(int $id, int $cantidad): bool
    {
        $medicamento = self::getMedicamentoById($id);

        if (!$medicamento) {
            return false;
        }

        return intval($medicamento["cantidad"] ?? 0) >= $cantidad;
    }

    /**
     * Cuenta totales para las tarjetas de resumen (cards).
     * Devuelve un arreglo con: total, disponibles, pocas, agotados, inactivos.
     */
    public static function getResumen(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN activo = 1 AND cantidad > stock_minimo THEN 1 ELSE 0 END) AS disponibles,
                SUM(CASE WHEN activo = 1 AND cantidad > 0 AND cantidad <= stock_minimo THEN 1 ELSE 0 END) AS pocas,
                SUM(CASE WHEN activo = 1 AND cantidad = 0 THEN 1 ELSE 0 END) AS agotados,
                SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivos
            FROM medicamento
        ";

        $result = parent::obtenerUnRegistro($sql, []);

        return [
            "total" => intval($result["total"] ?? 0),
            "disponibles" => intval($result["disponibles"] ?? 0),
            "pocas" => intval($result["pocas"] ?? 0),
            "agotados" => intval($result["agotados"] ?? 0),
            "inactivos" => intval($result["inactivos"] ?? 0),
        ];
    }
}
