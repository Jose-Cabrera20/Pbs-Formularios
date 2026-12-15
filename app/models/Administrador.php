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
     * Datos para iniciar sesión. "bloqueado" es 1 mientras dure el bloqueo
     * por intentos fallidos.
     */
    public function buscarPorUsuario(string $usuario): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, usuario, nombre, contrasena, activo, intentos_fallidos,
                    (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado
               FROM administradores
              WHERE usuario = ?'
        );

        $consulta->execute([$usuario]);

        return $consulta->fetch() ?: null;
    }

    /**
     * Comprueba que la cuenta de una sesión abierta sigue existiendo y activa.
     */
    public function estaActivo(int $id): bool
    {
        $consulta = $this->pdo->prepare('SELECT activo FROM administradores WHERE id = ?');
        $consulta->execute([$id]);

        return (int) $consulta->fetchColumn() === 1;
    }

    public function crear(string $usuario, string $nombre, string $contrasena): int
    {
        $this->pdo->prepare(
            'INSERT INTO administradores (usuario, nombre, contrasena) VALUES (?, ?, ?)'
        )->execute([$usuario, $nombre, password_hash($contrasena, PASSWORD_DEFAULT)]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Suma un intento fallido. Al llegar al máximo, bloquea la cuenta
     * unos minutos y reinicia el contador.
     */
    public function registrarFallo(int $id, int $intentosActuales, int $maximo, int $minutosBloqueo): void
    {
        $intentos = $intentosActuales + 1;

        if ($intentos >= $maximo) {
            $this->pdo->prepare(
                'UPDATE administradores
                    SET intentos_fallidos = 0,
                        bloqueado_hasta = NOW() + INTERVAL ? MINUTE
                  WHERE id = ?'
            )->execute([$minutosBloqueo, $id]);

            return;
        }

        $this->pdo->prepare('UPDATE administradores SET intentos_fallidos = ? WHERE id = ?')
            ->execute([$intentos, $id]);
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
