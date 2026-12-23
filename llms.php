<?php
// Served as /llms.txt (see .htaccess)
$level = ob_get_level();
ob_start(); // nothing the settings file prints may end up in the output
include_once 'assets/includes/db.php';
require_once 'admin/assets/includes/sitemap.php';

try {
    $pages = sitemap_pages($con);
    $output = sitemap_llms($con, $pages);
    header('Content-Type: text/plain; charset=UTF-8');
} catch (Throwable $e) {
    error_log('/llms.txt: ' . $e->getMessage());
    http_response_code(503);
    header('Retry-After: 3600');
    $output = '';
}
while (ob_get_level() > $level) {
    ob_end_clean();
}
echo $output;
