<?php
/**
 * Local XAMPP settings. Copy to ".env.local.php" in the project root (git-ignored).
 * Both db.php files load it when it exists; the live server never has it.
 */
$con = new mysqli('localhost', 'root', '', 'platinum');

// Templates link to the live domain: keep page links, images and styles on this machine.
// Canonical and Open Graph URLs are left alone on purpose.
$local_url = 'http://localhost/platinumemirate.com/';
if (PHP_SAPI !== 'cli' && strpos($_SERVER['SCRIPT_FILENAME'], '/admin/') === false) {
    ob_start(function ($html) use ($local_url) {
        return preg_replace('#(<(?:a|img|script)\b[^>]*?\b(?:href|src)="|<link rel="(?:stylesheet|icon)"[^>]*?href=")https://platinumemirate\.com/#i', '${1}' . $local_url, $html);
    });
}
