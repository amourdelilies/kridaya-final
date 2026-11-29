<?php
/**
 * KRIDAYA – Konfigurasi Database & Helper Response
 * Default XAMPP: host=localhost, user=root, pass=''
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Default lokal XAMPP; otomatis ditimpa jika file api/db_credentials.php ada (untuk InfinityFree/Hosting)
$db = [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'kridaya_db',
    'user' => 'root',
    'pass' => '',
];
if (file_exists(__DIR__ . '/db_credentials.php')) {
    $custom = require __DIR__ . '/db_credentials.php';
    if (is_array($custom)) {
        $db = array_merge($db, $custom);
    }
}

$DB_HOST = $db['host'];
$DB_PORT = $db['port'];
$DB_NAME = $db['name'];
$DB_USER = $db['user'];
$DB_PASS = $db['pass'];

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal: ' . $e->getMessage()
    ]);
    exit;
}

function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}
