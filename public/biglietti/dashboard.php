<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

requireStaffLogin();
$pdo = getDbOrDie();
$cardId = currentStaffCardId();

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_card') {
        $fullName = trim($_POST['full_name'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $linkedin = trim($_POST['linkedin_url'] ?? '');
        $website = trim($_POST['website_url'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if ($fullName === '') {
            $message = 'Il nome e cognome è obbligatorio.';
            $messageType = 'error';
        } else {
            $photoPath = $_POST['existing_photo'] ?? '';

            if (!empty($_FILES['photo']['name'])) {
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    $message = 'Formato foto non supportato (usa JPG, PNG o WEBP).';
                    $messageType = 'error';
                } else {
                    $uploadDir = __DIR__ . '/uploads';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $filename = 'photo-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . '/' . $filename);
                    $photoPath = '/biglietti/uploads/' . $filename;
                }
            }

            if ($message === '') {
                $stmt = $pdo->prepare(
                    'UPDATE staff_cards SET full_name=?, role=?, phone=?, email=?, photo_path=?, linkedin_url=?, website_url=?, bio=? WHERE id=?'
                );
                $stmt->execute([
                    $fullName,
                    $role !== '' ? $role : null,
                    $phone !== '' ? $phone : null,
                    $email !== '' ? $email : null,
                    $photoPath !== '' ? $photoPath : null,
                    $linkedin !== '' ? $linkedin : null,
                    $website !== '' ? $website : null,
                    $bio !== '' ? $bio : null,
                    $cardId,
                ]);
                header('Location: /biglietti/dashboard.php?saved=1');
                exit;
            }
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        $stmt = $pdo->prepare('SELECT password_hash FROM staff_cards WHERE id = ?');
        $stmt->execute([$cardId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            $message = 'La password attuale non è corretta.';
            $messageType = 'error';
        } elseif (strlen($new) < 10) {
            $message = 'La nuova password deve avere almeno 10 caratteri.';
            $messageType = 'error';
        } elseif ($new !== $confirm) {
            $message = 'Le due nuove password non coincidono.';
            $messageType = 'error';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE staff_cards SET password_hash = ? WHERE id = ?');
            $stmt->execute([$hash, $cardId]);
            header('Location: /biglietti/dashboard.php?pwchanged=1');
            exit;
        }
    }
}

if (($_GET['saved'] ?? '') === '1') {
    $message = 'Biglietto aggiornato correttamente.';
}
if (($_GET['pwchanged'] ?? '') === '1') {
    $message = 'Password aggiornata correttamente.';
}

$stmt = $pdo->prepare('SELECT * FROM staff_cards WHERE id = ?');
$stmt->execute([$cardId]);
$card = $stmt->fetch();

$cardUrl = 'https://enviriahub.it/biglietti/c.php?slug=' . urlencode($card['slug']);
?>
<!doctype html>
<html lang="it">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Il mio biglietto — ENVIRIA</title>
  <link rel="stylesheet" href="/biglietti/style.css" />
</head>
<body>
  <div class="staff-shell" style="flex-direction:column; align-items:center;">
    <div class="staff-topbar">
      <strong>Il mio biglietto da visita</strong>
      <a href="/biglietti/logout.php">Esci</a>
    </div>

    <?php if ($message): ?>
      <div class="staff-flash staff-flash--<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="staff-card">
      <div class="staff-preview">
        <?php if (!empty($card['photo_path'])): ?>
          <img src="<?= htmlspecialchars($card['photo_path']) ?>" alt="" />
        <?php else: ?>
          <span>👤</span>
        <?php endif; ?>
        <div>
          <strong><?= htmlspecialchars($card['full_name']) ?></strong><br />
          <small style="color:var(--ink-soft);"><?= htmlspecialchars($card['role'] ?? 'Nessun ruolo indicato') ?></small>
        </div>
      </div>

      <div class="staff-link-box">
        <span>🔗</span> <span><?= htmlspecialchars($cardUrl) ?></span>
      </div>
      <a href="<?= htmlspecialchars($cardUrl) ?>" target="_blank" class="btn btn--outline" style="margin-bottom:6px;">Apri il mio biglietto pubblico</a>
      <a href="/biglietti/vcard.php?slug=<?= urlencode($card['slug']) ?>" class="btn btn--outline">Scarica il mio contatto (.vcf)</a>

      <div class="staff-qr-preview">
        <img src="<?= htmlspecialchars(qrImageUrl($cardUrl, 220)) ?>" alt="QR code del biglietto" />
        <p style="font-size:0.8rem; color:var(--ink-soft);">Inquadra con il telefono per aprire il biglietto.</p>
      </div>
    </div>

    <div class="staff-card">
      <h1>Modifica i tuoi dati</h1>
      <form method="post" enctype="multipart/form-data" class="staff-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
        <input type="hidden" name="action" value="save_card" />
        <input type="hidden" name="existing_photo" value="<?= htmlspecialchars($card['photo_path'] ?? '') ?>" />

        <label>Nome e cognome
          <input type="text" name="full_name" required value="<?= htmlspecialchars($card['full_name']) ?>" />
        </label>
        <label>Ruolo / qualifica
          <input type="text" name="role" placeholder="Es. Responsabile Scientifico" value="<?= htmlspecialchars($card['role'] ?? '') ?>" />
        </label>
        <label>Telefono
          <input type="tel" name="phone" placeholder="+39 ..." value="<?= htmlspecialchars($card['phone'] ?? '') ?>" />
        </label>
        <label>Email
          <input type="email" name="email" placeholder="nome@enviriahub.it" value="<?= htmlspecialchars($card['email'] ?? '') ?>" />
        </label>
        <label>Profilo LinkedIn <small>(facoltativo)</small>
          <input type="url" name="linkedin_url" placeholder="https://www.linkedin.com/in/..." value="<?= htmlspecialchars($card['linkedin_url'] ?? '') ?>" />
        </label>
        <label>Sito web <small>(facoltativo)</small>
          <input type="url" name="website_url" placeholder="https://..." value="<?= htmlspecialchars($card['website_url'] ?? '') ?>" />
        </label>
        <label>Breve presentazione <small>(facoltativa)</small>
          <textarea name="bio" rows="3" placeholder="Una riga su di te o sul tuo ruolo in ENVIRIA..."><?= htmlspecialchars($card['bio'] ?? '') ?></textarea>
        </label>
        <label>Foto <small>(JPG/PNG/WEBP — lascia vuoto per mantenere quella attuale)</small>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" />
        </label>

        <button type="submit" class="btn btn--primary">Salva biglietto</button>
      </form>
    </div>

    <div class="staff-card">
      <h1>Cambia password</h1>
      <form method="post" class="staff-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
        <input type="hidden" name="action" value="change_password" />

        <label>Password attuale
          <input type="password" name="current_password" required />
        </label>
        <label>Nuova password <small>(almeno 10 caratteri)</small>
          <input type="password" name="new_password" required minlength="10" />
        </label>
        <label>Conferma nuova password
          <input type="password" name="new_password_confirm" required minlength="10" />
        </label>

        <button type="submit" class="btn btn--outline">Aggiorna password</button>
      </form>
    </div>
  </div>
</body>
</html>
