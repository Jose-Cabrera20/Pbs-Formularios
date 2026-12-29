<?php

/*
 * ========================================
 * GESTIÓN DE USUARIOS DEL PANEL
 * ========================================
 * Crear y modificar las cuentas del panel. Cada cambio deja constancia
 * de quién lo hizo y cuándo (tabla historial_usuarios).
 */

declare(strict_types=1);

final class GestionUsuarios
{
    public const ROLES = [
        'superadmin' => 'Superadmin',
        'admin'      => 'Administrador',
        'lectura'    => 'Solo lectura',
    ];

    /** Roles que se pueden dar desde el panel. */
    public const ASIGNABLES = ['admin', 'lectura'];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Todas las cuentas: superadmin, administradores y solo lectura.
     */
    public function listar(): array
    {
        return $this->pdo->query(
            'SELECT id, usuario, nombre, rol, activo, ultimo_acceso
               FROM administradores
              ORDER BY rol, nombre, id'
        )->fetchAll();
    }

    /**
     * Cambios de una cuenta, del más reciente al más antiguo.
     */
    public function historial(int $cuentaId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT detalle, autor_nombre, creado_en
               FROM historial_usuarios
              WHERE cuenta_id = ?
              ORDER BY creado_en DESC, id DESC'
        );

        $consulta->execute([$cuentaId]);

        return $consulta->fetchAll();
    }

    /**
     * Contraseña aleatoria, por ejemplo k7Hm-Rt4x-9Qwp. Solo sirve para
     * entrar la primera vez: el panel obliga a cambiarla.
     */
    public static function contrasenaTemporal(): string
    {
        // Sin caracteres que se confunden al leerlos: 0 O o, 1 l I i
        $caracteres = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $clave      = '';

        for ($i = 0; $i < 12; $i++) {
            $clave .= $caracteres[random_int(0, strlen($caracteres) - 1)];
        }

        return implode('-', str_split($clave, 4));
    }


    // ========================================
    // CAMBIOS
    // ========================================
    // $autor y $cuenta: ['id' => int, 'usuario' => string, 'nombre' => string, ...]

    public function crear(string $usuario, string $nombre, string $rol, string $contrasena, array $autor): void
    {
        $this->guardarConHistorial(
            'INSERT INTO administradores (usuario, nombre, rol, contrasena, debe_cambiar) VALUES (?, ?, ?, ?, 1)',
            [$usuario, $nombre, $rol, password_hash($contrasena, PASSWORD_DEFAULT)],
            ['id' => null, 'usuario' => $usuario],
            'Cuenta creada como ' . self::ROLES[$rol],
            $autor
        );
    }

    /**
     * @return bool false si no había nada que cambiar
     */
    public function editar(array $cuenta, string $nombre, string $rol, array $autor): bool
    {
        $cambios = [];

        if ($rol !== $cuenta['rol']) {
            $cambios[] = 'Rol cambiado: ' . self::ROLES[$cuenta['rol']] . ' → ' . self::ROLES[$rol];
        }

        if ($nombre !== $cuenta['nombre']) {
            $cambios[] = 'Nombre cambiado: ' . $cuenta['nombre'] . ' → ' . $nombre;
        }

        if (!$cambios) {
            return false;
        }

        $this->guardarConHistorial(
            'UPDATE administradores SET nombre = ?, rol = ? WHERE id = ?',
            [$nombre, $rol, $cuenta['id']],
            $cuenta,
            implode('. ', $cambios),
            $autor
        );

        return true;
    }

    public function activar(array $cuenta, bool $activo, array $autor): void
    {
        $this->guardarConHistorial(
            'UPDATE administradores SET activo = ? WHERE id = ?',
            [(int) $activo, $cuenta['id']],
            $cuenta,
            $activo ? 'Cuenta activada' : 'Cuenta desactivada',
            $autor
        );
    }

    /**
     * Pone una contraseña nueva y quita el bloqueo por intentos fallidos.
     * Si es temporal, la persona tendrá que cambiarla al entrar.
     */
    public function cambiarContrasena(array $cuenta, string $contrasena, bool $temporal, array $autor): void
    {
        $this->guardarConHistorial(
            'UPDATE administradores
                SET contrasena = ?, debe_cambiar = ?, intentos_fallidos = 0, bloqueado_hasta = NULL
              WHERE id = ?',
            [password_hash($contrasena, PASSWORD_DEFAULT), (int) $temporal, $cuenta['id']],
            $cuenta,
            $temporal ? 'Contraseña temporal generada' : 'Contraseña cambiada por la propia persona',
            $autor
        );
    }

    /**
     * Guarda el cambio y su línea de historial en una sola transacción:
     * o se guardan los dos, o ninguno.
     */
    private function guardarConHistorial(string $sql, array $parametros, array $cuenta, string $detalle, array $autor): void
    {
        $this->pdo->beginTransaction();

        try {

            $this->pdo->prepare($sql)->execute($parametros);

            $this->pdo->prepare(
                'INSERT INTO historial_usuarios (cuenta_id, cuenta_usuario, detalle, autor_id, autor_nombre)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $cuenta['id'] ?? $this->pdo->lastInsertId(),
                $cuenta['usuario'],
                $detalle,
                $autor['id'],
                $autor['nombre'],
            ]);

            $this->pdo->commit();

        } catch (Throwable $error) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }
}
