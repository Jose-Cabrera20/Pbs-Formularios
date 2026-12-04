<?php

/*
 * ========================================
 * CONEXIÓN PDO
 * ========================================
 * Una sola conexión por petición, creada la primera vez que se pide.
 * Uso: $pdo = Database::conexion();
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {

            $config = require __DIR__ . '/../config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['puerto'],
                $config['base'],
                $config['charset']
            );

            self::$pdo = new PDO($dsn, $config['usuario'], $config['contrasena'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Los errores lanzan excepciones
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // Consultas preparadas reales
                PDO::ATTR_TIMEOUT            => 5,
            ]);

            // Las fechas de la base en hora de Honduras (UTC-6, sin horario de verano)
            self::$pdo->exec("SET time_zone = '-06:00'");
        }

        return self::$pdo;
    }
}
