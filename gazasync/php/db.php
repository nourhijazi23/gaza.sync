<?php
$iniSessionCookie = [
    'httponly' => '1',
    'samesite' => 'Lax',
];
@ini_set('session.cookie_httponly', $iniSessionCookie['httponly']);
@ini_set('session.cookie_samesite', $iniSessionCookie['samesite']);
$host    = 'localhost';
$db_name = 'gaza_sync_db';
$username = 'root';
$password = ''; 
$charset  = 'utf8mb4'; 
$dsn = "mysql:host={$host};dbname={$db_name};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      
    PDO::ATTR_EMULATE_PREPARES   => false,
];
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
try {

    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {

    error_log('Gaza Sync database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die("خطأ في الاتصال بقاعدة البيانات. يرجى المحاولة لاحقاً.");
}
function gs_table_exists(PDO $pdo, string $table): bool {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE :t");
        $stmt->execute([':t' => $table]);
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

function gs_column_exists(PDO $pdo, string $table, string $column): bool {
    if (!preg_match('/\A[A-Za-z0-9_]+\z/', $table) || !preg_match('/\A[A-Za-z0-9_]+\z/', $column)) {
        throw new InvalidArgumentException('Invalid table or column name.');
    }

    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column
         LIMIT 1'
    );
    $stmt->execute([':table' => $table, ':column' => $column]);
    return (bool)$stmt->fetchColumn();
}

function gs_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function gs_csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('A session must be active before generating a CSRF token.');
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function gs_csrf_is_valid($token): bool {
    return session_status() === PHP_SESSION_ACTIVE
        && is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

?>

