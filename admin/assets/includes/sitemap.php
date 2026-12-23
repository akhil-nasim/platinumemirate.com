<?php
/**
 * sitemap.xml and llms.txt, built from the same content as the public pages.
 *
 * Both are generated on request, so a new, renamed or deleted page can never be missing or left behind.
 * tbl_sitemap only remembers when each page last changed: one row per page with a hash of its content.
 */

require_once __DIR__ . '/seo.php';

const SITEMAP_NAME = 'Platinum Interiors LLC';
const SITEMAP_ABOUT = 'Interior joinery, turnkey fit-out and design in the UAE.'; // used only when the Settings field is empty
const SITEMAP_COMPANY_TABLE = 'tbl_company';

/** Everything on the public site: key (as in tbl_seo) => [group, path, title, description, content that counts as a change] */
function sitemap_content($con)
{
    $rows = [];
    foreach (['company', 'projects', 'project_img', 'services', 'blogs', 'testimonial', 'clients', 'team'] as $table) {
        $rows[$table] = sitemap_rows($con, 'tbl_' . $table);
    }
    // What each fixed page shows, besides its own file
    $shows = [
        'home' => ['projects', 'blogs', 'testimonial'],
        'company' => ['company', 'clients', 'team'],
        'portfolio' => ['projects'],
        'service' => ['services'],
        'blogs' => ['blogs'],
        'contact' => ['company'],
    ];

    $pages = [];
    foreach (seo_pages() as $key => $page) {
        $file = dirname(__DIR__, 3) . ($page[1] === '/' ? '/index' : $page[1]) . '.php';
        $pages[$key] = ['Pages', $page[1], $page[0], '', [md5_file($file), array_intersect_key($rows, array_flip($shows[$key] ?? []))]];
    }
    foreach (array_reverse($rows['projects']) as $row) {
        $pages['project:' . $row['id']] = ['Projects', '/project/' . $row['keyword'], $row['title'], $row['description'], [$row, sitemap_children($rows['project_img'], 'pid', $row['id'])]];
    }
    foreach (array_reverse($rows['blogs']) as $row) {
        $pages['blog:' . $row['id']] = ['Blogs', '/blog/' . $row['keyword'], $row['title'], $row['short_desc'], $row];
    }
    return $pages;
}

function sitemap_query($con, $sql)
{
    $result = mysqli_query($con, $sql);
    if ($result === false) {
        throw new RuntimeException('sitemap: ' . mysqli_error($con));
    }
    return $result;
}

function sitemap_rows($con, $table)
{
    $rows = [];
    $run = sitemap_query($con, "SELECT * FROM $table ORDER BY id");
    while ($row = mysqli_fetch_assoc($run)) {
        unset($row['username'], $row['password']);
        $rows[] = $row;
    }
    return $rows;
}

/** The rows of a detail table (steps, images, ...) that belong to one item */
function sitemap_children($rows, $column, $id)
{
    return array_values(array_filter($rows, function ($row) use ($column, $id) {
        return $row[$column] == $id;
    }));
}

/**
 * Every page search engines should index: key => [group, title, description, url, hash].
 * Throws when the content cannot be read, so a database problem never looks like an empty site.
 */
function sitemap_pages($con)
{
    $common_noindex = sitemap_is_noindex(seo_get($con, 'common')['header_tags']);
    $pages = $urls = [];
    foreach (sitemap_content($con) as $key => $page) {
        list($group, $path, $title, $description, $content) = $page;
        $seo = seo_get($con, $key);
        $url = seo_url($path);
        // Left out: no address, an address another page already has, noindex, or another URL as the main version
        if (substr($path, -1) === '/' && $path !== '/' || isset($urls[$url]) || $common_noindex
            || sitemap_is_noindex($seo['header_tags']) || ($seo['canonical'] !== '' && $seo['canonical'] !== $url)) {
            continue;
        }
        $urls[$url] = true;
        $pages[$key] = [
            'group' => $group,
            'title' => seo_excerpt($title, 200),
            'description' => seo_excerpt($seo['description'] ?: $description, 200),
            'url' => $url,
            'hash' => md5(serialize([$url, $content, $seo])),
        ];
    }
    return $pages;
}

function sitemap_is_noindex($tags)
{
    foreach (preg_match_all('/<meta\b[^>]*>/i', $tags, $found) ? $found[0] : [] as $tag) {
        if (preg_match('/name\s*=\s*["\']?(robots|googlebot)\b/i', $tag) && stripos($tag, 'noindex') !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Add 'lastmod' to the pages: today for new and changed ones, the remembered date for the rest.
 * Pages that no longer exist are forgotten. $reset forgets everything first, so every page gets today's date.
 */
function sitemap_sync($con, $pages, $reset = false)
{
    sitemap_query($con, 'CREATE TABLE IF NOT EXISTS tbl_sitemap (
        page VARCHAR(50) NOT NULL PRIMARY KEY,
        hash CHAR(32) NOT NULL,
        lastmod DATE NOT NULL
    )');
    if ($reset) {
        sitemap_query($con, 'DELETE FROM tbl_sitemap');
    }
    $saved = [];
    $run = sitemap_query($con, 'SELECT page, hash, lastmod FROM tbl_sitemap');
    while ($row = mysqli_fetch_assoc($run)) {
        $saved[$row['page']] = $row;
    }

    $today = (new DateTime('now', new DateTimeZone('Asia/Dubai')))->format('Y-m-d');
    foreach ($pages as $key => $page) {
        if (isset($saved[$key]) && $saved[$key]['hash'] === $page['hash']) {
            $pages[$key]['lastmod'] = $saved[$key]['lastmod'];
        } else {
            $pages[$key]['lastmod'] = $today;
            sitemap_query($con, "REPLACE INTO tbl_sitemap (page, hash, lastmod) VALUES ('" . mysqli_real_escape_string($con, $key) . "', '{$page['hash']}', '$today')");
        }
    }
    foreach (array_diff_key($saved, $pages) as $key => $row) {
        sitemap_query($con, "DELETE FROM tbl_sitemap WHERE page = '" . mysqli_real_escape_string($con, $key) . "'");
    }
    return $pages;
}

/** Called after every admin action, so the date is the day of the edit and not of the next visit to sitemap.xml */
function sitemap_update($con)
{
    try {
        sitemap_sync($con, sitemap_pages($con));
    } catch (Throwable $e) {
        error_log('sitemap_update: ' . $e->getMessage());
    }
}

function sitemap_xml($pages)
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as $page) {
        $xml .= "  <url>\n    <loc>" . htmlspecialchars($page['url'], ENT_QUOTES | ENT_XML1, 'UTF-8') . "</loc>\n"
            . (isset($page['lastmod']) ? "    <lastmod>{$page['lastmod']}</lastmod>\n" : '') . "  </url>\n";
    }
    return $xml . "</urlset>\n";
}

/** The site in Markdown for AI assistants, see https://llmstxt.org */
function sitemap_llms($con, $pages)
{
    $company = sitemap_company($con);
    $text = '# ' . SITEMAP_NAME . "\n\n> " . seo_excerpt($company['meta_desc'] ?: SITEMAP_ABOUT, 1000) . "\n";
    $group = '';
    foreach ($pages as $page) {
        if ($page['group'] !== $group) {
            $group = $page['group'];
            $text .= "\n## $group\n\n";
        }
        $text .= '- [' . str_replace(['[', ']'], ['(', ')'], $page['title']) . '](' . str_replace(['(', ')'], ['%28', '%29'], $page['url']) . ')'
            . ($page['description'] !== '' ? ': ' . $page['description'] : '') . "\n";
    }

    $contact = '';
    foreach (['Address' => 'address', 'Phone' => 'phone_number_1', 'WhatsApp' => 'whatsapp', 'Email' => 'email'] as $label => $field) {
        $value = seo_excerpt($company[$field] ?? '', 300);
        $contact .= $value !== '' ? "- $label: $value\n" : '';
    }
    return $text . ($contact !== '' ? "\n## Contact details\n\n$contact" : '');
}

function sitemap_company($con)
{
    return mysqli_fetch_assoc(sitemap_query($con, 'SELECT * FROM ' . SITEMAP_COMPANY_TABLE . " WHERE id='1'")) ?: ['meta_desc' => ''];
}
