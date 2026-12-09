-- Migrazione da eseguire SOLO SE avevi già importato schema.sql (o le
-- migrazioni precedenti) in precedenza. Se non hai ancora importato
-- nulla, ignora questo file: schema.sql è già aggiornato.
--
-- Cosa fa: crea la tabella per i Biglietti da Visita Digitali del
-- personale (strumento separato in public/biglietti/, con login proprio
-- per ciascuna persona e una sezione di supervisione in
-- public/admin/biglietti.php).
--
-- Da eseguire in phpMyAdmin, scheda "SQL", sul tuo database.

CREATE TABLE IF NOT EXISTS staff_cards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(100) NOT NULL UNIQUE,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  role VARCHAR(255) NULL,
  phone VARCHAR(50) NULL,
  email VARCHAR(255) NULL,
  photo_path VARCHAR(255) NULL,
  linkedin_url VARCHAR(255) NULL,
  website_url VARCHAR(255) NULL,
  bio TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
