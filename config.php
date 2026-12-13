<?php

declare(strict_types=1);

session_start();

$appBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$appBase = $appBase === '.' ? '' : $appBase;

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'workplan';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    die('Veritabani baglantisi kurulamadı. Kurulum talimatlarini okuyun.');
}

$planColumns = [
    'subject' => 'VARCHAR(100) NULL',
    'questions_solved' => 'INT UNSIGNED NOT NULL DEFAULT 0',
    'videos_watched' => 'INT UNSIGNED NOT NULL DEFAULT 0',
    'resource_links' => 'TEXT NULL',
];
foreach ($planColumns as $column => $definition) {
    $exists = $pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plans' AND COLUMN_NAME = " . $pdo->quote($column)
    )->fetchColumn();
    if (!(int) $exists) {
        $pdo->exec("ALTER TABLE plans ADD COLUMN {$column} {$definition}");
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    global $appBase;
    header('Location: ' . $appBase . '/' . ltrim($path, '/'));
    exit;
}

function requireLogin(): void
{
    if (empty($_SESSION['user'])) {
        redirect('/login.php');
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('Bu islem icin yetkiniz yok.');
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Gecerli olmayan oturum talebi.');
    }
}
