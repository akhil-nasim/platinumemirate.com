<?php
// Served as /sitemap.xml (see .htaccess)
$level = ob_get_level();
ob_start(); // nothing the settings file prints may end up in the output
include_once 'assets/includes/db.php';
require_once 'admin/assets/includes/sitemap.php';

try {
    $pages = sitemap_pages($con);
    try {
        $pages = sitemap_sync($con, $pages);
    } catch (Throwable $e) {
        error_log('sitemap.xml has no dates: ' . $e->getMessage());
    }
    $output = sitemap_xml($pages);
    header('Content-Type: application/xml; charset=UTF-8');
} catch (Throwable $e) {
    error_log('/sitemap.xml: ' . $e->getMessage());
    http_response_code(503);
    header('Retry-After: 3600');
    $output = '';
}
while (ob_get_level() > $level) {
    ob_end_clean();
}
echo $output;
