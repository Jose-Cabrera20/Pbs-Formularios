<?php

/*
 * ========================================
 * MODELO DE ADMINISTRADORES DEL PANEL
 * ========================================
 * Las contraseñas se guardan con password_hash() y se comprueban con
 * password_verify(): nunca se guardan ni se comparan en texto plano.
 */

declare(strict_types=1);

final class Administrador
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * ¿Existe al menos un administrador?
     */
    public function hayAdministradores(): bool
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM administradores')->fetchColumn() > 0;
    }

    /**
     * Datos para iniciar sesión.
     */
    public function buscarPorUsuario(string $usuario): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, usuario, nombre, contrasena, rol, debe_cambiar, activo
               FROM administradores
              WHERE usuario = ?'
        );

        $consulta->execute([$usuario]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Datos actuales de una cuenta.
     */
    public function buscar(int $id): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, usuario, nombre, contrasena, rol, debe_cambiar, activo, ultimo_acceso
               FROM administradores
              WHERE id = ?'
        );

        $consulta->execute([$id]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Crea la primera cuenta del panel, que es la superadmin.
     * Las demás se crean desde "Usuarios" (GestionUsuarios).
     */
    public function crear(string $usuario, string $nombre, string $contrasena): int
    {
        $this->pdo->prepare(
            "INSERT INTO administradores (usuario, nombre, contrasena, rol) VALUES (?, ?, ?, 'superadmin')"
        )->execute([$usuario, $nombre, password_hash($contrasena, PASSWORD_DEFAULT)]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Suma un intento de acceso. Al llegar al máximo, bloquea la cuenta
     * unos minutos y reinicia el contador; un acceso correcto lo limpia
     * todo (registrarAcceso). Lo suma la propia base en una sola consulta,
     * para que los intentos simultáneos no se pisen.
     *
     * @return bool false si la cuenta está bloqueada
     */
    public function registrarIntento(int $id, int $maximo, int $minutosBloqueo): bool
    {
        // El orden importa: bloqueado_hasta usa el contador antes de que cambie
        $consulta = $this->pdo->prepare(
            'UPDATE administradores
                SET bloqueado_hasta   = IF(intentos_fallidos + 1 >= ?, NOW() + INTERVAL ? MINUTE, NULL),
                    intentos_fallidos = IF(intentos_fallidos + 1 >= ?, 0, intentos_fallidos + 1)
              WHERE id = ? AND (bloqueado_hasta IS NULL OR bloqueado_hasta <= NOW())'
        );

        $consulta->execute([$maximo, $minutosBloqueo, $maximo, $id]);

        return $consulta->rowCount() === 1;
    }

    /**
     * Acceso correcto: limpia los intentos fallidos y anota la fecha.
     * Si PHP recomienda un cifrado más nuevo, actualiza la contraseña cifrada.
     */
    public function registrarAcceso(int $id, string $contrasena, string $cifrada): void
    {
        $this->pdo->prepare(
            'UPDATE administradores
                SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW()
              WHERE id = ?'
        )->execute([$id]);

        if (password_needs_rehash($cifrada, PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE administradores SET contrasena = ? WHERE id = ?')
                ->execute([password_hash($contrasena, PASSWORD_DEFAULT), $id]);
        }
    }
}
