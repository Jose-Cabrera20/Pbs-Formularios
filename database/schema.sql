-- ========================================================
-- CANAL DE DENUNCIAS PBS HONDURAS
-- Estructura de la base de datos (MariaDB 10.4 / MySQL 8)
-- ========================================================
--
-- CÓMO USARLO
--   phpMyAdmin → pestaña "Importar" → elegir este archivo → "Continuar".
--   Se importa con el usuario root (sin seleccionar ninguna base antes).
--
-- Se puede volver a importar sin perder datos: solo crea lo que falta
-- (IF NOT EXISTS) y no duplica categorías ni tipos (INSERT IGNORE).
-- ========================================================


-- --------------------------------------------------------
-- BASE DE DATOS
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS pbs_formularios
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pbs_formularios;


-- --------------------------------------------------------
-- CATEGORÍAS
-- "clave" es el valor que envía el formulario (ej.: laboral).
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS categorias (
    id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave       VARCHAR(30)  NOT NULL,
    nombre      VARCHAR(100) NOT NULL,
    orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    activa      TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uk_categorias_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- TIPOS DE DENUNCIA (cada uno pertenece a una categoría)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS tipos_denuncia (
    id            SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    categoria_id  SMALLINT UNSIGNED NOT NULL,
    nombre        VARCHAR(100) NOT NULL,
    orden         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uk_tipos_categoria_nombre (categoria_id, nombre),

    CONSTRAINT fk_tipos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- CONTADOR DEL CÓDIGO DE SEGUIMIENTO
-- Una fila por año: el número se reinicia cada año
-- (DEN-2026-0001, DEN-2026-0002 … DEN-2027-0001).
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS contador_codigos (
    anio    SMALLINT UNSIGNED NOT NULL,
    ultimo  INT UNSIGNED      NOT NULL DEFAULT 0,

    PRIMARY KEY (anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- DENUNCIAS
-- id     : identificador interno (nunca se muestra a la persona).
-- codigo : código de seguimiento que recibe la persona.
-- En modo "anonima" los datos personales deben quedar vacíos (NULL);
-- la propia base lo impide con la regla chk_denuncias_anonima.
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS denuncias (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo              VARCHAR(20)  NOT NULL,
    anio                SMALLINT UNSIGNED NOT NULL,
    numero              INT UNSIGNED NOT NULL,

    identificacion      ENUM('confidencial', 'anonima') NOT NULL,
    tipo_id             SMALLINT UNSIGNED NOT NULL,

    -- Datos personales (NULL en modo anónimo)
    nombre              VARCHAR(100) NULL,
    apellidos           VARCHAR(100) NULL,
    correo              VARCHAR(150) NULL,
    telefono            VARCHAR(25)  NULL,

    -- Datos del incidente
    fecha_incidente     DATE         NULL,
    lugar               VARCHAR(200) NOT NULL,
    persona_denunciada  VARCHAR(200) NOT NULL,
    descripcion         TEXT         NOT NULL,

    -- Gestión interna
    estado              ENUM('recibida', 'en_revision', 'cerrada') NOT NULL DEFAULT 'recibida',
    creada_en           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizada_en      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uk_denuncias_codigo (codigo),
    UNIQUE KEY uk_denuncias_anio_numero (anio, numero),
    KEY idx_denuncias_estado (estado),
    KEY idx_denuncias_creada (creada_en),

    CONSTRAINT fk_denuncias_tipo
        FOREIGN KEY (tipo_id) REFERENCES tipos_denuncia (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT chk_denuncias_anonima CHECK (
        identificacion <> 'anonima'
        OR (nombre IS NULL AND apellidos IS NULL AND correo IS NULL AND telefono IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- EVIDENCIAS
-- La base guarda solo los datos del archivo. El archivo real
-- queda en storage/evidencias/ con un nombre aleatorio.
-- Si se borra una denuncia, se borran sus registros de evidencias.
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS evidencias (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    denuncia_id      INT UNSIGNED NOT NULL,
    nombre_original  VARCHAR(255) NOT NULL,
    archivo          VARCHAR(100) NOT NULL,
    extension        VARCHAR(10)  NOT NULL,
    mime             VARCHAR(100) NOT NULL,
    tamano           INT UNSIGNED NOT NULL,
    subida_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uk_evidencias_archivo (archivo),
    KEY idx_evidencias_denuncia (denuncia_id),

    CONSTRAINT fk_evidencias_denuncia
        FOREIGN KEY (denuncia_id) REFERENCES denuncias (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- VISTA PARA REVISAR EN PHPMYADMIN
-- Muestra cada denuncia con el nombre de su categoría y tipo
-- (en vez de números) y cuántas evidencias tiene.
-- --------------------------------------------------------

CREATE OR REPLACE SQL SECURITY INVOKER VIEW vista_denuncias AS
SELECT
    d.id,
    d.codigo,
    d.creada_en,
    d.estado,
    d.identificacion,
    c.nombre  AS categoria,
    t.nombre  AS tipo,
    d.nombre,
    d.apellidos,
    d.correo,
    d.telefono,
    d.fecha_incidente,
    d.lugar,
    d.persona_denunciada,
    d.descripcion,
    (SELECT COUNT(*) FROM evidencias e WHERE e.denuncia_id = d.id) AS evidencias
FROM denuncias d
INNER JOIN tipos_denuncia t ON t.id = d.tipo_id
INNER JOIN categorias     c ON c.id = t.categoria_id;


-- --------------------------------------------------------
-- CATÁLOGO INICIAL (provisional, pendiente de aprobación de PBS)
-- --------------------------------------------------------

INSERT IGNORE INTO categorias (clave, nombre, orden) VALUES
    ('etica',        'Ética y conducta',       1),
    ('laboral',      'Conducta laboral',       2),
    ('fraude',       'Fraude y corrupción',    3),
    ('seguridad',    'Seguridad',              4),
    ('cumplimiento', 'Cumplimiento normativo', 5),
    ('otros',        'Otros',                  6);

INSERT IGNORE INTO tipos_denuncia (categoria_id, nombre, orden)
SELECT c.id, t.nombre, t.orden
FROM categorias c
INNER JOIN (
    SELECT 'etica' AS clave, 'Conducta inapropiada' AS nombre, 1 AS orden
    UNION ALL SELECT 'etica',        'Conflicto de intereses',             2
    UNION ALL SELECT 'etica',        'Incumplimiento del código de ética', 3
    UNION ALL SELECT 'laboral',      'Acoso laboral',                      1
    UNION ALL SELECT 'laboral',      'Discriminación',                     2
    UNION ALL SELECT 'laboral',      'Maltrato',                           3
    UNION ALL SELECT 'laboral',      'Acoso sexual',                       4
    UNION ALL SELECT 'fraude',       'Fraude',                             1
    UNION ALL SELECT 'fraude',       'Soborno',                            2
    UNION ALL SELECT 'fraude',       'Corrupción',                         3
    UNION ALL SELECT 'fraude',       'Uso indebido de recursos',           4
    UNION ALL SELECT 'seguridad',    'Seguridad física',                   1
    UNION ALL SELECT 'seguridad',    'Seguridad de la información',        2
    UNION ALL SELECT 'seguridad',    'Riesgos laborales',                  3
    UNION ALL SELECT 'cumplimiento', 'Incumplimiento de políticas',        1
    UNION ALL SELECT 'cumplimiento', 'Incumplimiento legal',               2
    UNION ALL SELECT 'cumplimiento', 'Incumplimiento de procedimientos',   3
    UNION ALL SELECT 'otros',        'Otro tipo de incidente',             1
) AS t ON t.clave = c.clave;


-- --------------------------------------------------------
-- ADMINISTRADORES DEL PANEL (public/admin.php)
-- La contraseña se guarda cifrada con password_hash() de PHP,
-- nunca en texto plano. El primer administrador se crea desde
-- el propio panel: solo si no existe ninguno y solo desde la
-- computadora donde corre el servidor.
--
-- rol          : superadmin (todo y crea usuarios), admin (todo menos
--                crear usuarios) o lectura (solo consulta).
-- debe_cambiar : 1 mientras use una contraseña temporal.
-- Si la tabla ya existía sin estas columnas, importar actualizar_roles.sql.
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS administradores (
    id                 SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario            VARCHAR(50)  NOT NULL,
    nombre             VARCHAR(100) NOT NULL,
    contrasena         VARCHAR(255) NOT NULL,
    rol                ENUM('superadmin', 'admin', 'lectura') NOT NULL DEFAULT 'lectura',
    debe_cambiar       TINYINT(1)   NOT NULL DEFAULT 0,
    activo             TINYINT(1)   NOT NULL DEFAULT 1,
    intentos_fallidos  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta    DATETIME     NULL,
    ultimo_acceso      DATETIME     NULL,
    creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uk_administradores_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- HISTORIAL DE ESTADOS
-- Cada cambio de estado hecho desde el panel: quién, cuándo y por qué.
-- Se guarda también el nombre del administrador, para que el historial
-- siga siendo legible aunque esa cuenta se borre después (su id queda
-- en NULL). Si se borra una denuncia, se borra su historial.
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS historial_estados (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    denuncia_id           INT UNSIGNED NOT NULL,
    estado_anterior       ENUM('recibida', 'en_revision', 'cerrada') NOT NULL,
    estado_nuevo          ENUM('recibida', 'en_revision', 'cerrada') NOT NULL,
    comentario            VARCHAR(1000) NULL,
    administrador_id      SMALLINT UNSIGNED NULL,
    administrador_nombre  VARCHAR(100) NOT NULL,
    creado_en             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_historial_denuncia (denuncia_id, creado_en),
    KEY idx_historial_administrador (administrador_id),

    CONSTRAINT fk_historial_denuncia
        FOREIGN KEY (denuncia_id) REFERENCES denuncias (id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    CONSTRAINT fk_historial_administrador
        FOREIGN KEY (administrador_id) REFERENCES administradores (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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


-- --------------------------------------------------------
-- USUARIO DE LA APLICACIÓN
-- Solo puede leer, agregar, modificar y borrar filas de esta base;
-- no puede crear ni eliminar tablas.
-- La contraseña es solo para desarrollo local: en el servidor real
-- de PBS se debe usar una contraseña fuerte.
-- --------------------------------------------------------

CREATE USER IF NOT EXISTS 'pbs2026'@'localhost' IDENTIFIED BY 'admin123';
CREATE USER IF NOT EXISTS 'pbs2026'@'127.0.0.1' IDENTIFIED BY 'admin123';

GRANT SELECT, INSERT, UPDATE, DELETE ON pbs_formularios.* TO 'pbs2026'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON pbs_formularios.* TO 'pbs2026'@'127.0.0.1';

FLUSH PRIVILEGES;
