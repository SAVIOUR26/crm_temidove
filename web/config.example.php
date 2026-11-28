<?php
/**
 * Temidove CRM (online) — environment configuration
 *
 * Copy this file to config.php (same folder) and fill in real values.
 * config.php is git-ignored — never commit real credentials.
 */

// ---- Database ------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'temidove_crm');
define('DB_USER', 'temidove_crm_user');
define('DB_PASS', 'change-me');
define('DB_CHARSET', 'utf8mb4');

// ---- Site -------------------------------------------------------
define('SITE_NAME', 'Temidove CRM');
define('SITE_URL', 'https://crm.temidove.com');      // no trailing slash
define('SITE_EMAIL', 'support@temidove.com');

// ---- Session / security ------------------------------------------
define('SESSION_NAME', 'temidove_crm_session');

// ---- Error display (set to '0' in production) --------------------
define('APP_DEBUG', '1');
