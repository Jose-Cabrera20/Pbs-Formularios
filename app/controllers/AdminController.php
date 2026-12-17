<?php

/*
 * ========================================
 * CONTROLADOR DEL PANEL DE ADMINISTRACIÓN
 * ========================================
 * Inicio de sesión, listado, detalle, cambio de estado y descarga de evidencias.
 * Todas las pantallas, salvo "entrar" y "configurar", exigen sesión.
 */

declare(strict_types=1);

final class AdminController
{
    /**
     * Hash de relleno: si el usuario no existe se compara igual contra él,
     * para que la respuesta tarde lo mismo y no revele qué usuarios existen.
     */
    private const HASH_RELLENO = '$2y$10$PxA3Cc9ZaqASWYE6.NU1j.193LJkk9ZfvwgP/xLC07GqJYXF0jMae';

    /** Adjuntos que el navegador puede abrir directamente. */
    private const VISIBLES = ['pdf', 'jpg', 'jpeg', 'png'];

    private ?Administrador $administradores = null;
    private ?ConsultaDenuncias $consulta = null;
    private ?GestionDenuncias $gestion = null;

    public function __construct(private array $config)
    {
    }


    // ========================================
    // INICIO DE SESIÓN
    // ========================================

    public function entrar(): void
    {
        if ($this->usuarioActual()) {
            $this->ir('listado');
        }

        if (!$this->administradores()->hayAdministradores()) {
            $this->ir('configurar');
        }

        $this->mostrar('login', [
            'titulo'  => 'Iniciar sesión',
            'error'   => flash_obtener('error'),
            'aviso'   => flash_obtener('aviso'),
            'usuarioEscrito' => flash_obtener('usuario', ''),
        ]);
    }

    public function entrarPost(): void
    {
        if (!csrf_valido()) {
            flash_guardar('error', 'La sesión expiró. Vuelve a intentarlo.');
            $this->ir('entrar');
        }

        $usuario    = trim((string) ($_POST['usuario'] ?? ''));
        $contrasena = (string) ($_POST['contrasena'] ?? '');

        $panel = $this->config['panel'];
        $fila  = $usuario !== '' ? $this->administradores()->buscarPorUsuario($usuario) : null;

        if ($fila && (int) $fila['bloqueado'] === 1) {
            flash_guardar('error', 'Demasiados intentos fallidos. Espera ' . $panel['minutos_bloqueo'] . ' minutos e inténtalo de nuevo.');
            flash_guardar('usuario', $usuario);
            $this->ir('entrar');
        }

        $correcta = password_verify($contrasena, $fila['contrasena'] ?? self::HASH_RELLENO);

        if (!$fila || !$correcta || (int) $fila['activo'] !== 1) {

            if ($fila) {
                $this->administradores()->registrarFallo(
                    (int) $fila['id'],
                    (int) $fila['intentos_fallidos'],
                    $panel['intentos_maximos'],
                    $panel['minutos_bloqueo']
                );
            }

            sleep(1); // Frena los intentos automáticos

            flash_guardar('error', 'Usuario o contraseña incorrectos.');
            flash_guardar('usuario', $usuario);
            $this->ir('entrar');
        }

        $this->administradores()->registrarAcceso((int) $fila['id'], $contrasena, $fila['contrasena']);

        // Nueva sesión al entrar (evita que alguien reutilice un id anterior)
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        $_SESSION['panel'] = [
            'id'               => (int) $fila['id'],
            'usuario'          => $fila['usuario'],
            'nombre'           => $fila['nombre'],
            'ultima_actividad' => time(),
        ];

        $this->ir('listado');
    }

    public function salir(): void
    {
        if (csrf_valido()) {
            $this->cerrarSesion();
            flash_guardar('aviso', 'Cerraste sesión.');
        }

        $this->ir('entrar');
    }


    // ========================================
    // PRIMER ADMINISTRADOR
    // ========================================

    /**
     * Solo existe mientras no haya ningún administrador, y solo se puede
     * usar desde la misma computadora donde corre el servidor.
     */
    public function configurar(): void
    {
        $this->exigirConfiguracionPermitida();

        $this->mostrar('configurar', [
            'titulo'  => 'Crear administrador',
            'minimo'  => $this->config['panel']['contrasena_minima'],
            'errores' => flash_obtener('errores', []),
            'datos'   => flash_obtener('datos', ['usuario' => '', 'nombre' => '']),
        ]);
    }

    public function configurarPost(): void
    {
        $this->exigirConfiguracionPermitida();

        if (!csrf_valido()) {
            flash_guardar('errores', ['general' => 'La sesión expiró. Vuelve a intentarlo.']);
            $this->ir('configurar');
        }

        $datos = [
            'usuario' => trim((string) ($_POST['usuario'] ?? '')),
            'nombre'  => trim((string) ($_POST['nombre'] ?? '')),
        ];

        $contrasena   = (string) ($_POST['contrasena'] ?? '');
        $confirmacion = (string) ($_POST['confirmacion'] ?? '');
        $minimo       = $this->config['panel']['contrasena_minima'];

        $errores = [];

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $datos['usuario'])) {
            $errores['usuario'] = 'Usa entre 3 y 50 letras, números, puntos, guiones o guiones bajos, sin espacios.';
        }

        if (mb_strlen($datos['nombre']) < 2 || mb_strlen($datos['nombre']) > 100) {
            $errores['nombre'] = 'Escribe tu nombre (entre 2 y 100 caracteres).';
        }

        if (mb_strlen($contrasena) < $minimo) {
            $errores['contrasena'] = "La contraseña debe tener al menos {$minimo} caracteres.";
        } elseif (strlen($contrasena) > 72) {
            $errores['contrasena'] = 'La contraseña no puede tener más de 72 caracteres.';
        } elseif ($contrasena !== $confirmacion) {
            $errores['confirmacion'] = 'Las contraseñas no coinciden.';
        }

        if ($errores) {
            flash_guardar('errores', $errores);
            flash_guardar('datos', $datos);
            $this->ir('configurar');
        }

        $this->administradores()->crear($datos['usuario'], $datos['nombre'], $contrasena);

        flash_guardar('aviso', 'Administrador creado. Ya puedes iniciar sesión.');
        $this->ir('entrar');
    }


    // ========================================
    // LISTADO Y DETALLE
    // ========================================

    public function listado(): void
    {
        $usuario = $this->exigirSesion();

        $filtros = $this->filtros();
        $pagina  = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = $this->config['panel']['por_pagina'];

        $resultado = $this->consulta()->listar($filtros, $pagina, $porPagina);
        $paginas   = max(1, (int) ceil($resultado['total'] / $porPagina));

        // Si piden una página que ya no existe, ir a la última
        if ($pagina > $paginas) {
            $pagina    = $paginas;
            $resultado = $this->consulta()->listar($filtros, $pagina, $porPagina);
        }

        $this->mostrar('listado', [
            'titulo'     => 'Denuncias',
            'usuario'    => $usuario,
            'filtros'    => $filtros,
            'hayFiltros' => implode('', $filtros) !== '',
            'denuncias'  => $resultado['filas'],
            'total'      => $resultado['total'],
            'pagina'     => $pagina,
            'paginas'    => $paginas,
            'porPagina'  => $porPagina,
            'resumen'    => $this->consulta()->resumen(),
            'categorias' => $this->consulta()->categorias(),
            'estados'    => ConsultaDenuncias::ESTADOS,
            'modos'      => ConsultaDenuncias::MODOS,
        ]);
    }

    public function ver(): void
    {
        $usuario = $this->exigirSesion();

        $denuncia = $this->consulta()->buscar((int) ($_GET['id'] ?? 0));

        if (!$denuncia) {
            $this->noEncontrado($usuario, 'La denuncia que buscas no existe.');
        }

        $id = (int) $denuncia['id'];

        $this->mostrar('detalle', [
            'titulo'      => $denuncia['codigo'],
            'usuario'     => $usuario,
            'denuncia'    => $denuncia,
            'evidencias'  => $this->consulta()->evidencias($id),
            'historial'   => $this->gestion()->historial($id),
            'estados'     => ConsultaDenuncias::ESTADOS,
            'modos'       => ConsultaDenuncias::MODOS,
            'visibles'    => self::VISIBLES,
            'volver'      => $this->urlVolver(),
            'urlEstado'   => $this->urlDenuncia('estado', $id),
            'largoComentario' => GestionDenuncias::LARGO_COMENTARIO,

            // Resultado del último cambio de estado (mensajes de una sola vez)
            'estadoOk'         => flash_obtener('estado_ok'),
            'estadoError'      => flash_obtener('estado_error'),
            'estadoElegido'    => flash_obtener('estado_elegido'),
            'comentarioPrevio' => flash_obtener('estado_comentario', ''),
        ]);
    }


    // ========================================
    // CAMBIO DE ESTADO
    // ========================================

    /**
     * Cambia el estado de una denuncia y lo anota en el historial.
     * Se puede pasar a cualquier estado; el comentario es obligatorio
     * al cerrar una denuncia y al reabrir una cerrada.
     */
    public function cambiarEstado(): void
    {
        $usuario = $this->exigirSesion();

        $id     = (int) ($_GET['id'] ?? 0);
        $volver = $this->urlDenuncia('ver', $id);

        if (!csrf_valido()) {
            flash_guardar('estado_error', 'La sesión expiró. Vuelve a intentarlo.');
            $this->irUrl($volver);
        }

        $denuncia = $this->consulta()->buscar($id);

        if (!$denuncia) {
            $this->noEncontrado($usuario, 'La denuncia que buscas no existe.');
        }

        $texto = fn(string $clave): string => is_string($_POST[$clave] ?? null) ? trim($_POST[$clave]) : '';

        $nuevo      = $texto('estado');
        $esperado   = $texto('estado_actual');
        $comentario = str_replace(["\r\n", "\r"], "\n", $texto('comentario'));
        $actual     = $denuncia['estado'];
        $estados    = ConsultaDenuncias::ESTADOS;

        $error = null;

        if (!isset($estados[$nuevo])) {
            $error = 'Selecciona un estado válido.';
        } elseif ($esperado !== $actual) {
            $error = 'El estado de esta denuncia cambió mientras la revisabas. Revisa el historial e inténtalo de nuevo.';
        } elseif ($nuevo === $actual) {
            $error = 'La denuncia ya está en estado "' . $estados[$actual] . '".';
        } elseif ($comentario === '' && $actual === 'cerrada') {
            $error = 'Escribe un comentario explicando por qué se reabre la denuncia.';
        } elseif ($comentario === '' && $nuevo === 'cerrada') {
            $error = 'Escribe un comentario explicando cómo se resolvió la denuncia.';
        } elseif (mb_strlen($comentario) > GestionDenuncias::LARGO_COMENTARIO) {
            $error = 'El comentario admite como máximo ' . GestionDenuncias::LARGO_COMENTARIO . ' caracteres.';
        }

        if ($error === null) {

            $guardado = $this->gestion()->cambiarEstado($id, $actual, $nuevo, $comentario, $usuario);

            if ($guardado) {
                flash_guardar('estado_ok', 'Estado actualizado: ' . $estados[$actual] . ' → ' . $estados[$nuevo] . '.');
                $this->irUrl($volver);
            }

            $error = 'El estado de esta denuncia cambió mientras la revisabas. Revisa el historial e inténtalo de nuevo.';
        }

        flash_guardar('estado_error', $error);
        flash_guardar('estado_elegido', isset($estados[$nuevo]) ? $nuevo : null);
        flash_guardar('estado_comentario', mb_substr($comentario, 0, GestionDenuncias::LARGO_COMENTARIO));

        $this->irUrl($volver);
    }


    // ========================================
    // EVIDENCIAS
    // ========================================

    /**
     * Entrega un adjunto guardado en storage/evidencias (carpeta que no es
     * accesible desde el navegador). ?modo=ver lo abre en el navegador
     * (solo PDF e imágenes); por defecto se descarga.
     */
    public function evidencia(): void
    {
        $usuario = $this->exigirSesion();

        $evidencia = $this->consulta()->evidencia((int) ($_GET['id'] ?? 0));

        $base = realpath($this->config['rutas']['evidencias']);
        $ruta = $evidencia && $base ? realpath($base . DIRECTORY_SEPARATOR . $evidencia['archivo']) : false;

        // El archivo debe existir y estar dentro de storage/evidencias
        if (!$ruta || !is_file($ruta) || !str_starts_with($ruta, $base . DIRECTORY_SEPARATOR)) {
            $this->noEncontrado($usuario, 'El archivo no existe o fue movido.');
        }

        $verEnNavegador = ($_GET['modo'] ?? '') === 'ver'
            && in_array(strtolower($evidencia['extension']), self::VISIBLES, true);

        $nombre = $evidencia['nombre_original'];
        $nombreSimple = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombre) ?: 'evidencia';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $evidencia['mime']);
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header(sprintf(
            'Content-Disposition: %s; filename="%s"; filename*=UTF-8\'\'%s',
            $verEnNavegador ? 'inline' : 'attachment',
            $nombreSimple,
            rawurlencode($nombre)
        ));

        readfile($ruta);
        exit;
    }


    // ========================================
    // ERRORES
    // ========================================

    public function errorServicio(?string $detalle): void
    {
        $this->mostrar('error', [
            'titulo'  => 'Servicio no disponible',
            'usuario' => $_SESSION['panel'] ?? null,
            'mensaje' => 'No se pudo consultar la base de datos. Inténtalo de nuevo en unos minutos.',
            'detalle' => $detalle,
        ]);
    }

    private function noEncontrado(array $usuario, string $mensaje): never
    {
        http_response_code(404);

        $this->mostrar('error', [
            'titulo'  => 'No encontrado',
            'usuario' => $usuario,
            'mensaje' => $mensaje,
            'detalle' => null,
        ]);

        exit;
    }


    // ========================================
    // SESIÓN
    // ========================================

    /**
     * Datos del administrador con sesión abierta, o null. Cierra la sesión
     * si pasó el tiempo de inactividad o si la cuenta fue desactivada.
     */
    private function usuarioActual(): ?array
    {
        $sesion = $_SESSION['panel'] ?? null;

        if (!is_array($sesion)) {
            return null;
        }

        $limite = $this->config['panel']['minutos_inactividad'] * 60;

        if (time() - (int) ($sesion['ultima_actividad'] ?? 0) > $limite) {
            $this->cerrarSesion();
            flash_guardar('aviso', 'Tu sesión se cerró por inactividad.');
            return null;
        }

        if (!$this->administradores()->estaActivo((int) $sesion['id'])) {
            $this->cerrarSesion();
            return null;
        }

        $_SESSION['panel']['ultima_actividad'] = time();

        return $_SESSION['panel'];
    }

    private function exigirSesion(): array
    {
        return $this->usuarioActual() ?? $this->ir('entrar');
    }

    private function cerrarSesion(): void
    {
        unset($_SESSION['panel'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
    }

    private function exigirConfiguracionPermitida(): void
    {
        $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

        if (!$local || $this->administradores()->hayAdministradores()) {
            $this->ir('entrar');
        }
    }


    // ========================================
    // APOYO
    // ========================================

    /**
     * Filtros del listado; los valores que no existen se ignoran.
     */
    private function filtros(): array
    {
        $texto = fn(string $clave): string => is_string($_GET[$clave] ?? null) ? trim($_GET[$clave]) : '';

        $filtros = [
            'busqueda'  => mb_substr($texto('busqueda'), 0, 100),
            'estado'    => $texto('estado'),
            'modo'      => $texto('modo'),
            'categoria' => $texto('categoria'),
        ];

        if (!isset(ConsultaDenuncias::ESTADOS[$filtros['estado']])) {
            $filtros['estado'] = '';
        }

        if (!isset(ConsultaDenuncias::MODOS[$filtros['modo']])) {
            $filtros['modo'] = '';
        }

        if (!isset($this->consulta()->categorias()[$filtros['categoria']])) {
            $filtros['categoria'] = '';
        }

        return $filtros;
    }

    /**
     * Enlace para volver al listado conservando los filtros y la página.
     */
    private function urlVolver(): string
    {
        $parametros = $this->parametrosListado();

        return 'admin.php' . ($parametros ? '?' . http_build_query($parametros) : '');
    }

    /**
     * Enlace a una acción sobre una denuncia (ver, estado) que conserva
     * los filtros del listado para poder volver a él.
     */
    private function urlDenuncia(string $accion, int $id): string
    {
        return 'admin.php?' . http_build_query(['accion' => $accion, 'id' => $id] + $this->parametrosListado());
    }

    /**
     * Filtros y página del listado que vienen en la dirección.
     */
    private function parametrosListado(): array
    {
        return array_filter([
            'busqueda'  => $_GET['busqueda'] ?? '',
            'estado'    => $_GET['estado'] ?? '',
            'modo'      => $_GET['modo'] ?? '',
            'categoria' => $_GET['categoria'] ?? '',
            'pagina'    => $_GET['pagina'] ?? '',
        ], fn($valor) => is_string($valor) && $valor !== '');
    }

    private function ir(string $accion): never
    {
        $this->irUrl('admin.php?accion=' . rawurlencode($accion));
    }

    private function irUrl(string $url): never
    {
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function mostrar(string $vista, array $variables = []): void
    {
        extract($variables, EXTR_SKIP);

        $usuario ??= null;

        require __DIR__ . '/../views/admin/layout/header.php';
        require __DIR__ . '/../views/admin/' . $vista . '.php';
        require __DIR__ . '/../views/admin/layout/footer.php';
    }

    private function administradores(): Administrador
    {
        return $this->administradores ??= new Administrador(Database::conexion());
    }

    private function consulta(): ConsultaDenuncias
    {
        return $this->consulta ??= new ConsultaDenuncias(Database::conexion());
    }

    private function gestion(): GestionDenuncias
    {
        return $this->gestion ??= new GestionDenuncias(Database::conexion());
    }
}
