<?php
declare(strict_types=1);

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'persona';
}

function uniqueStaffSlug(PDO $pdo, string $base, int $excludeId = 0): string
{
    $slug = $base;
    $i = 2;
    while (true) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM staff_cards WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $excludeId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

/**
 * Costruisce il contenuto testuale di un file vCard (.vcf) a partire dai
 * dati del biglietto.
 */
function buildVCard(array $card): string
{
    $escape = fn (string $v): string => str_replace(["\\", ",", ";", "\n"], ["\\\\", "\\,", "\\;", "\\n"], $v);

    $fullName = trim($card['full_name']);
    $nameParts = explode(' ', $fullName);
    if (count($nameParts) > 1) {
        $familyName = array_pop($nameParts);
        $givenName = implode(' ', $nameParts);
    } else {
        $familyName = '';
        $givenName = $fullName;
    }

    $lines = [
        'BEGIN:VCARD',
        'VERSION:3.0',
        'N:' . $escape($familyName) . ';' . $escape($givenName) . ';;;',
        'FN:' . $escape($fullName),
        'ORG:ENVIRIA S.C.A.R.L.',
    ];

    if (!empty($card['role'])) {
        $lines[] = 'TITLE:' . $escape($card['role']);
    }
    if (!empty($card['phone'])) {
        $lines[] = 'TEL;TYPE=CELL,VOICE:' . $escape($card['phone']);
    }
    if (!empty($card['email'])) {
        $lines[] = 'EMAIL;TYPE=INTERNET:' . $escape($card['email']);
    }
    if (!empty($card['website_url'])) {
        $lines[] = 'URL:' . $escape($card['website_url']);
    }
    if (!empty($card['linkedin_url'])) {
        $lines[] = 'URL;TYPE=LinkedIn:' . $escape($card['linkedin_url']);
    }
    if (!empty($card['bio'])) {
        $lines[] = 'NOTE:' . $escape($card['bio']);
    }

    $lines[] = 'END:VCARD';

    return implode("\r\n", $lines) . "\r\n";
}

/** URL dell'immagine QR (servizio pubblico, nessuna dipendenza da installare). */
function qrImageUrl(string $targetUrl, int $size = 300): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
        . '&data=' . urlencode($targetUrl);
}
