-- Konta MySQL dla odrębnej kopii bazy moja_strona_lab9.
-- Wykonać jako root PO schema.sql, seed.sql i 08_admin.sql.
-- Hasła zastąpić własnymi i wpisać te same do lokalnych plików cfg*.php

-- odczyt podstron dla części publicznej (cfg.php)
CREATE USER IF NOT EXISTS 'u_moja_strona'@'localhost' IDENTIFIED BY 'HasloUrzytkownikaOdczytu';
GRANT SELECT ON moja_strona_lab9.page_list TO 'u_moja_strona'@'localhost';

-- zapis podstron dla panelu CMS (admin/cfg_admin.php)
CREATE USER IF NOT EXISTS 'admin_ms'@'localhost' IDENTIFIED BY 'HasloUrzytkownikaAdmin';
GRANT SELECT, INSERT, UPDATE, DELETE ON moja_strona_lab9.page_list TO 'admin_ms'@'localhost';

-- konto administratora i reset hasła (cfg_auth.php) — nadane w 08_admin.sql:
-- GRANT SELECT, UPDATE ON moja_strona_lab9.admin_accounts TO 'autho_ms'@'localhost';

FLUSH PRIVILEGES;
