-- ========================================================
-- LIMPIAR DENUNCIAS DE PRUEBA
-- ========================================================
--
-- ⚠ BORRA TODAS LAS DENUNCIAS, EVIDENCIAS E HISTORIAL REGISTRADOS
--   y reinicia la numeración (la siguiente será DEN-AAAA-0001).
--   Úsalo SOLO antes de publicar, para quitar las pruebas.
--   No se puede deshacer.
--
-- CÓMO USARLO
--   phpMyAdmin → pestaña "Importar" → elegir este archivo → "Importar".
--   (Con el usuario root; el usuario pbs2026 no tiene permiso para esto.)
--
-- DESPUÉS
--   Borrar a mano las carpetas de años dentro de storage\evidencias\
--   (por ejemplo storage\evidencias\2026\). No borres el archivo .gitkeep.
--
-- No toca las categorías, los tipos de denuncia ni los administradores.
-- ========================================================

USE pbs_formularios;

-- Se usa DELETE (no TRUNCATE): MariaDB no permite TRUNCATE en una
-- tabla referenciada por una llave foránea, aunque se desactiven.
DELETE FROM historial_estados;
DELETE FROM evidencias;
DELETE FROM denuncias;
DELETE FROM contador_codigos;

-- Los ids internos vuelven a empezar en 1
ALTER TABLE historial_estados AUTO_INCREMENT = 1;
ALTER TABLE evidencias AUTO_INCREMENT = 1;
ALTER TABLE denuncias AUTO_INCREMENT = 1;
