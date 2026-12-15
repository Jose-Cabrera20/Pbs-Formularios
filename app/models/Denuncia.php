<?php

/*
 * ========================================
 * MODELO DE DENUNCIAS
 * ========================================
 * Todo lo que habla con la base de datos sobre denuncias:
 *   - catalogo():  categorías y tipos activos para el formulario.
 *   - registrar(): guarda una denuncia y sus evidencias.
 *
 * Todas las consultas son preparadas: los datos del usuario nunca
 * se mezclan con el SQL.
 */

declare(strict_types=1);

final class Denuncia
{
    public function __construct(private PDO $pdo)
    {
    }


    // ========================================
    // CATÁLOGO
    // ========================================

    /**
     * Devuelve las categorías activas con sus tipos activos:
     * [ 'laboral' => ['nombre' => 'Conducta laboral', 'tipos' => ['Acoso laboral', ...]], ... ]
     */
    public function catalogo(): array
    {
        $filas = $this->pdo->query(
            'SELECT c.clave, c.nombre AS categoria, t.nombre AS tipo
               FROM categorias c
               INNER JOIN tipos_denuncia t ON t.categoria_id = c.id
              WHERE c.activa = 1 AND t.activo = 1
              ORDER BY c.orden, c.id, t.orden, t.id'
        )->fetchAll();

        $catalogo = [];

        foreach ($filas as $fila) {
            $catalogo[$fila['clave']]['nombre']  = $fila['categoria'];
            $catalogo[$fila['clave']]['tipos'][] = $fila['tipo'];
        }

        return $catalogo;
    }


    // ========================================
    // REGISTRAR
    // ========================================

    /**
     * Guarda la denuncia y sus evidencias en una sola transacción:
     * si algo falla, no queda nada guardado (ni se consume un número).
     *
     * Las evidencias se registran como "año/código/archivo" (ej.:
     * 2026/DEN-2026-0001/a1b2...pdf), relativo a storage/evidencias.
     *
     * @param array         $datos          Datos ya validados por el controlador.
     * @param array         $adjuntos       [ ['nombre','archivo','extension','mime','tamano'], ... ]
     * @param callable|null $moverArchivos  function (int $anio, string $codigo): void
     *                                      Se llama antes de confirmar; si lanza un
     *                                      error, no se guarda nada.
     * @return array ['id' => int, 'codigo' => string, 'creada_en' => string]
     */
    public function registrar(array $datos, array $adjuntos, ?callable $moverArchivos = null): array
    {
        $this->pdo->beginTransaction();

        try {

            $tipoId = $this->buscarTipo($datos['categoria'], $datos['tipo']);

            [$anio, $numero] = $this->siguienteNumero();

            $codigo = sprintf('DEN-%d-%04d', $anio, $numero);

            // En modo anónimo nunca se guardan datos personales
            $anonima = $datos['identificacion'] === 'anonima';

            $consulta = $this->pdo->prepare(
                'INSERT INTO denuncias
                    (codigo, anio, numero, identificacion, tipo_id,
                     nombre, apellidos, correo, telefono,
                     fecha_incidente, lugar, persona_denunciada, descripcion)
                 VALUES
                    (:codigo, :anio, :numero, :identificacion, :tipo_id,
                     :nombre, :apellidos, :correo, :telefono,
                     :fecha, :lugar, :persona, :descripcion)'
            );

            $consulta->execute([
                'codigo'         => $codigo,
                'anio'           => $anio,
                'numero'         => $numero,
                'identificacion' => $datos['identificacion'],
                'tipo_id'        => $tipoId,
                'nombre'         => $anonima ? null : $this->nulo($datos['nombre']),
                'apellidos'      => $anonima ? null : $this->nulo($datos['apellidos']),
                'correo'         => $anonima ? null : $this->nulo($datos['correo']),
                'telefono'       => $anonima ? null : $this->nulo($datos['telefono']),
                'fecha'          => $this->nulo($datos['fecha']),
                'lugar'          => $datos['lugar'],
                'persona'        => $datos['persona'],
                'descripcion'    => $datos['descripcion'],
            ]);

            $id = (int) $this->pdo->lastInsertId();

            $this->registrarEvidencias($id, "{$anio}/{$codigo}", $adjuntos);

            // Mover los archivos físicos dentro de la transacción:
            // si falla, se deshace también el registro en la base
            if ($moverArchivos !== null) {
                $moverArchivos($anio, $codigo);
            }

            $creada = $this->pdo->prepare('SELECT creada_en FROM denuncias WHERE id = ?');
            $creada->execute([$id]);

            $this->pdo->commit();

            return [
                'id'        => $id,
                'codigo'    => $codigo,
                'creada_en' => (string) $creada->fetchColumn(),
            ];

        } catch (Throwable $error) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }


    // ========================================
    // APOYO
    // ========================================

    /**
     * Id del tipo a partir de la clave de categoría y el nombre del tipo.
     */
    private function buscarTipo(string $categoria, string $tipo): int
    {
        $consulta = $this->pdo->prepare(
            'SELECT t.id
               FROM tipos_denuncia t
               INNER JOIN categorias c ON c.id = t.categoria_id
              WHERE c.clave = ? AND t.nombre = ? AND c.activa = 1 AND t.activo = 1'
        );

        $consulta->execute([$categoria, $tipo]);

        $id = $consulta->fetchColumn();

        if ($id === false) {
            throw new RuntimeException('La categoría o el tipo de denuncia no existen.');
        }

        return (int) $id;
    }

    /**
     * Siguiente número del año. La fila del año queda bloqueada hasta el
     * final de la transacción, así dos envíos simultáneos nunca reciben
     * el mismo número. El 1 de enero empieza de nuevo en 1.
     *
     * @return array{0:int, 1:int} [año, número]
     */
    private function siguienteNumero(): array
    {
        $anio = (int) date('Y');

        $this->pdo->prepare(
            'INSERT INTO contador_codigos (anio, ultimo) VALUES (?, 1)
             ON DUPLICATE KEY UPDATE ultimo = ultimo + 1'
        )->execute([$anio]);

        $consulta = $this->pdo->prepare('SELECT ultimo FROM contador_codigos WHERE anio = ?');
        $consulta->execute([$anio]);

        return [$anio, (int) $consulta->fetchColumn()];
    }

    private function registrarEvidencias(int $denunciaId, string $carpeta, array $adjuntos): void
    {
        if (!$adjuntos) {
            return;
        }

        $consulta = $this->pdo->prepare(
            'INSERT INTO evidencias (denuncia_id, nombre_original, archivo, extension, mime, tamano)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($adjuntos as $adjunto) {
            $consulta->execute([
                $denunciaId,
                $adjunto['nombre'],
                $carpeta . '/' . $adjunto['archivo'],
                $adjunto['extension'],
                $adjunto['mime'],
                $adjunto['tamano'],
            ]);
        }
    }

    /**
     * Convierte un texto vacío en NULL para la base.
     */
    private function nulo(?string $valor): ?string
    {
        return ($valor === null || $valor === '') ? null : $valor;
    }
}
