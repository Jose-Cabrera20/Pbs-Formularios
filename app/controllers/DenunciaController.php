<?php

/*
 * ========================================
 * CONTROLADOR DEL CANAL DE DENUNCIAS
 * ========================================
 * Flujo:
 *   1. formulario()  Muestra el formulario (vacío o con datos guardados).
 *   2. revisar()     Recibe el POST, valida y guarda temporalmente.
 *   3. revision()    Muestra el resumen para confirmar.
 *   4. enviar()      Guarda la denuncia y mueve las evidencias a storage/evidencias.
 *   5. confirmacion() Muestra el código de seguimiento una sola vez.
 *   6. finalizar()   Limpia la sesión y vuelve a un formulario vacío.
 *
 * Mientras el usuario no envía, los datos viven en la sesión y las
 * evidencias en storage/temporal/<carpeta>/, fuera de public/.
 */

declare(strict_types=1);

class DenunciaController
{
    private const MODOS = ['confidencial', 'anonima'];

    private const NOMBRES_MODOS = [
        'confidencial' => 'Confidencial',
        'anonima'      => 'Anónima',
    ];

    private array $config;
    private ?array $catalogo = null;

    public function __construct(array $config)
    {
        $this->config   = $config;

        if (!isset($_SESSION['denuncia'])) {
            $_SESSION['denuncia'] = [
                'datos'    => null,
                'adjuntos' => [],
                'carpeta'  => bin2hex(random_bytes(16)),
            ];
        }
    }


    /**
     * Categorías y tipos desde la base de datos (se consultan una sola
     * vez por petición y solo en las pantallas que los necesitan).
     */
    private function catalogo(): array
    {
        return $this->catalogo ??= (new Denuncia(Database::conexion()))->catalogo();
    }


    // ========================================
    // 1. FORMULARIO
    // ========================================

    public function formulario(): void
    {
        $this->limpiarTemporalesAntiguos();

        // Si hubo errores se muestran los datos recién escritos;
        // si viene de "Editar", los datos que ya estaban en revisión.
        $datos = flash_obtener('datos') ?? ($_SESSION['denuncia']['datos'] ?? []);

        vista('denuncias/formulario', [
            'titulo'    => 'Canal de Denuncias',
            'datos'     => $datos ?? [],
            'errores'   => flash_obtener('errores', []),
            'catalogo'  => $this->catalogo(),
            'adjuntos'  => $_SESSION['denuncia']['adjuntos'],
            'limites'   => $this->config['limites'],
            'maxArchivos' => $this->config['adjuntos']['cantidad_maxima'],
        ]);
    }


    // ========================================
    // 2. RECIBIR Y VALIDAR (POST)
    // ========================================

    public function revisar(): void
    {
        // Si los archivos superan post_max_size, PHP descarta todo el POST
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash_guardar('errores', [
                'adjuntos' => 'Los archivos superan el tamaño total que permite el servidor. Adjunta menos archivos o archivos más pequeños.',
            ]);
            redirigir('formulario');
        }

        if (!csrf_valido()) {
            // Se conserva lo escrito: solo hay que volver a adjuntar los archivos
            $ignorados = [];
            flash_guardar('datos', $this->validarCampos($ignorados));
            flash_guardar('errores', [
                'general' => 'Tu sesión expiró o la solicitud no es válida. Conservamos lo que escribiste: revisa los datos, vuelve a adjuntar tus archivos e inténtalo de nuevo.',
            ]);
            redirigir('formulario');
        }

        $errores = [];

        // Evidencias: primero se procesan para no perderlas si otro campo falla
        $this->conservarAdjuntos($_POST['conservar_adjuntos'] ?? []);
        $this->recibirAdjuntos($errores);

        // Campos de texto
        $datos = $this->validarCampos($errores);

        if ($errores) {
            flash_guardar('errores', $errores);
            flash_guardar('datos', $datos);
            redirigir('formulario');
        }

        $_SESSION['denuncia']['datos'] = $datos;

        redirigir('revision');
    }


    // ========================================
    // 3. REVISIÓN
    // ========================================

    public function revision(): void
    {
        $datos = $_SESSION['denuncia']['datos'] ?? null;

        if (!$datos) {
            // La sesión expiró en esta pantalla: que el formulario vacío lo explique
            if ($aviso = flash_obtener('aviso')) {
                flash_guardar('errores', ['general' => $aviso]);
            }

            redirigir('formulario');
        }

        vista('denuncias/revision', [
            'titulo'          => 'Revisión | Canal de Denuncias',
            'datos'           => $datos,
            'adjuntos'        => $_SESSION['denuncia']['adjuntos'],
            'nombreModo'      => self::NOMBRES_MODOS[$datos['identificacion']],
            'nombreCategoria' => $this->catalogo()[$datos['categoria']]['nombre'] ?? $datos['categoria'],
            'aviso'           => flash_obtener('aviso'),
        ]);
    }


    // ========================================
    // 4. ENVIAR (POST)
    // ========================================

    public function enviar(): void
    {
        if (!csrf_valido()) {
            flash_guardar('aviso', 'Tu sesión expiró o la solicitud no es válida. Inténtalo de nuevo.');
            redirigir('revision');
        }

        // Reintento tras un corte de conexión: la denuncia ya se guardó y falta
        // mostrar su código (si no hay ninguno pendiente, va al formulario)
        if (empty($_SESSION['denuncia']['datos'])) {
            redirigir('confirmacion');
        }

        $datos    = $_SESSION['denuncia']['datos'];
        $adjuntos = $_SESSION['denuncia']['adjuntos'];
        $origen   = $this->carpetaTemporal();

        // Las evidencias temporales se borran con el tiempo: si alguna ya
        // no está, se quita de la lista y se avisa antes de guardar
        $faltantes = [];

        foreach ($adjuntos as $id => $adjunto) {
            if (!is_file($origen . '/' . $adjunto['archivo'])) {
                $faltantes[] = $adjunto['nombre'];
                unset($_SESSION['denuncia']['adjuntos'][$id]);
            }
        }

        if ($faltantes) {
            flash_guardar(
                'aviso',
                'Estos archivos ya no están disponibles porque pasó mucho tiempo: ' .
                implode(', ', $faltantes) . '. Vuelve a adjuntarlos desde "Editar" o envía sin ellos.'
            );
            redirigir('revision');
        }

        $movidos = [];   // destino => origen, para poder regresarlos si algo falla
        $destino = null;

        try {

            $resultado = (new Denuncia(Database::conexion()))->registrar(
                $datos,
                array_values($adjuntos),
                function (int $anio, string $codigo) use ($adjuntos, $origen, &$movidos, &$destino): void {

                    if (!$adjuntos) {
                        return;
                    }

                    // Una carpeta por denuncia: storage/evidencias/2026/DEN-2026-0001/
                    $destino = $this->config['rutas']['evidencias'] . "/{$anio}/{$codigo}";

                    if (!is_dir($destino) && !mkdir($destino, 0750, true)) {
                        throw new RuntimeException("No se pudo crear la carpeta de evidencias {$codigo}.");
                    }

                    foreach ($adjuntos as $adjunto) {

                        $de = $origen . '/' . $adjunto['archivo'];
                        $a  = $destino . '/' . $adjunto['archivo'];

                        if (!rename($de, $a)) {
                            throw new RuntimeException("No se pudo mover una evidencia de {$codigo}.");
                        }

                        $movidos[$a] = $de;
                    }
                }
            );

        } catch (Throwable $error) {

            // Nada quedó en la base: regresar los archivos a su lugar
            foreach ($movidos as $nuevo => $original) {
                @rename($nuevo, $original);
            }

            if ($destino !== null && is_dir($destino) && !glob($destino . '/*')) {
                @rmdir($destino);
            }

            error_log('[Canal de denuncias] Error al registrar: ' . $error->getMessage());

            flash_guardar(
                'aviso',
                'No pudimos enviar tu denuncia en este momento. Tu información sigue aquí: ' .
                'inténtalo de nuevo en unos minutos.'
            );

            redirigir('revision');
        }

        $_SESSION['confirmacion'] = [
            'codigo'         => $resultado['codigo'],
            'fecha'          => date('d/m/Y', strtotime($resultado['creada_en']) ?: time()),
            'modo'           => self::NOMBRES_MODOS[$datos['identificacion']],
            'identificacion' => $datos['identificacion'],
        ];

        // La denuncia ya está guardada: se limpia la sesión y la carpeta temporal
        $this->descartarBorrador();

        redirigir('confirmacion');
    }


    // ========================================
    // 5. CONFIRMACIÓN
    // ========================================

    public function confirmacion(): void
    {
        $confirmacion = $_SESSION['confirmacion'] ?? null;

        // Solo se muestra justo después de enviar; al recargar va al inicio
        unset($_SESSION['confirmacion']);

        if (!$confirmacion) {
            redirigir('formulario');
        }

        vista('denuncias/confirmacion', [
            'titulo'       => 'Confirmación | Canal de Denuncias',
            'confirmacion' => $confirmacion,
        ]);
    }


    // ========================================
    // 6. FINALIZAR
    // ========================================

    public function finalizar(): void
    {
        $this->descartarBorrador();

        unset($_SESSION['confirmacion'], $_SESSION['flash']);

        // Nuevo identificador de sesión: nada de la denuncia anterior queda asociado
        session_regenerate_id(true);

        redirigir('formulario');
    }


    /**
     * Borra los datos y evidencias temporales de la denuncia en curso.
     */
    private function descartarBorrador(): void
    {
        $carpeta = $this->carpetaTemporal();

        foreach (glob($carpeta . '/*') ?: [] as $archivo) {
            $this->borrarArchivo($archivo);
        }

        if (is_dir($carpeta)) {
            @rmdir($carpeta);
        }

        $_SESSION['denuncia'] = [
            'datos'    => null,
            'adjuntos' => [],
            'carpeta'  => bin2hex(random_bytes(16)),
        ];
    }


    // ========================================
    // VALIDACIÓN DE CAMPOS
    // ========================================

    private function validarCampos(array &$errores): array
    {
        $limites = $this->config['limites'];

        $datos = [
            'identificacion' => $this->texto('identificacion'),
            'categoria'      => $this->texto('categoria'),
            'tipo'           => $this->texto('tipo'),
            'nombre'         => $this->texto('nombre'),
            'apellidos'      => $this->texto('apellidos'),
            'correo'         => $this->texto('correo'),
            'telefono'       => $this->texto('telefono'),
            'fecha'          => $this->texto('fecha'),
            'lugar'          => $this->texto('lugar'),
            'persona'        => $this->texto('persona'),
            'descripcion'    => $this->texto('descripcion', true),
        ];

        // Modo de identificación
        if (!in_array($datos['identificacion'], self::MODOS, true)) {
            $errores['identificacion'] = 'Selecciona cómo deseas presentar tu denuncia.';
            $datos['identificacion'] = 'confidencial';
        }

        // Categoría y tipo (deben existir en el catálogo)
        $catalogo = $this->catalogo();

        if (!isset($catalogo[$datos['categoria']])) {
            $errores['categoria'] = 'Selecciona una categoría válida.';
            $datos['categoria'] = '';
            $datos['tipo'] = '';
        } elseif (!in_array($datos['tipo'], $catalogo[$datos['categoria']]['tipos'], true)) {
            $errores['tipo'] = 'Selecciona un tipo válido para la categoría elegida.';
            $datos['tipo'] = '';
        }

        // Datos personales
        if ($datos['identificacion'] === 'anonima') {

            // En modo anónimo nunca se conservan datos personales
            $datos['nombre'] = $datos['apellidos'] = $datos['correo'] = $datos['telefono'] = '';

        } else {

            $this->requerido($datos, 'nombre', 'Escribe tu nombre.', $errores);
            $this->requerido($datos, 'apellidos', 'Escribe tus apellidos.', $errores);

            if ($datos['correo'] === '') {
                $errores['correo'] = 'Escribe tu correo electrónico.';
            } elseif (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
                $errores['correo'] = 'El correo electrónico no es válido.';
            }

            if ($datos['telefono'] === '') {
                $errores['telefono'] = 'Escribe tu número de teléfono.';
            } elseif (!preg_match('/^[0-9+()\-\s]{1,25}$/', $datos['telefono'])) {
                $errores['telefono'] = 'El teléfono solo puede contener números, espacios, +, - y paréntesis.';
            } elseif (strlen(preg_replace('/\D/', '', $datos['telefono'])) < 7) {
                $errores['telefono'] = 'El teléfono debe tener al menos 7 dígitos.';
            }
        }

        // Fecha (opcional, no futura)
        if ($datos['fecha'] !== '') {

            $fecha = DateTime::createFromFormat('!Y-m-d', $datos['fecha']);

            if (!$fecha || $fecha->format('Y-m-d') !== $datos['fecha']) {
                $errores['fecha'] = 'La fecha del incidente no es válida.';
            } elseif ($fecha > new DateTime('today')) {
                $errores['fecha'] = 'La fecha del incidente no puede ser futura.';
            }
        }

        $this->requerido($datos, 'lugar', 'Indica el lugar del incidente.', $errores);
        $this->requerido($datos, 'persona', 'Indica la persona a denunciar.', $errores);
        $this->requerido($datos, 'descripcion', 'Describe el incidente.', $errores);

        // Longitudes máximas
        foreach ($limites as $campo => $maximo) {
            if (!isset($errores[$campo]) && mb_strlen($datos[$campo]) > $maximo) {
                $errores[$campo] = "Este campo admite como máximo {$maximo} caracteres.";
            }
        }


        return $datos;
    }

    /**
     * Lee un campo de texto del POST, sin espacios sobrantes.
     */
    private function texto(string $campo, bool $multilinea = false): string
    {
        $valor = $_POST[$campo] ?? '';

        if (!is_string($valor)) {
            return '';
        }

        if ($multilinea) {
            // El navegador envía \r\n; se cuenta como un solo salto
            return trim(str_replace("\r\n", "\n", $valor));
        }

        return trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
    }

    private function requerido(array $datos, string $campo, string $mensaje, array &$errores): void
    {
        if ($datos[$campo] === '') {
            $errores[$campo] = $mensaje;
        }
    }


    // ========================================
    // EVIDENCIAS TEMPORALES
    // ========================================

    /**
     * Quita las evidencias que el usuario eliminó en el formulario.
     */
    private function conservarAdjuntos(mixed $conservar): void
    {
        $conservar = is_array($conservar) ? array_filter($conservar, 'is_string') : [];

        foreach ($_SESSION['denuncia']['adjuntos'] as $id => $adjunto) {
            // PHP convierte en número las claves que solo tienen dígitos
            if (!in_array((string) $id, $conservar, true)) {
                $this->borrarArchivo($this->carpetaTemporal() . '/' . $adjunto['archivo']);
                unset($_SESSION['denuncia']['adjuntos'][$id]);
            }
        }
    }

    /**
     * Valida y guarda las evidencias nuevas en la carpeta temporal privada.
     */
    private function recibirAdjuntos(array &$errores): void
    {
        $archivos = $this->normalizarArchivos($_FILES['adjuntos'] ?? null);

        if (!$archivos) {
            return;
        }

        $reglas    = $this->config['adjuntos'];
        $mensajes  = [];
        $carpeta   = $this->carpetaTemporal(true);
        $detector  = new finfo(FILEINFO_MIME_TYPE);

        foreach ($archivos as $archivo) {

            $nombre = $this->nombreSeguro($archivo['name']);

            if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $mensajes[] = "{$nombre}: supera el tamaño permitido.";
                continue;
            }

            if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
                $mensajes[] = "{$nombre}: no se pudo recibir el archivo.";
                continue;
            }

            if (count($_SESSION['denuncia']['adjuntos']) >= $reglas['cantidad_maxima']) {
                $mensajes[] = "{$nombre}: máximo {$reglas['cantidad_maxima']} archivos.";
                continue;
            }

            $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

            if (!isset($reglas['permitidos'][$extension])) {
                $mensajes[] = "{$nombre}: formato no permitido.";
                continue;
            }

            if ($archivo['size'] > $reglas['tamano_maximo'] || $archivo['size'] === 0) {
                $mensajes[] = "{$nombre}: debe pesar entre 1 byte y 10 MB.";
                continue;
            }

            // Se revisa el contenido real, no solo la extensión
            $mime = $detector->file($archivo['tmp_name']) ?: '';

            if (!in_array($mime, $reglas['permitidos'][$extension], true)) {
                $mensajes[] = "{$nombre}: el contenido no corresponde a un archivo .{$extension} válido.";
                continue;
            }

            // Nombre aleatorio en disco: nunca se usa el nombre original
            $id      = bin2hex(random_bytes(8));
            $destino = bin2hex(random_bytes(16)) . '.' . $extension;

            if (!move_uploaded_file($archivo['tmp_name'], $carpeta . '/' . $destino)) {
                $mensajes[] = "{$nombre}: no se pudo guardar el archivo.";
                continue;
            }

            $_SESSION['denuncia']['adjuntos'][$id] = [
                'nombre'    => $nombre,
                'archivo'   => $destino,
                'tamano'    => (int) $archivo['size'],
                'mime'      => $mime,
                'extension' => $extension,
            ];
        }

        if ($mensajes) {
            $errores['adjuntos'] = implode(' ', $mensajes);
        }
    }

    /**
     * Convierte $_FILES['adjuntos'] en una lista de archivos.
     */
    private function normalizarArchivos(mixed $entrada): array
    {
        if (!is_array($entrada) || !isset($entrada['name']) || !is_array($entrada['name'])) {
            return [];
        }

        $lista = [];

        foreach ($entrada['name'] as $i => $nombre) {
            $lista[] = [
                'name'     => (string) $nombre,
                'tmp_name' => (string) ($entrada['tmp_name'][$i] ?? ''),
                'size'     => (int) ($entrada['size'][$i] ?? 0),
                'error'    => (int) ($entrada['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            ];
        }

        return $lista;
    }

    /**
     * Limpia el nombre original para mostrarlo (no se usa en disco).
     */
    private function nombreSeguro(string $nombre): string
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre) ?? '';

        if (mb_strlen($nombre) > 150) {
            // Se acorta el nombre, no la extensión
            $extension = mb_substr(pathinfo($nombre, PATHINFO_EXTENSION), 0, 10);
            $nombre    = mb_substr($nombre, 0, 149 - mb_strlen($extension)) . '.' . $extension;
        }

        return $nombre !== '' ? $nombre : 'archivo';
    }

    private function carpetaTemporal(bool $crear = false): string
    {
        $carpeta = $this->config['rutas']['temporal'] . '/' . $_SESSION['denuncia']['carpeta'];

        if ($crear && !is_dir($carpeta)) {
            mkdir($carpeta, 0750, true);
        }

        if (is_dir($carpeta)) {
            touch($carpeta); // Marca la carpeta como en uso
        }

        return $carpeta;
    }

    /**
     * Borra carpetas temporales abandonadas (más antiguas que horas_temporales).
     */
    private function limpiarTemporalesAntiguos(): void
    {
        $raiz   = $this->config['rutas']['temporal'];
        $limite = time() - $this->config['horas_temporales'] * 3600;

        if (!is_dir($raiz)) {
            mkdir($raiz, 0750, true);
            return;
        }

        foreach (glob($raiz . '/*', GLOB_ONLYDIR) ?: [] as $carpeta) {

            if (basename($carpeta) === $_SESSION['denuncia']['carpeta']) {
                continue;
            }

            if (filemtime($carpeta) < $limite) {
                foreach (glob($carpeta . '/*') ?: [] as $archivo) {
                    $this->borrarArchivo($archivo);
                }
                @rmdir($carpeta);
            }
        }
    }

    private function borrarArchivo(string $ruta): void
    {
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}
