<?php

/*
 * ========================================
 * GESTIÓN DE DENUNCIAS (PANEL)
 * ========================================
 * Cambio de estado y su historial. Cada cambio deja constancia de
 * quién lo hizo, cuándo y por qué.
 */

declare(strict_types=1);

final class GestionDenuncias
{
    /** Caracteres máximos del comentario de un cambio de estado. */
    public const LARGO_COMENTARIO = 1000;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Cambios de estado de una denuncia, del más reciente al más antiguo.
     */
    public function historial(int $denunciaId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT estado_anterior, estado_nuevo, comentario, administrador_nombre, creado_en
               FROM historial_estados
              WHERE denuncia_id = ?
              ORDER BY creado_en DESC, id DESC'
        );

        $consulta->execute([$denunciaId]);

        return $consulta->fetchAll();
    }

    /**
     * Cambia el estado y registra el cambio en el historial, en una sola
     * transacción: o se guardan los dos, o ninguno.
     *
     * Solo cambia si la denuncia sigue en $estadoActual; así, si otra
     * persona la cambió mientras tanto, no se pisa su cambio.
     *
     * @param array $administrador ['id' => int, 'nombre' => string]
     * @return bool false si la denuncia ya no estaba en $estadoActual
     */
    public function cambiarEstado(
        int $denunciaId,
        string $estadoActual,
        string $estadoNuevo,
        ?string $comentario,
        array $administrador
    ): bool {

        $this->pdo->beginTransaction();

        try {

            $cambio = $this->pdo->prepare('UPDATE denuncias SET estado = ? WHERE id = ? AND estado = ?');
            $cambio->execute([$estadoNuevo, $denunciaId, $estadoActual]);

            if ($cambio->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare(
                'INSERT INTO historial_estados
                    (denuncia_id, estado_anterior, estado_nuevo, comentario, administrador_id, administrador_nombre)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                $denunciaId,
                $estadoActual,
                $estadoNuevo,
                ($comentario === null || $comentario === '') ? null : $comentario,
                $administrador['id'],
                $administrador['nombre'],
            ]);

            $this->pdo->commit();

            return true;

        } catch (Throwable $error) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }
}
