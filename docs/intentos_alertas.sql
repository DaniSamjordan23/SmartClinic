CREATE TABLE IF NOT EXISTS login_alertas (
    alertaId INT AUTO_INCREMENT PRIMARY KEY,
    alertaIp VARCHAR(100) NOT NULL,
    alertaEmail VARCHAR(150) NOT NULL,
    alertaBloqueos INT NOT NULL,
    alertaAccion VARCHAR(150) NOT NULL,
    alertaFecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    alertaEstado CHAR(3) NOT NULL DEFAULT 'NUE'
) ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_general_ci;

INSERT IGNORE INTO funciones (
    funcionNombre,
    funcionDescripcion,
    funcionStatus
)
VALUES (
    'Menu_Alertas',
    'Acceso al menú de alertas de seguridad',
    'ACT'
);

INSERT IGNORE INTO funciones_roles (
    funcionId,
    rolId,
    frStatus,
    frFechaInicio,
    frFechaFin
)
SELECT
    funcionId,
    1,
    'ACT',
    CURRENT_TIMESTAMP,
    '2099-12-31 23:59:59'
FROM funciones
WHERE funcionNombre = 'Menu_Alertas';