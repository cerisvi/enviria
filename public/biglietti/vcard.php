<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    http_response_code(404);
    exit('Biglietto non trovato.');
}

$pdo = getDbOrDie();
$stmt = $pdo->prepare('SELECT * FROM staff_cards WHERE slug = ?');
$stmt->execute([$slug]);
$card = $stmt->fetch();

if (!$card) {
    http_response_code(404);
    exit('Biglietto non trovato.');
}

$vcard = buildVCard($card);
$filename = preg_replace('/[^a-zA-Z0-9-]+/', '-', $card['full_name']) . '.vcf';

header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($vcard));
echo $vcard;
