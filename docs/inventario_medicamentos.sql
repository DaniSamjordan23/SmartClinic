

CREATE TABLE IF NOT EXISTS medicamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    descripcion VARCHAR(255) NULL,
    presentacion VARCHAR(80) NULL,
    cantidad INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_cantidad_no_negativa CHECK (cantidad >= 0),
    CONSTRAINT chk_stock_minimo_no_negativo CHECK (stock_minimo >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;


INSERT INTO medicamento (codigo, nombre, descripcion, presentacion, cantidad, stock_minimo, activo) VALUES
('MED-0001', 'Paracetamol 500mg', 'Analgésico y antipirético', 'Caja de 20 tabletas', 120, 20, 1),
('MED-0002', 'Ibuprofeno 400mg', 'Antiinflamatorio no esteroideo', 'Caja de 10 cápsulas', 8, 15, 1),
('MED-0003', 'Amoxicilina 500mg', 'Antibiótico de amplio espectro', 'Caja de 12 cápsulas', 0, 10, 1),
('MED-0004', 'Loratadina 10mg', 'Antihistamínico', 'Caja de 10 tabletas', 45, 10, 0);
