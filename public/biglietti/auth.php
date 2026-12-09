<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function startStaffSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('enviria_staff');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/biglietti/',
            'secure' => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isStaffLoggedIn(): bool
{
    startStaffSession();
    return !empty($_SESSION['staff_card_id']);
}

function requireStaffLogin(): void
{
    if (!isStaffLoggedIn()) {
        header('Location: /biglietti/login.php');
        exit;
    }
}

function currentStaffCardId(): int
{
    startStaffSession();
    return (int) ($_SESSION['staff_card_id'] ?? 0);
}

function csrfToken(): string
{
    startStaffSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function requireValidCsrf(): void
{
    startStaffSession();
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Richiesta non valida (token di sicurezza scaduto). Ricarica la pagina e riprova.');
    }
}

// Blocco semplice dopo troppi tentativi di login falliti dallo stesso IP
// (tabella condivisa con il pannello di gestione principale).
function tooManyLoginAttempts(string $ip): bool
{
    $pdo = getDbOrDie();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmt->execute([$ip]);
    return (int) $stmt->fetchColumn() >= 8;
}

function recordLoginAttempt(string $ip): void
{
    $pdo = getDbOrDie();
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address) VALUES (?)');
    $stmt->execute([$ip]);
}
