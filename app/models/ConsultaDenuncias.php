<?php

/*
 * ========================================
 * CONSULTAS DEL PANEL (SOLO LECTURA)
 * ========================================
 * Listado, filtros y detalle de las denuncias guardadas.
 * Todas las consultas son preparadas.
 */

declare(strict_types=1);

final class ConsultaDenuncias
{
    public const ESTADOS = [
        'recibida'    => 'Recibida',
        'en_revision' => 'En revisión',
        'cerrada'     => 'Cerrada',
    ];

    public const MODOS = [
        'confidencial' => 'Confidencial',
        'anonimizada'  => 'Anonimizada',
        'anonima'      => 'Anónima',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Todas las categorías (también las inactivas, porque puede haber
     * denuncias antiguas con ellas): [ 'laboral' => 'Conducta laboral', ... ]
     */
    public function categorias(): array
    {
        $filas = $this->pdo->query('SELECT clave, nombre FROM categorias ORDER BY orden, id')->fetchAll();

        return array_column($filas, 'nombre', 'clave');
    }

    /**
     * Cantidad de denuncias por estado, más el total.
     */
    public function resumen(): array
    {
        $resumen = array_fill_keys(array_keys(self::ESTADOS), 0);

        foreach ($this->pdo->query('SELECT estado, COUNT(*) AS cantidad FROM denuncias GROUP BY estado') as $fila) {
            $resumen[$fila['estado']] = (int) $fila['cantidad'];
        }

        $resumen['total'] = array_sum($resumen);

        return $resumen;
    }

    /**
     * Página del listado, de la más reciente a la más antigua.
     *
     * @param array $filtros ['busqueda', 'estado', 'modo', 'categoria'] ya validados
     * @return array ['filas' => array, 'total' => int]
     */
    public function listar(array $filtros, int $pagina, int $porPagina): array
    {
        $condiciones = [];
        $parametros  = [];

        if ($filtros['busqueda'] !== '') {
            $condiciones[] = '(d.codigo LIKE :b1 OR d.persona_denunciada LIKE :b2 OR d.lugar LIKE :b3)';
            $texto = '%' . addcslashes($filtros['busqueda'], '%_\\') . '%';
            $parametros['b1'] = $parametros['b2'] = $parametros['b3'] = $texto;
        }

        if ($filtros['estado'] !== '') {
            $condiciones[] = 'd.estado = :estado';
            $parametros['estado'] = $filtros['estado'];
        }

        if ($filtros['modo'] !== '') {
            $condiciones[] = 'd.identificacion = :modo';
            $parametros['modo'] = $filtros['modo'];
        }

        if ($filtros['categoria'] !== '') {
            $condiciones[] = 'c.clave = :categoria';
            $parametros['categoria'] = $filtros['categoria'];
        }

        $desde = 'FROM denuncias d
                  INNER JOIN tipos_denuncia t ON t.id = d.tipo_id
                  INNER JOIN categorias     c ON c.id = t.categoria_id'
               . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '');

        $conteo = $this->pdo->prepare('SELECT COUNT(*) ' . $desde);
        $conteo->execute($parametros);
        $total = (int) $conteo->fetchColumn();

        $porPagina = max(1, $porPagina);
        $inicio    = (max(1, $pagina) - 1) * $porPagina;

        $consulta = $this->pdo->prepare(
            'SELECT d.id, d.codigo, d.creada_en, d.estado, d.identificacion,
                    c.nombre AS categoria, t.nombre AS tipo, d.persona_denunciada,
                    (SELECT COUNT(*) FROM evidencias e WHERE e.denuncia_id = d.id) AS evidencias '
            . $desde
            . ' ORDER BY d.creada_en DESC, d.id DESC'
            . ' LIMIT ' . (int) $porPagina . ' OFFSET ' . (int) $inicio
        );

        $consulta->execute($parametros);

        return ['filas' => $consulta->fetchAll(), 'total' => $total];
    }

    /**
     * Una denuncia con los nombres de su categoría y tipo.
     */
    public function buscar(int $id): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT d.*, c.nombre AS categoria, t.nombre AS tipo
               FROM denuncias d
               INNER JOIN tipos_denuncia t ON t.id = d.tipo_id
               INNER JOIN categorias     c ON c.id = t.categoria_id
              WHERE d.id = ?'
        );

        $consulta->execute([$id]);

        return $consulta->fetch() ?: null;
    }

    public function evidencias(int $denunciaId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, nombre_original, extension, mime, tamano, subida_en
               FROM evidencias
              WHERE denuncia_id = ?
              ORDER BY id'
        );

        $consulta->execute([$denunciaId]);

        return $consulta->fetchAll();
    }

    public function evidencia(int $id): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, denuncia_id, nombre_original, archivo, extension, mime, tamano
               FROM evidencias
              WHERE id = ?'
        );

        $consulta->execute([$id]);

        return $consulta->fetch() ?: null;
    }
}
