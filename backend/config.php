<?php
// Database configuration and common helpers

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

header('Content-Type: application/json; charset=utf-8');

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'complaint_db_new';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Convert PHP warnings/notices into exceptions so we can return JSON consistently
set_error_handler(function($severity, $message, $file, $line){
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function(Throwable $e){
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error. Please contact administrator.',
        'error' => $e->getMessage()
    ]);
    exit;
});

function db(): mysqli {
    static $conn = null;
    global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
    if ($conn === null) {
        try {
            $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
            $conn->set_charset('utf8mb4');
        } catch (Throwable $e) {
            error_log('Database connection failed: ' . $e->getMessage(), 3, __DIR__ . '/db_errors.log');
            json_error('Database connection failed: ' . $e->getMessage(), 500);
        }
    }
    return $conn;
}

function json_success($data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => true, 'data' => $data]);
    exit;
}

function json_error(string $message, int $code = 400, $errors = null): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $message, 'errors' => $errors]);
    exit;
}

function require_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        json_error('Method Not Allowed', 405);
    }
}

function require_auth(array $roles = []): void {
    if (!isset($_SESSION['user'])) {
        json_error('Unauthorized', 401);
    }
    if ($roles && !in_array($_SESSION['user']['role'], $roles, true)) {
        json_error('Forbidden', 403);
    }
}

function input_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

function sanitize_text(string $text): string {
    return htmlspecialchars(trim($text), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Email (PHPMailer) setup
function mailer(): PHPMailer\PHPMailer\PHPMailer {
    static $mail = null;
    if ($mail) return $mail;
    require_once __DIR__ . '/vendor/autoload.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    // Configure your SMTP here (example uses Mailhog/localhost)
    $mail->isSMTP();
    $mail->Host = 'localhost';
    $mail->Port = 1025; // MailHog default
    $mail->SMTPAuth = false; // no auth for local dev
    $mail->setFrom('no-reply@cms.local', 'CMS Notifications');
    return $mail;
}

?>


