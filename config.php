<?php
// ── App config ────────────────────────────────────────────────
define('APP_ENV', 'development');
define('APP_BASE_URL', 'http://localhost/lead_capture_application');
define('SESSION_NAME', 'lead_app_session');
define('LOG_DIR', __DIR__ . '/logs');

// ── DB settings ───────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'lead_capture_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ── Lead options ──────────────────────────────────────────────
define('LEAD_STATUSES', ['new', 'contacted', 'qualified', 'converted', 'lost']);
define('LEAD_SOURCES', ['website', 'referral', 'social', 'email', 'phone', 'other']);

// ── Pagination ────────────────────────────────────────────────
define('DEFAULT_PAGE_SIZE', 10);
define('MAX_PAGE_SIZE', 100);

// ── Input limits ──────────────────────────────────────────────
define('MAX_NAME_LENGTH', 100);
define('MAX_EMAIL_LENGTH', 150);
define('MAX_PHONE_LENGTH', 20);
define('MAX_NOTES_LENGTH', 1000);

// ── Rate limiting ─────────────────────────────────────────────
define('RATE_LIMIT_MAX_REQUESTS', 5);
define('RATE_LIMIT_WINDOW_SECONDS', 60);

// ── Webhook ───────────────────────────────────────────────────
define('WEBHOOK_ENABLED', true);
define('WEBHOOK_URL', 'https://webhook.site/12819382-496f-46ad-9008-0ce969310908');
define('WEBHOOK_SECRET', '');
define('WEBHOOK_MAX_RETRIES', 3);
define('WEBHOOK_TIMEOUT_SECONDS', 3);
define('WEBHOOK_RETRY_DELAYS', [1, 2]);

// ── Error logging ─────────────────────────────────────────────
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_DIR . '/php_errors.log');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ── DB connection ─────────────────────────────────────────────
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// ── Helpers ───────────────────────────────────────────────────
function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function clean(mixed $v): string
{
    return trim((string) $v);
}

function json_out(bool $ok, string $msg, array $extra = [], int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function is_ajax(): bool
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    $acc = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($ct, 'application/json') || str_contains($acc, 'application/json');
}

function request_body(): array
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($ct, 'application/json')) {
        $decoded = json_decode(file_get_contents('php://input'), true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

function app_log(string $file, string $msg): void
{
    @file_put_contents(
        LOG_DIR . '/' . $file,
        '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

// ── Auth require ───────────----------───────────────────────────────────
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        if (is_ajax()) {
            json_out(false, 'Authentication required.', [], 401);
        }
        header('Location: ' . APP_BASE_URL . '/public/login.php');
        exit;
    }
}

function user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}
function user_name(): string
{
    return $_SESSION['user_name'] ?? '';
}


// ── Rate limiting ─────────────────────────────────────────────
function check_rate_limit(string $ip): void
{
    try {
        $now = time();
        $windowStart = $now - ($now % RATE_LIMIT_WINDOW_SECONDS);

        db()->prepare(
            'INSERT INTO rate_limits (ip_address, window_start, request_count)
             VALUES (:ip, :ws, 1)
             ON DUPLICATE KEY UPDATE request_count = request_count + 1'
        )->execute([':ip' => $ip, ':ws' => $windowStart]);

        $row = db()->prepare('SELECT request_count FROM rate_limits WHERE ip_address=:ip AND window_start=:ws');
        $row->execute([':ip' => $ip, ':ws' => $windowStart]);
        $count = (int) ($row->fetch()['request_count'] ?? 1);

        if ($count > RATE_LIMIT_MAX_REQUESTS) {
            $retry = RATE_LIMIT_WINDOW_SECONDS - ($now - $windowStart);
            header('Retry-After: ' . $retry);
            json_out(false, 'Too many requests. Try again in ' . $retry . ' seconds.', [], 429);
        }

        if (rand(1, 50) === 1) {
            db()->prepare('DELETE FROM rate_limits WHERE window_start < :old')
                ->execute([':old' => $windowStart - RATE_LIMIT_WINDOW_SECONDS]);
        }
    } catch (RuntimeException $e) {
        error_log('[RateLimit] ' . $e->getMessage());
    }
}

// ── Webhook ───────────────────────────────────────────────────
function fire_webhook(int $leadId, int $userId, string $oldStatus, string $newStatus): void
{
    if (!WEBHOOK_ENABLED || empty(WEBHOOK_URL))
        return;

    $payload = json_encode([
        'event' => 'lead.status_changed',
        'lead_id' => $leadId,
        'user_id' => $userId,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'changed_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);

    $headers = ['Content-Type: application/json', 'User-Agent: LeadCaptureApp/1.0'];
    if (!empty(WEBHOOK_SECRET)) {
        $headers[] = 'X-Webhook-Signature: sha256=' . hash_hmac('sha256', $payload, WEBHOOK_SECRET);
    }

    $max = WEBHOOK_MAX_RETRIES;
    $delays = WEBHOOK_RETRY_DELAYS;
    $attempt = 0;
    $ok = false;

    while ($attempt < $max && !$ok) {
        if ($attempt > 0)
            sleep($delays[$attempt - 1] ?? end($delays));
        $attempt++;

        $ch = curl_init(WEBHOOK_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => WEBHOOK_TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            app_log('webhook.log', "Attempt {$attempt}/{$max} FAILED (curl): {$err} | lead_id={$leadId}");
        } elseif ($httpCode >= 200 && $httpCode < 300) {
            $ok = true;
            app_log('webhook.log', "Attempt {$attempt}/{$max} SUCCESS | lead_id={$leadId} | http={$httpCode}");
        } else {
            app_log('webhook.log', "Attempt {$attempt}/{$max} FAILED | lead_id={$leadId} | http={$httpCode}");
        }
    }

    if (!$ok) {
        app_log('webhook.log', "FINAL FAILURE after {$max} attempts | lead_id={$leadId} | {$oldStatus}->{$newStatus}");
    }
}

