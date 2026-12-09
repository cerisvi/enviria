<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/../biglietti/helpers.php';

requireLogin();
$pdo = getDbOrDie();

$message = '';
$messageType = 'success';
$newPassword = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM staff_cards WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: /admin/biglietti.php?deleted=1');
        exit;
    }

    if ($action === 'reset_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $generated = bin2hex(random_bytes(6));
        $stmt = $pdo->prepare('UPDATE staff_cards SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($generated, PASSWORD_DEFAULT), $id]);
        $message = 'Nuova password temporanea generata.';
        $newPassword = $generated;
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');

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
                    $uploadDir = __DIR__ . '/../biglietti/uploads';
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
                    'UPDATE staff_cards SET full_name = ?, role = ?, phone = ?, email = ?, photo_path = ?, linkedin_url = ?, website_url = ?, bio = ? WHERE id = ?'
                );
                $stmt->execute([
                    $fullName,
                    trim($_POST['role'] ?? '') ?: null,
                    trim($_POST['phone'] ?? '') ?: null,
                    trim($_POST['email'] ?? '') ?: null,
                    $photoPath !== '' ? $photoPath : null,
                    trim($_POST['linkedin_url'] ?? '') ?: null,
                    trim($_POST['website_url'] ?? '') ?: null,
                    trim($_POST['bio'] ?? '') ?: null,
                    $id,
                ]);
                header('Location: /admin/biglietti.php?updated=1');
                exit;
            }
        }
    }

    if ($action === 'create') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if ($fullName === '' || $username === '') {
            $message = 'Compila nome e nome utente.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM staff_cards WHERE username = ?');
            $stmt->execute([$username]);
            if ((int) $stmt->fetchColumn() > 0) {
                $message = 'Questo nome utente è già in uso.';
                $messageType = 'error';
            } else {
                $slug = uniqueStaffSlug($pdo, slugify($fullName));
                $generated = bin2hex(random_bytes(6));
                $stmt = $pdo->prepare(
                    'INSERT INTO staff_cards (slug, username, password_hash, full_name) VALUES (?,?,?,?)'
                );
                $stmt->execute([$slug, $username, password_hash($generated, PASSWORD_DEFAULT), $fullName]);
                $message = 'Account creato. Comunica alla persona nome utente e password qui sotto (non saranno più visibili dopo aver lasciato questa pagina).';
                $newPassword = $generated;
            }
        }
    }
}

if (($_GET['deleted'] ?? '') === '1') {
    $message = 'Biglietto eliminato.';
}
if (($_GET['updated'] ?? '') === '1') {
    $message = 'Biglietto aggiornato.';
}

$editCard = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM staff_cards WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editCard = $stmt->fetch() ?: null;
}

$allCards = $pdo->query('SELECT * FROM staff_cards ORDER BY full_name')->fetchAll();

adminHeader('Biglietti da visita digitali', 'biglietti');
flashMessage($message, $messageType);
?>

<p style="color:#4a5553; font-size:0.88rem; margin-top:-8px;">
  Strumento separato dal sito pubblico (<code>enviriahub.it/biglietti</code>),
  pensato per il personale ENVIRIA: ogni persona ha un proprio accesso per
  gestire il proprio biglietto da visita digitale (foto, contatti, QR code
  e vCard). Da qui puoi creare i nuovi account e, se serve, reimpostarne la
  password o eliminarli.
</p>

<?php if ($newPassword): ?>
  <div class="admin-card" style="border: 2px solid var(--forest);">
    <h2 style="margin-top:0;">Credenziali da comunicare</h2>
    <p>Password temporanea: <code id="generated-password" style="font-size:1.1rem;"><?= htmlspecialchars($newPassword) ?></code></p>
    <p style="color:#4a5553; font-size:0.86rem;">
      Questa password non verrà più mostrata: comunicala subito alla persona
      interessata (es. via email o messaggio diretto). Potrà cambiarla da
      <code>enviriahub.it/biglietti/dashboard.php</code> dopo il primo accesso.
    </p>
  </div>
<?php endif; ?>

<?php if ($editCard): ?>
  <div class="admin-card" style="border: 2px solid var(--forest);">
    <h2 style="margin-top:0;">Modifica biglietto — <?= htmlspecialchars($editCard['full_name']) ?></h2>
    <form method="post" enctype="multipart/form-data" class="admin-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
      <input type="hidden" name="action" value="update" />
      <input type="hidden" name="id" value="<?= (int) $editCard['id'] ?>" />
      <input type="hidden" name="existing_photo" value="<?= htmlspecialchars($editCard['photo_path'] ?? '') ?>" />

      <?php if (!empty($editCard['photo_path'])): ?>
        <img src="<?= htmlspecialchars($editCard['photo_path']) ?>" alt="" style="width:72px; height:72px; border-radius:50%; object-fit:cover; display:block; margin-bottom:10px;" />
      <?php endif; ?>
      <div class="admin-form-row">
        <label>Nome e cognome
          <input type="text" name="full_name" required value="<?= htmlspecialchars($editCard['full_name']) ?>" />
        </label>
        <label>Ruolo / qualifica
          <input type="text" name="role" value="<?= htmlspecialchars($editCard['role'] ?? '') ?>" placeholder="Es. Responsabile Scientifico" />
        </label>
      </div>
      <div class="admin-form-row">
        <label>Telefono
          <input type="text" name="phone" value="<?= htmlspecialchars($editCard['phone'] ?? '') ?>" placeholder="+39 ..." />
        </label>
        <label>Email
          <input type="email" name="email" value="<?= htmlspecialchars($editCard['email'] ?? '') ?>" />
        </label>
      </div>
      <div class="admin-form-row">
        <label>LinkedIn
          <input type="text" name="linkedin_url" value="<?= htmlspecialchars($editCard['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/..." />
        </label>
        <label>Sito web
          <input type="text" name="website_url" value="<?= htmlspecialchars($editCard['website_url'] ?? '') ?>" placeholder="https://..." />
        </label>
      </div>
      <label>Bio
        <textarea name="bio" rows="3"><?= htmlspecialchars($editCard['bio'] ?? '') ?></textarea>
      </label>
      <label>Foto <small>(JPG/PNG/WEBP — lascia vuoto per mantenere quella attuale)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" />
      </label>
      <div class="admin-actions">
        <button type="submit" class="admin-btn">Salva modifiche</button>
        <a href="/admin/biglietti.php" class="admin-btn admin-btn--outline">Annulla</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="admin-card">
  <h2 style="margin-top:0;">Crea nuovo biglietto</h2>
  <form method="post" class="admin-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
    <input type="hidden" name="action" value="create" />
    <div class="admin-form-row">
      <label>Nome e cognome
        <input type="text" name="full_name" required placeholder="Es. Mario Rossi" />
      </label>
      <label>Nome utente per il login
        <input type="text" name="username" required placeholder="Es. mario.rossi" />
      </label>
    </div>
    <div class="admin-actions">
      <button type="submit" class="admin-btn">Crea account</button>
    </div>
  </form>
</div>

<div class="admin-card">
  <h2 style="margin-top:0;">Biglietti esistenti</h2>
  <table class="admin-table">
    <thead><tr><th>Nome</th><th>Utente</th><th>Ruolo</th><th>Link pubblico</th><th>Azioni</th></tr></thead>
    <tbody>
      <?php foreach ($allCards as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['full_name']) ?></td>
          <td><?= htmlspecialchars($c['username']) ?></td>
          <td><?= htmlspecialchars($c['role'] ?? '—') ?></td>
          <td><a href="/biglietti/c.php?slug=<?= urlencode($c['slug']) ?>" target="_blank">/biglietti/c.php?slug=<?= htmlspecialchars($c['slug']) ?></a></td>
          <td class="admin-actions">
            <a href="/admin/biglietti.php?edit=<?= (int) $c['id'] ?>" class="admin-btn admin-btn--outline">Modifica</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Generare una nuova password temporanea per questa persona?');">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
              <input type="hidden" name="action" value="reset_password" />
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>" />
              <button type="submit" class="admin-btn admin-btn--outline">Reimposta password</button>
            </form>
            <form method="post" onsubmit="return confirm('Eliminare questo biglietto?');" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>" />
              <input type="hidden" name="action" value="delete" />
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>" />
              <button type="submit" class="admin-btn admin-btn--danger">Elimina</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($allCards)): ?>
        <tr><td colspan="5"><em>Nessun biglietto creato.</em></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php adminFooter(); ?>
