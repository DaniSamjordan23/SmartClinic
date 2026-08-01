CREATE TABLE IF NOT EXISTS password_resets (
    resetId INT AUTO_INCREMENT PRIMARY KEY,
    usuarioId INT NOT NULL,
    token VARCHAR(128) NOT NULL,
    resetFchCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resetFchExpira DATETIME NOT NULL,
    resetUsado CHAR(1) NOT NULL DEFAULT 'N',
    UNIQUE KEY uq_token (token),
    FOREIGN KEY (usuarioId) REFERENCES usuario(usercod) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;