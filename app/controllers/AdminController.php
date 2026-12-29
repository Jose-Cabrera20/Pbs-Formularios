<?php

/*
 * ========================================
 * CONTROLADOR DEL PANEL DE ADMINISTRACIÓN
 * ========================================
 * Inicio de sesión, listado, detalle, cambio de estado, descarga de evidencias
 * y usuarios. Todas las pantallas, salvo "entrar" y "configurar", exigen sesión;
 * cada una indica qué roles pueden usarla (exigirSesion).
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
    private ?GestionUsuarios $usuarios = null;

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

            if ($this->esLocal()) {
                $this->ir('configurar');
            }

            $this->mostrar('error', [
                'titulo'  => 'Falta crear el administrador',
                'mensaje' => 'Todavía no hay administrador. Créalo desde la computadora donde está instalado el sistema.',
            ]);

            return;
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

        // El intento se cuenta antes de comprobar la contraseña: así varios
        // intentos simultáneos tampoco pueden pasar del máximo
        $permitido = $fila && $this->administradores()->registrarIntento((int) $fila['id'], $panel['intentos_maximos'], $panel['minutos_bloqueo']);

        $correcta = password_verify($contrasena, $fila['contrasena'] ?? self::HASH_RELLENO);

        if (!$permitido || !$correcta || (int) $fila['activo'] !== 1) {

            sleep(1); // Frena los intentos automáticos

            // Mismo mensaje en todos los casos: no revela qué usuarios existen
            flash_guardar('error', "Usuario o contraseña incorrectos. Tras {$panel['intentos_maximos']} intentos fallidos, la cuenta se bloquea {$panel['minutos_bloqueo']} minutos.");
            flash_guardar('usuario', $usuario);
            $this->ir('entrar');
        }

        $this->administradores()->registrarAcceso((int) $fila['id'], $contrasena, $fila['contrasena']);

        // Nueva sesión al entrar (evita que alguien reutilice un id anterior)
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        // Se relee: registrarAcceso puede haber actualizado la contraseña cifrada
        $this->guardarSesion($this->administradores()->buscar((int) $fila['id']));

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

        $errores = $this->erroresCuenta($datos) + $this->erroresContrasena($contrasena, $confirmacion);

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
        $pagina  = min(1000000, max(1, (int) ($_GET['pagina'] ?? 1))); // Con tope: un número enorme rompe la consulta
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
            'puedeGestionar' => $usuario['rol'] !== 'lectura',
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
        $usuario = $this->exigirSesion('superadmin', 'admin');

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
    // USUARIOS (SOLO SUPERADMIN)
    // ========================================

    public function usuarios(): void
    {
        $usuario = $this->exigirSesion('superadmin');

        $this->mostrar('usuarios', [
            'titulo'  => 'Usuarios',
            'seccion' => 'usuarios',
            'usuario' => $usuario,
            'cuentas' => $this->gestionUsuarios()->listar(),
            'roles'   => GestionUsuarios::ROLES,
        ]);
    }

    public function usuarioNuevo(): void
    {
        $usuario = $this->exigirSesion('superadmin');

        $datos = flash_obtener('datos', []) + ['usuario' => '', 'nombre' => '', 'rol' => ''];

        // La primera se propone; "Generar otra" va mostrando las demás
        $temporales = [];

        while (count($temporales) < 20) {
            $temporales[] = GestionUsuarios::contrasenaTemporal();
        }

        $this->mostrar('usuario_nuevo', [
            'titulo'     => 'Nuevo usuario',
            'seccion'    => 'usuarios',
            'usuario'    => $usuario,
            'datos'      => $datos,
            'errores'    => flash_obtener('errores', []),
            'temporales' => $temporales,
        ]);
    }

    public function usuarioNuevoPost(): void
    {
        $autor = $this->exigirSesion('superadmin');

        $datos = [
            'usuario' => trim($this->post('usuario')),
            'nombre'  => trim($this->post('nombre')),
            'rol'     => $this->post('rol'),
        ];

        $temporal = $this->post('contrasena');

        if (!csrf_valido()) {
            $errores = ['general' => 'La sesión expiró. Vuelve a intentarlo.'];
        } else {
            $errores = $this->erroresCuenta($datos) + $this->erroresContrasena($temporal, $temporal);

            if (!isset($errores['usuario']) && $this->administradores()->buscarPorUsuario($datos['usuario'])) {
                $errores['usuario'] = 'Ese usuario ya existe. Escribe otro.';
            }

            if (!in_array($datos['rol'], GestionUsuarios::ASIGNABLES, true)) {
                $errores['rol'] = 'Elige qué podrá hacer esta persona.';
            }
        }

        if ($errores) {
            flash_guardar('errores', $errores);
            flash_guardar('datos', $datos);
            $this->ir('usuario_nuevo');
        }

        $this->gestionUsuarios()->crear($datos['usuario'], $datos['nombre'], $datos['rol'], $temporal, $autor);

        $this->mostrarAcceso($datos, $temporal, true);
    }

    /**
     * Datos de acceso para entregar a la persona. Se muestran una sola vez.
     */
    public function usuarioAcceso(): void
    {
        $usuario = $this->exigirSesion('superadmin');
        $acceso  = flash_obtener('acceso');

        if (!$acceso) {
            $this->ir('usuarios');
        }

        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        $this->mostrar('usuario_acceso', [
            'titulo'  => 'Datos de acceso',
            'seccion' => 'usuarios',
            'usuario' => $usuario,
            'acceso'  => $acceso,
            'rol'     => GestionUsuarios::ROLES[$acceso['rol']],
            'pagina'  => ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'],
        ]);
    }

    public function usuario(): void
    {
        $usuario = $this->exigirSesion('superadmin');
        $cuenta  = $this->cuentaEditable($usuario);

        $this->mostrar('usuario', [
            'titulo'    => $cuenta['nombre'],
            'seccion'   => 'usuarios',
            'usuario'   => $usuario,
            'cuenta'    => $cuenta,
            // Con el id en la clave, un error de otro formulario no llega a esta cuenta
            'datos'     => flash_obtener('datos_' . $cuenta['id'], []) + $cuenta,
            'errores'   => flash_obtener('errores_' . $cuenta['id'], []),
            'aviso'     => flash_obtener('aviso'),
            'historial' => $this->gestionUsuarios()->historial((int) $cuenta['id']),
        ]);
    }

    public function usuarioPost(): void
    {
        $autor  = $this->exigirSesion('superadmin');
        $cuenta = $this->cuentaEditable($autor);
        $this->exigirCsrfCuenta($cuenta);

        $datos = ['nombre' => trim($this->post('nombre')), 'rol' => $this->post('rol')];

        $errores = array_intersect_key($this->erroresCuenta($datos + $cuenta), ['nombre' => 1]);

        if (!in_array($datos['rol'], GestionUsuarios::ASIGNABLES, true)) {
            $errores['rol'] = 'Elige un rol.';
            unset($datos['rol']);
        }

        if ($errores) {
            flash_guardar('errores_' . $cuenta['id'], $errores);
            flash_guardar('datos_' . $cuenta['id'], $datos);
        } else {
            $cambio = $this->gestionUsuarios()->editar($cuenta, $datos['nombre'], $datos['rol'], $autor);
            flash_guardar('aviso', $cambio ? 'Cambios guardados.' : 'No había nada que cambiar.');
        }

        $this->irUrl($this->urlCuenta($cuenta));
    }

    /**
     * Genera otra contraseña temporal; la anterior y las sesiones abiertas
     * de esa persona dejan de funcionar.
     */
    public function usuarioTemporal(): void
    {
        $autor  = $this->exigirSesion('superadmin');
        $cuenta = $this->cuentaEditable($autor);
        $this->exigirCsrfCuenta($cuenta);

        $temporal = GestionUsuarios::contrasenaTemporal();

        $this->gestionUsuarios()->cambiarContrasena($cuenta, $temporal, true, $autor);

        $this->mostrarAcceso($cuenta, $temporal, false);
    }

    public function usuarioActivo(): void
    {
        $autor  = $this->exigirSesion('superadmin');
        $cuenta = $this->cuentaEditable($autor);
        $this->exigirCsrfCuenta($cuenta);

        // El formulario dice a qué estado pasar: enviarlo dos veces no lo invierte
        $activo = $this->post('activo') === '1';

        if ($activo !== ((int) $cuenta['activo'] === 1)) {
            $this->gestionUsuarios()->activar($cuenta, $activo, $autor);
        }

        flash_guardar('aviso', $activo ? 'Cuenta activada.' : 'Cuenta desactivada: ya no puede entrar.');
        $this->irUrl($this->urlCuenta($cuenta));
    }

    /**
     * Cuenta de la dirección (?id=N). Las superadmin no se editan desde aquí,
     * para que nadie se quite a sí mismo el acceso.
     */
    private function cuentaEditable(array $usuario): array
    {
        $cuenta = $this->administradores()->buscar((int) ($_GET['id'] ?? 0));

        if (!$cuenta || $cuenta['rol'] === 'superadmin') {
            $this->noEncontrado($usuario, 'Ese usuario no existe o no se puede editar.');
        }

        return $cuenta;
    }

    private function exigirCsrfCuenta(array $cuenta): void
    {
        if (!csrf_valido()) {
            flash_guardar('errores_' . $cuenta['id'], ['general' => 'La sesión expiró. Vuelve a intentarlo.']);
            $this->irUrl($this->urlCuenta($cuenta));
        }
    }

    private function urlCuenta(array $cuenta): string
    {
        return 'admin.php?accion=usuario&id=' . (int) $cuenta['id'];
    }

    private function mostrarAcceso(array $cuenta, string $temporal, bool $nueva): never
    {
        flash_guardar('acceso', [
            'nombre'     => $cuenta['nombre'],
            'usuario'    => $cuenta['usuario'],
            'rol'        => $cuenta['rol'],
            'contrasena' => $temporal,
            'nueva'      => $nueva,
        ]);

        $this->ir('usuario_acceso');
    }


    // ========================================
    // CONTRASEÑA PROPIA
    // ========================================

    /**
     * Cualquier persona puede cambiar su contraseña. Con una temporal es
     * obligatorio: exigirSesion() trae aquí hasta que la cambie.
     */
    public function contrasena(): void
    {
        $usuario = $this->usuarioActual() ?? $this->ir('entrar');

        $this->mostrar('contrasena', [
            'titulo'      => 'Cambiar contraseña',
            'usuario'     => $usuario,
            'obligatorio' => $usuario['debe_cambiar'],
            'minimo'      => $this->config['panel']['contrasena_minima'],
            'errores'     => flash_obtener('errores', []),
            'aviso'       => flash_obtener('aviso'),
        ]);
    }

    public function contrasenaPost(): void
    {
        $usuario = $this->usuarioActual() ?? $this->ir('entrar');
        $cuenta  = $this->administradores()->buscar($usuario['id']);

        $nueva = $this->post('contrasena');

        if (!csrf_valido()) {
            $errores = ['general' => 'La sesión expiró. Vuelve a intentarlo.'];
        } else {
            $errores = $this->erroresContrasena($nueva, $this->post('confirmacion'));

            // Con la temporal no se pide: la acaba de escribir para entrar
            if (!$usuario['debe_cambiar'] && !password_verify($this->post('actual'), $cuenta['contrasena'])) {
                sleep(1);
                $errores['actual'] = 'La contraseña actual no es correcta.';
            } elseif (!$errores && password_verify($nueva, $cuenta['contrasena'])) {
                $errores['contrasena'] = 'Escribe una contraseña distinta a la que ya tenías.';
            }
        }

        if ($errores) {
            flash_guardar('errores', $errores);
            $this->ir('contrasena');
        }

        $this->gestionUsuarios()->cambiarContrasena($cuenta, $nueva, false, $usuario);

        // Las demás sesiones de esta cuenta se cierran; esta continúa
        session_regenerate_id(true);
        $this->guardarSesion($this->administradores()->buscar($usuario['id']));

        if ($usuario['debe_cambiar']) {
            $this->ir('listado');
        }

        flash_guardar('aviso', 'Contraseña cambiada.');
        $this->ir('contrasena');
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
     * Datos de la persona con sesión abierta, o null. La cuenta se relee en
     * cada petición: un cambio de rol se aplica al instante, y la sesión se
     * cierra por inactividad, si desactivan la cuenta o si cambia su contraseña.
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

        $cuenta = $this->administradores()->buscar((int) $sesion['id']);

        if (!$cuenta || (int) $cuenta['activo'] !== 1 || !hash_equals($this->sello($cuenta), $sesion['sello'] ?? '')) {
            $this->cerrarSesion();
            return null;
        }

        return $this->guardarSesion($cuenta);
    }

    private function guardarSesion(array $cuenta): array
    {
        return $_SESSION['panel'] = [
            'id'               => (int) $cuenta['id'],
            'usuario'          => $cuenta['usuario'],
            'nombre'           => $cuenta['nombre'],
            'rol'              => $cuenta['rol'],
            'debe_cambiar'     => (int) $cuenta['debe_cambiar'] === 1,
            'sello'            => $this->sello($cuenta),
            'ultima_actividad' => time(),
        ];
    }

    /**
     * Huella de la contraseña cifrada: si cambia, las sesiones viejas no valen.
     */
    private function sello(array $cuenta): string
    {
        return hash('sha256', $cuenta['contrasena']);
    }

    /**
     * Exige sesión y, si se indican, uno de esos roles.
     */
    private function exigirSesion(string ...$roles): array
    {
        $usuario = $this->usuarioActual() ?? $this->ir('entrar');

        if ($usuario['debe_cambiar']) {
            $this->ir('contrasena');
        }

        if ($roles && !in_array($usuario['rol'], $roles, true)) {
            http_response_code(403);

            $this->mostrar('error', [
                'titulo'  => 'Sin permiso',
                'usuario' => $usuario,
                'mensaje' => 'Tu usuario no tiene permiso para hacer esto.',
                'detalle' => null,
            ]);

            exit;
        }

        return $usuario;
    }

    private function cerrarSesion(): void
    {
        unset($_SESSION['panel'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
    }

    private function exigirConfiguracionPermitida(): void
    {
        if (!$this->esLocal() || $this->administradores()->hayAdministradores()) {
            $this->ir('entrar');
        }
    }

    private function esLocal(): bool
    {
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    }


    // ========================================
    // APOYO
    // ========================================

    private function post(string $clave): string
    {
        return is_string($_POST[$clave] ?? null) ? $_POST[$clave] : '';
    }

    /**
     * @param array $datos ['usuario' => string, 'nombre' => string]
     */
    private function erroresCuenta(array $datos): array
    {
        $errores = [];

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $datos['usuario'])) {
            $errores['usuario'] = 'Usa entre 3 y 50 letras, números, puntos, guiones o guiones bajos, sin espacios.';
        }

        if (mb_strlen($datos['nombre']) < 2 || mb_strlen($datos['nombre']) > 100) {
            $errores['nombre'] = 'Escribe el nombre (entre 2 y 100 caracteres).';
        }

        return $errores;
    }

    private function erroresContrasena(string $contrasena, string $confirmacion): array
    {
        $minimo = $this->config['panel']['contrasena_minima'];

        if (mb_strlen($contrasena) < $minimo) {
            return ['contrasena' => "La contraseña debe tener al menos {$minimo} caracteres."];
        }

        if (strlen($contrasena) > 72) {
            return ['contrasena' => 'La contraseña no puede tener más de 72 caracteres.'];
        }

        return $contrasena !== $confirmacion ? ['confirmacion' => 'Las contraseñas no coinciden.'] : [];
    }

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

    private function gestionUsuarios(): GestionUsuarios
    {
        return $this->usuarios ??= new GestionUsuarios(Database::conexion());
    }

    private function gestion(): GestionDenuncias
    {
        return $this->gestion ??= new GestionDenuncias(Database::conexion());
    }
}
