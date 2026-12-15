<?php

/*
 * ========================================
 * FUNCIONES DE APOYO
 * ========================================
 */

declare(strict_types=1);


/**
 * Escapa texto para mostrarlo en HTML (protección contra XSS).
 */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


/**
 * Redirige a otra acción y termina la ejecución.
 */
function redirigir(string $accion, string $ancla = ''): never
{
    $url = 'index.php?accion=' . rawurlencode($accion);

    if ($ancla !== '') {
        $url .= '#' . rawurlencode($ancla);
    }

    header('Location: ' . $url, true, 303);
    exit;
}


// ========================================
// PROTECCIÓN CSRF
// ========================================

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Campo oculto para incluir dentro de cada <form method="post">.
 */
function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    $enviado = $_POST['_csrf'] ?? '';

    return is_string($enviado)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $enviado);
}


// ========================================
// MENSAJES DE UNA SOLA VEZ (FLASH)
// ========================================

function flash_guardar(string $clave, mixed $valor): void
{
    $_SESSION['flash'][$clave] = $valor;
}

/**
 * Devuelve el valor y lo elimina de la sesión.
 */
function flash_obtener(string $clave, mixed $porDefecto = null): mixed
{
    $valor = $_SESSION['flash'][$clave] ?? $porDefecto;

    unset($_SESSION['flash'][$clave]);

    return $valor;
}


// ========================================
// FORMATO
// ========================================

/**
 * Convierte 2026-12-03 en 03/12/2026.
 */
function fecha_corta(?string $fecha): string
{
    if (!$fecha) {
        return '';
    }

    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);

    return $objeto ? $objeto->format('d/m/Y') : '';
}

/**
 * Convierte 2026-12-03 14:05:09 en 03/12/2026 14:05.
 */
function fecha_hora(?string $fechaHora): string
{
    if (!$fechaHora) {
        return '';
    }

    $objeto = DateTime::createFromFormat('Y-m-d H:i:s', $fechaHora);

    return $objeto ? $objeto->format('d/m/Y H:i') : '';
}

/**
 * Convierte bytes en un texto legible (KB o MB).
 */
function tamano_legible(int $bytes): string
{
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1) . ' MB';
    }

    return max(1, (int) round($bytes / 1024)) . ' KB';
}


// ========================================
// CONTACTO
// ========================================

function contacto(): array
{
    return $GLOBALS['config']['contacto'];
}

/**
 * Enlace de WhatsApp con un mensaje ya escrito.
 */
function enlace_whatsapp(string $mensaje = ''): string
{
    $url = 'https://wa.me/' . contacto()['whatsapp_enlace'];

    return $mensaje !== '' ? $url . '?text=' . rawurlencode($mensaje) : $url;
}

/**
 * Enlace de correo con asunto y mensaje ya escritos.
 */
function enlace_correo(string $asunto = '', string $mensaje = ''): string
{
    $partes = [];

    if ($asunto !== '') {
        $partes[] = 'subject=' . rawurlencode($asunto);
    }

    if ($mensaje !== '') {
        $partes[] = 'body=' . rawurlencode($mensaje);
    }

    return 'mailto:' . contacto()['correo'] . ($partes ? '?' . implode('&', $partes) : '');
}


/**
 * Carga una vista pasando variables.
 */
function vista(string $nombre, array $variables = []): void
{
    extract($variables, EXTR_SKIP);

    require __DIR__ . '/views/layouts/header.php';
    require __DIR__ . '/views/' . $nombre . '.php';
    require __DIR__ . '/views/layouts/footer.php';
}
