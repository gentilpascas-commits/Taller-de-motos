<?php
/**
 * Conexión a la Base de Datos mediante PDO
 * ELECTROCHEPE MOTOS
 */

class Database {
    private static $host = "127.0.0.1";
    private static $db = "electrochepe_motos";
    private static $user = "root";
    private static $pass = "";
    private static $charset = "utf8mb4";
    private static $pdo = null;

    public static function getConnection() {
        if (self::$pdo === null) {
            $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$db . ";charset=" . self::$charset;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$pdo = new PDO($dsn, self::$user, self::$pass, $options);
            } catch (\PDOException $e) {
                // Fallback attempt: Try creating database connection without dbname if DB isn't created yet
                try {
                    $dsnFallback = "mysql:host=" . self::$host . ";charset=" . self::$charset;
                    $pdoTemp = new PDO($dsnFallback, self::$user, self::$pass, $options);
                    $pdoTemp->exec("CREATE DATABASE IF NOT EXISTS `" . self::$db . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                    self::$pdo = new PDO($dsn, self::$user, self::$pass, $options);
                } catch (\PDOException $ex) {
                    throw new \PDOException("Error de conexión a la base de datos: " . $ex->getMessage(), (int)$ex->getCode());
                }
            }
        }
        return self::$pdo;
    }
}