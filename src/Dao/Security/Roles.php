<?php

namespace Dao\Security;

use Dao\Table;

// DAO de roles para busquedas y mantenimiento administrativo
class Roles extends Table
{
    // =============================
    // GETROLES
    // =============================
    public static function getRoles(
        string $partialName = "",
        string $status = "",
        string $orderBy = "",
        bool $orderDescending = false,
        int $page = 0,
        int $itemsPerPage = 10
    ): array {
        // Lista roles con filtros, orden y paginacion
        $sql = "SELECT rolNombre AS rolescod, rolDescripcion AS rolesdsc, rolStatus AS rolesest FROM roles WHERE 1=1 ";
        $countSql = "SELECT COUNT(*) as total FROM roles WHERE 1=1 ";
        $params = [];

        $partialName = trim($partialName);
        $status = trim($status);

        if ($partialName !== "") {
            // Se usan parámetros distintos porque algunos servidores PDO no permiten
            // reutilizar el mismo parámetro nombrado más de una vez.
            $sql .= " AND (rolNombre LIKE :partialNameRole OR rolDescripcion LIKE :partialNameDescription) ";
            $countSql .= " AND (rolNombre LIKE :partialNameRole OR rolDescripcion LIKE :partialNameDescription) ";
            $searchValue = "%" . $partialName . "%";
            $params["partialNameRole"] = $searchValue;
            $params["partialNameDescription"] = $searchValue;
        }

        if ($status === "EMP") {
            $status = "";
        }

        if (in_array($status, ["ACT", "INA"], true)) {
            $sql .= " AND rolStatus = :status ";
            $countSql .= " AND rolStatus = :status ";
            $params["status"] = $status;
        }

        $columnMap = [
            "rolescod" => "rolNombre",
            "rolesdsc" => "rolDescripcion",
            "rolesest" => "rolStatus"
        ];

        if ($orderBy !== "" && isset($columnMap[$orderBy])) {
            $sql .= " ORDER BY " . $columnMap[$orderBy];
            if ($orderDescending) {
                $sql .= " DESC";
            }
        }

        // Obtener total de registros
        $totalResult = self::obtenerUnRegistro($countSql, $params);
        $total = $totalResult["total"] ?? 0;

        // Paginacion
        if ($itemsPerPage > 0) {
            $offset = $page * $itemsPerPage;
            $sql .= " LIMIT $offset, $itemsPerPage";
        }

        $registros = self::obtenerRegistros($sql, $params);

        return [
            "roles" => $registros,
            "total" => $total,
            "page" => $page,
            "itemsPerPage" => $itemsPerPage
        ];
    }


    // =============================
    // GETACTIVEROLES
    // =============================
    public static function getActiveRoles(): array
    {
        $sql = "SELECT rolId, rolNombre, rolDescripcion
                FROM roles
                WHERE rolStatus = 'ACT'
                ORDER BY rolNombre ASC";
        return self::obtenerRegistros($sql, []);
    }

    // =============================
    // GETROLEBYNUMERICID
    // =============================
    public static function getRoleByNumericId(int $rolId): array|false
    {
        $sql = "SELECT rolId, rolNombre, rolDescripcion, rolStatus
                FROM roles
                WHERE rolId = :rolId";
        return self::obtenerUnRegistro($sql, ["rolId" => $rolId]);
    }

    // =============================
    // GETROLEBYID
    // =============================
    public static function getRoleById(string $rolNombre): array|false
    {
        // Devuelve un rol puntual por su nombre/código
        $sql = "SELECT rolNombre AS rolescod, rolDescripcion AS rolesdsc, rolStatus AS rolesest FROM roles WHERE rolNombre = :rolNombre";
        $params = ["rolNombre" => $rolNombre];
        return self::obtenerUnRegistro($sql, $params);
    }

    // =============================
    // INSERTROLE
    // =============================
    public static function insertRole(
        string $rolNombre,
        string $rolDescripcion,
        string $rolStatus
    ): int {
        // Inserta un nuevo rol en catalogo de seguridad
        $sql = "INSERT INTO roles (rolNombre, rolDescripcion, rolStatus)
                VALUES (:rolNombre, :rolDescripcion, :rolStatus)";
        $params = [
            "rolNombre" => $rolNombre,
            "rolDescripcion" => $rolDescripcion,
            "rolStatus" => $rolStatus
        ];
        return self::executeNonQuery($sql, $params);
    }

    // =============================
    // UPDATEROLE
    // =============================
    public static function updateRole(
        string $rolNombre,
        string $rolDescripcion,
        string $rolStatus,
        ?string $originalRolNombre = null
    ): int {
        // Actualiza nombre, descripcion y estado del rol
        $sql = "UPDATE roles
                SET rolNombre = :rolNombre,
                    rolDescripcion = :rolDescripcion,
                    rolStatus = :rolStatus
                WHERE rolNombre = " . ($originalRolNombre !== null ? ":originalRolNombre" : ":rolNombre");
        $params = [
            "rolNombre" => $rolNombre,
            "rolDescripcion" => $rolDescripcion,
            "rolStatus" => $rolStatus
        ];
        if ($originalRolNombre !== null) {
            $params["originalRolNombre"] = $originalRolNombre;
        }
        return self::executeNonQuery($sql, $params);
    }

    // =============================
    // GETROLEIDBYNAMES
    // =============================
    public static function getRoleIdByNames(array $names): ?int
    {
        foreach ($names as $name) {
            $name = trim((string)$name);
            if ($name === "") {
                continue;
            }

            $sql = "SELECT rolId FROM roles WHERE LOWER(rolNombre) = LOWER(:rolNombre) LIMIT 1";
            $record = self::obtenerUnRegistro($sql, ["rolNombre" => $name]);
            if ($record && isset($record["rolId"])) {
                return intval($record["rolId"]);
            }
        }

        return null;
    }

    // =============================
    // ENSURESYSTEMROLE
    // =============================
    public static function ensureSystemRole(
        array $candidateNames,
        string $defaultName,
        string $description
    ): int {
        $roleId = self::getRoleIdByNames($candidateNames);

        if ($roleId !== null) {
            self::executeNonQuery(
                "UPDATE roles SET rolStatus = 'ACT' WHERE rolId = :rolId",
                ["rolId" => $roleId]
            );
            return $roleId;
        }

        self::executeNonQuery(
            "INSERT INTO roles (rolNombre, rolDescripcion, rolStatus)
             VALUES (:rolNombre, :rolDescripcion, 'ACT')",
            [
                "rolNombre" => $defaultName,
                "rolDescripcion" => $description
            ]
        );

        return intval(self::getLastInsertId());
    }

    // =============================
    // DELETEROLE
    // =============================
    public static function deleteRole(string $rolNombre): string
    {
        /*
         * Si el rol tiene relaciones activas con usuarios o funciones, no se
         * elimina para no romper los permisos del sistema: se desactiva.
         *
         * Si no tiene relaciones activas, se limpian únicamente relaciones
         * históricas/inactivas y luego se elimina el rol.
         */
        $rol = self::obtenerUnRegistro(
            "SELECT rolId, rolStatus FROM roles WHERE rolNombre = :rolNombre LIMIT 1",
            ["rolNombre" => $rolNombre]
        );

        if (!$rol || !isset($rol["rolId"])) {
            throw new \Exception("El rol que intenta eliminar no existe");
        }

        $rolId = intval($rol["rolId"]);

        $asignacionesActivas = self::obtenerUnRegistro(
            "SELECT
                (SELECT COUNT(*) FROM roles_usuarios
                 WHERE rolId = :rolIdUsuarios AND ruStatus = 'ACT') AS usuariosActivos,
                (SELECT COUNT(*) FROM funciones_roles
                 WHERE rolId = :rolIdFunciones AND frStatus = 'ACT') AS funcionesActivas",
            [
                "rolIdUsuarios" => $rolId,
                "rolIdFunciones" => $rolId
            ]
        );

        $usuariosActivos = intval($asignacionesActivas["usuariosActivos"] ?? 0);
        $funcionesActivas = intval($asignacionesActivas["funcionesActivas"] ?? 0);

        if ($usuariosActivos > 0 || $funcionesActivas > 0) {
            self::executeNonQuery(
                "UPDATE roles SET rolStatus = 'INA' WHERE rolId = :rolId",
                ["rolId" => $rolId]
            );
            return "deactivated";
        }

        $conn = self::getConn();

        try {
            $conn->beginTransaction();

            // Quita relaciones históricas/inactivas que impiden el DELETE.
            self::executeNonQuery(
                "DELETE FROM roles_usuarios WHERE rolId = :rolId",
                ["rolId" => $rolId],
                $conn
            );

            self::executeNonQuery(
                "DELETE FROM funciones_roles WHERE rolId = :rolId",
                ["rolId" => $rolId],
                $conn
            );

            self::executeNonQuery(
                "DELETE FROM roles WHERE rolId = :rolId",
                ["rolId" => $rolId],
                $conn
            );

            $conn->commit();
            return "deleted";
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }
}
