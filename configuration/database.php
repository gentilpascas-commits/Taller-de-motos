<?php
/**
 * Conexión a la Base de Datos mediante PDO y MySQLi (Compatibilidad Total)
 * ELECTROCHEPE MOTOS — Base de datos: motos_bd
 */

class Database {
    private static $host = "127.0.0.1";
    private static $db = "motos_bd";
    private static $user = "root";
    private static $pass = "";
    private static $charset = "utf8mb4";
    private static $pdo = null;
    private static $mysqli = null;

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

    public static function getMysqliConnection() {
        if (self::$mysqli === null) {
            try {
                @mysqli_report(MYSQLI_REPORT_OFF);
                self::$mysqli = @new mysqli(self::$host, self::$user, self::$pass, self::$db);
                if (self::$mysqli->connect_error) {
                    $tempConn = @new mysqli(self::$host, self::$user, self::$pass);
                    if ($tempConn && !$tempConn->connect_error) {
                        $tempConn->query("CREATE DATABASE IF NOT EXISTS `" . self::$db . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                        $tempConn->close();
                    }
                    self::$mysqli = new mysqli(self::$host, self::$user, self::$pass, self::$db);
                }
                if (self::$mysqli && !self::$mysqli->connect_error) {
                    self::$mysqli->set_charset(self::$charset);
                }
            } catch (\Throwable $e) {
                // Ignore error if MySQLi isn't installed, fall back to null
            }
        }
        return self::$mysqli;
    }
}

// Variables de conexión globales para garantizar compatibilidad completa
$pdo = Database::getConnection();
$conn = Database::getMysqliConnection();