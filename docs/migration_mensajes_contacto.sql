USE smartclinic_db;

CREATE TABLE IF NOT EXISTS mensaje_contacto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    asunto VARCHAR(100) NOT NULL,
    mensaje VARCHAR(1000) NOT NULL,
    leido TINYINT(1) NOT NULL DEFAULT 0,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

INSERT IGNORE INTO
    funciones (funcionId, funcionNombre, funcionDescripcion, funcionStatus)
VALUES
    (18, 'Menu_Mensajes', 'Acceso al menú de Mensajes de contacto', 'ACT'),
    (19, 'MensajesController', 'Controlador de mensajes de contacto', 'ACT');

INSERT IGNORE INTO
    funciones_roles (funcionRolId, funcionId, rolId, frStatus, frFechaInicio, frFechaFin)
VALUES
    (19, 18, 1, 'ACT', CURRENT_TIMESTAMP, '2099-12-31 23:59:59'),
    (20, 19, 1, 'ACT', CURRENT_TIMESTAMP, '2099-12-31 23:59:59');
