<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$slug = trim($_GET['slug'] ?? '');
$card = null;

if ($slug !== '') {
    try {
        $pdo = getDb();
        $stmt = $pdo->prepare('SELECT * FROM staff_cards WHERE slug = ?');
        $stmt->execute([$slug]);
        $card = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $card = null;
    }
}

$cardUrl = 'https://enviriahub.it/biglietti/c.php?slug=' . urlencode($slug);
?>
<!doctype html>
<html lang="it">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title><?= $card ? htmlspecialchars($card['full_name']) . ' — ENVIRIA' : 'Biglietto non trovato' ?></title>
  <link rel="stylesheet" href="/biglietti/style.css" />
</head>
<body>
  <div class="card-page">
    <div class="card-page__inner">
      <?php if (!$card): ?>
        <div class="card-page__notfound">
          <h1>Biglietto non trovato</h1>
          <p style="color:var(--ink-soft);">Il biglietto da visita richiesto non esiste o è stato rimosso.</p>
        </div>
      <?php else: ?>
        <div class="card-page__banner">
          <img src="/biglietti/logo-white.svg" alt="ENVIRIA" class="logo" />
        </div>

        <?php if (!empty($card['photo_path'])): ?>
          <img src="<?= htmlspecialchars($card['photo_path']) ?>" alt="" class="card-page__photo" />
        <?php else: ?>
          <span class="card-page__photo card-page__photo--placeholder">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="8" r="4" /><path d="M4 20c0-4 4-6 8-6s8 2 8 6" />
            </svg>
          </span>
        <?php endif; ?>

        <div class="card-page__body">
          <h1 class="card-page__name"><?= htmlspecialchars($card['full_name']) ?></h1>
          <?php if (!empty($card['role'])): ?>
            <p class="card-page__role"><?= htmlspecialchars($card['role']) ?></p>
          <?php endif; ?>
          <p class="card-page__org">ENVIRIA S.C.A.R.L.</p>

          <?php if (!empty($card['bio'])): ?>
            <p class="card-page__bio"><?= nl2br(htmlspecialchars($card['bio'])) ?></p>
          <?php endif; ?>

          <div class="card-page__actions">
            <a href="/biglietti/vcard.php?slug=<?= urlencode($card['slug']) ?>" class="btn btn--primary">
              Salva contatto
            </a>
            <?php if (!empty($card['phone'])): ?>
              <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $card['phone'])) ?>" class="btn">Chiama</a>
            <?php endif; ?>
            <?php if (!empty($card['email'])): ?>
              <a href="mailto:<?= htmlspecialchars($card['email']) ?>" class="btn">Scrivi una email</a>
            <?php endif; ?>
            <?php if (!empty($card['linkedin_url'])): ?>
              <a href="<?= htmlspecialchars($card['linkedin_url']) ?>" target="_blank" rel="noreferrer" class="btn btn--outline">LinkedIn</a>
            <?php endif; ?>
            <?php if (!empty($card['website_url'])): ?>
              <a href="<?= htmlspecialchars($card['website_url']) ?>" target="_blank" rel="noreferrer" class="btn btn--outline">Sito web</a>
            <?php endif; ?>
            <a href="https://enviriahub.it" target="_blank" rel="noreferrer" class="btn btn--outline">enviriahub.it</a>
          </div>

          <div class="card-page__qr">
            <img src="<?= htmlspecialchars(qrImageUrl($cardUrl, 220)) ?>" alt="QR code di questo biglietto" />
            <p>Condividi questo biglietto inquadrando il QR code.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
