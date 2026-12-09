<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

startStaffSession();

if (isStaffLoggedIn()) {
    header('Location: /biglietti/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if (tooManyLoginAttempts($ip)) {
        $error = 'Troppi tentativi di accesso falliti. Riprova tra qualche minuto.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $pdo = getDbOrDie();
        $stmt = $pdo->prepare('SELECT id, password_hash FROM staff_cards WHERE username = ?');
        $stmt->execute([$username]);
        $staff = $stmt->fetch();

        if ($staff && password_verify($password, $staff['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['staff_card_id'] = $staff['id'];
            header('Location: /biglietti/dashboard.php');
            exit;
        }

        recordLoginAttempt($ip);
        $error = 'Credenziali non valide.';
    }
}
?>
<!doctype html>
<html lang="it">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Accedi — Biglietti da visita digitali ENVIRIA</title>
  <link rel="stylesheet" href="/biglietti/style.css" />
</head>
<body>
  <div class="staff-shell">
    <div class="staff-card">
      <h1>Il tuo biglietto da visita digitale</h1>
      <p style="color:var(--ink-soft); font-size:0.9rem; margin-top:-8px;">
        Accedi con le credenziali che ti ha fornito l'amministratore per
        gestire i tuoi dati di contatto, la foto e il QR code.
      </p>
      <?php if ($error): ?><p style="color:#b3261e;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <form method="post" class="staff-form">
        <label>Nome utente
          <input type="text" name="username" required autofocus />
        </label>
        <label>Password
          <input type="password" name="password" required />
        </label>
        <button type="submit" class="btn btn--primary">Accedi</button>
      </form>
    </div>
  </div>
</body>
</html>
