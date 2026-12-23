<?php
/**
 * Local development only. Creates the "platinum" database from what the code expects
 * and fills it with the content shown publicly on the live site.
 *
 *   /Applications/XAMPP/xamppfiles/bin/php .claude/dev-seed.php
 *
 * Local admin login: admin / local-dev-only
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = new mysqli('localhost', 'root', '');
$db->set_charset('utf8mb4');
if ($db->query("SHOW DATABASES LIKE 'platinum'")->num_rows) {
    exit("Database 'platinum' already exists - drop it first to start again.\n");
}
$db->query('CREATE DATABASE platinum CHARACTER SET utf8mb4');
$db->select_db('platinum');

$id = 'id INT AUTO_INCREMENT PRIMARY KEY';
$text = function ($cols) {
    return implode(', ', array_map(function ($c) { return "$c TEXT NULL"; }, explode(' ', $cols)));
};
$tables = [
    'tbl_company' => 'username password place address phone_number_1 phone_number_2 whatsapp email email_2 contactEmail facebook_link instagram_link twitter_link linked_in pinterest youtube countries clients experience projects project_value keywords meta_desc',
    'tbl_categories' => 'title keyword',
    'tbl_projects' => 'title cover_img cover_alt category location description keyword',
    'tbl_project_img' => 'pid img img_alt',
    'tbl_services' => 'title description img img_alt',
    'tbl_blogs' => 'cover_img cover_alt author title view_img view_alt short_desc description date keyword',
    'tbl_testimonial' => 'name designation description img img_alt1',
    'tbl_clients' => 'img img_alt',
    'tbl_team' => 'name designation img img_alt',
    'tbl_carousels' => 'device img img_alt title description',
];
foreach ($tables as $name => $cols) {
    $db->query("CREATE TABLE $name ($id, {$text($cols)})");
}
$db->query("CREATE TABLE tbl_contact ($id, {$text('fname email phone description')}, date TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$db->query("CREATE TABLE tbl_login_attempt ($id, attempt_time DATETIME)");

function add($db, $table, $row)
{
    $stmt = $db->prepare("INSERT INTO $table (" . implode(',', array_keys($row)) . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')');
    $stmt->execute(array_values($row));
    return $db->insert_id;
}

function page($path)
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . file_get_contents('https://platinumemirate.com/' . $path));
    return new DOMXPath($doc);
}

function txt($xp, $query, $ctx = null)
{
    $n = $xp->query($query, $ctx)->item(0);
    return $n ? trim(preg_replace('/\s+/u', ' ', $n->nodeValue)) : '';
}

// ".../assets/img/<dir>/<id>/<file>" => [id, file]
function upload($src)
{
    return preg_match('#/assets/img/[a-z]+/(\d+)/(.+?)(\?v=\d+)?$#', $src, $m) ? [(int) $m[1], $m[2]] : [null, ''];
}

function cls($name)
{
    return "contains(concat(' ',normalize-space(@class),' '),' $name ')";
}

$home = page('');
add($db, 'tbl_company', [
    'username' => 'admin', 'password' => hash('sha256', 'local-dev-only'),
    'place' => 'Ajman', 'address' => 'Ajman - UAE', 'phone_number_1' => '+971 0 000 0000', 'whatsapp' => '+971 0 000 0000',
    'email' => 'info@example.test', 'contactEmail' => 'info@example.test',
    'countries' => 5, 'clients' => 100, 'experience' => 12, 'projects' => 100, 'project_value' => 0,
    'keywords' => txt($home, '//meta[@name="keywords"]/@content'), 'meta_desc' => txt($home, '//meta[@name="description"]/@content'),
]);

$xp = page('service');
foreach ($xp->query('//div[' . cls('service-div') . ']') as $n) {
    [$rid, $img] = upload(txt($xp, './/img/@src', $n));
    add($db, 'tbl_services', ['id' => $rid, 'title' => txt($xp, './/h5', $n), 'description' => txt($xp, './/p', $n), 'img' => $img]);
}

$xp = page('portfolio');
$cats = [];
foreach ($xp->query('//a[.//div[' . cls('project-div') . ']]') as $n) {
    $cat = txt($xp, './/p', $n);
    $cats[$cat] = $cats[$cat] ?? add($db, 'tbl_categories', ['title' => $cat, 'keyword' => strtolower(str_replace([' ', '&'], '-', $cat))]);
    $slug = preg_replace('#^.*/project/#', '', $n->getAttribute('href'));
    $view = page('project/' . rawurlencode($slug));
    [$rid, $cover] = upload(txt($view, '//div[' . cls('project-view-image') . ']//img/@src'));
    if (!$rid) {
        continue;
    }
    add($db, 'tbl_projects', [
        'id' => $rid, 'title' => txt($xp, './/h4', $n), 'category' => $cats[$cat], 'keyword' => $slug, 'cover_img' => $cover,
        'cover_alt' => txt($view, '//div[' . cls('project-view-image') . ']//img/@alt'),
        'location' => txt($view, '//div[' . cls('location') . ']/p'), 'description' => txt($view, '//p[' . cls('para') . ']'),
    ]);
    foreach ($view->query('//div[@id="static-thumbnails"]//img') as $i) {
        add($db, 'tbl_project_img', ['pid' => $rid, 'img' => upload($i->getAttribute('src'))[1], 'img_alt' => $i->getAttribute('alt')]);
    }
}

$xp = page('blogs');
$seen = [];
foreach ($xp->query('//a[contains(@href,"platinumemirate.com/blog/")][.//img]') as $n) {
    $slug = preg_replace('#^.*/blog/#', '', $n->getAttribute('href'));
    if (isset($seen[$slug]) || strpos($n->getAttribute('href'), 'addtoany')) {
        continue;
    }
    $seen[$slug] = true;
    [$rid, $cover] = upload(txt($xp, './/img/@src', $n));
    $view = page('blog/' . rawurlencode($slug));
    $body = $view->query('//div[' . cls('blog-view-content-div') . ']')->item(0);
    add($db, 'tbl_blogs', [
        'id' => $rid, 'title' => txt($view, '//div[' . cls('blog-view-head') . ']/h3'), 'keyword' => $slug,
        'cover_img' => preg_replace('#^cover/#', '', $cover), 'view_img' => upload(txt($view, '//div[' . cls('blog-view-image') . ']//img/@src'))[1],
        'author' => txt($view, '//div[' . cls('blog-view-date-name-two') . ']/p'), 'date' => txt($view, '//div[' . cls('blog-view-date-name-two') . ']/span'),
        'short_desc' => txt($view, '//div[' . cls('blog-view-head') . ']/p'), 'description' => $body ? $body->ownerDocument->saveHTML($body) : '',
    ]);
}

$xp = page('company');
foreach ($xp->query('//div[' . cls('bradn-icon-div') . ']//img/@src') as $n) {
    [$rid, $img] = upload($n->nodeValue);
    add($db, 'tbl_clients', ['id' => $rid, 'img' => $img]);
}
foreach ($xp->query('//div[' . cls('team-div') . ']') as $n) {
    [$rid, $img] = upload(txt($xp, './/img/@src', $n));
    add($db, 'tbl_team', ['id' => $rid, 'name' => txt($xp, './/h5', $n), 'designation' => txt($xp, './/small', $n), 'img' => $img]);
}
foreach ($home->query('//div[' . cls('testimonial-div') . ']') as $n) {
    [$rid, $img] = upload(txt($home, './/img/@src', $n));
    add($db, 'tbl_testimonial', ['id' => $rid, 'name' => txt($home, './/span', $n), 'designation' => txt($home, './/small', $n), 'description' => txt($home, './/p', $n), 'img' => $img]);
}

foreach (array_keys($tables) as $t) {
    echo str_pad($t, 18), $db->query("SELECT COUNT(*) FROM $t")->fetch_row()[0], "\n";
}
