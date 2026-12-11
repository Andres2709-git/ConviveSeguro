<?php
// Conexion PDO al servidor MySQL de InfinityFree
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/security.php';
send_security_headers();
start_secure_session();

$host = getenv('DB_HOST') ?: 'sql210.infinityfree.com';
$dbname = getenv('DB_NAME') ?: 'if0_43253751_Prevencionbullying';
$user = getenv('DB_USER') ?: 'if0_43253751';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'EQFMtXxufIkT';

$pdo = null;

try {
    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
        $opciones[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 4;
    }

    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password,
        $opciones
    );
} catch (Throwable $e) {
    error_log('Error al conectar con MySQL: ' . $e->getMessage());
    $pdo = null;
}
