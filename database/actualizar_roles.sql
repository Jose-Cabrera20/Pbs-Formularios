-- ========================================================
-- ACTUALIZACIÓN: ROLES DE USUARIO
-- ========================================================
--
-- Agrega los roles a una base que ya existía, sin borrar nada.
-- (Una instalación nueva no lo necesita: ya viene en schema.sql.)
--
-- CÓMO USARLO
--   phpMyAdmin → pestaña "Importar" → elegir este archivo → "Importar".
--   (Con el usuario root; se puede importar más de una vez.)
--
-- La cuenta más antigua del panel queda como superadmin, si todavía no
-- hay ninguno. Si existen otras cuentas, quedan en solo lectura.
-- ========================================================

USE pbs_formularios;

ALTER TABLE administradores
    ADD COLUMN IF NOT EXISTS rol ENUM('superadmin', 'admin', 'lectura') NOT NULL DEFAULT 'lectura' AFTER contrasena,
    ADD COLUMN IF NOT EXISTS debe_cambiar TINYINT(1) NOT NULL DEFAULT 0 AFTER rol;

SET @superadmins = (SELECT COUNT(*) FROM administradores WHERE rol = 'superadmin');

UPDATE administradores SET rol = 'superadmin' WHERE @superadmins = 0 ORDER BY id LIMIT 1;


-- --------------------------------------------------------
-- HISTORIAL DE USUARIOS
-- Cada cambio en las cuentas del panel: a quién, qué, quién lo hizo y
-- cuándo. Los nombres se guardan también como texto, para que siga
-- siendo legible aunque una cuenta se borre después.
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS historial_usuarios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cuenta_id       SMALLINT UNSIGNED NULL,
    cuenta_usuario  VARCHAR(50)  NOT NULL,
    detalle         VARCHAR(300) NOT NULL,
    autor_id        SMALLINT UNSIGNED NULL,
    autor_nombre    VARCHAR(100) NOT NULL,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_historial_usuarios_cuenta (cuenta_id, creado_en),
    KEY idx_historial_usuarios_autor (autor_id),

    CONSTRAINT fk_historial_usuarios_cuenta
        FOREIGN KEY (cuenta_id) REFERENCES administradores (id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    CONSTRAINT fk_historial_usuarios_autor
        FOREIGN KEY (autor_id) REFERENCES administradores (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
