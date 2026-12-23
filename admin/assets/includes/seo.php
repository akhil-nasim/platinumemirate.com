<?php
/**
 * Page-wise SEO, shared by the admin panel and the public site.
 *
 * tbl_seo has one row per page: "common", a key from seo_pages(), "project:<id>" or "blog:<id>".
 * It is created the first time an admin opens the SEO page. Until then the public site uses the defaults.
 */

const SEO_SITE = 'https://platinumemirate.com';

/** Fixed pages: key => [label, path, default title] */
function seo_pages()
{
    return [
        'home' => ['Home', '/', 'PLATINUM INTERIORS LLC'],
        'company' => ['Company', '/company', 'COMPANY - PLATINUM INTERIORS LLC'],
        'portfolio' => ['Portfolio', '/portfolio', 'PORTFOLIO - PLATINUM INTERIORS LLC'],
        'service' => ['Service', '/service', 'SERVICES - PLATINUM INTERIORS LLC'],
        'blogs' => ['Blogs', '/blogs', 'BLOGS - PLATINUM INTERIORS LLC'],
        'contact' => ['Contact', '/contact', 'CONTACT US - PLATINUM INTERIORS LLC'],
    ];
}

/** Escape for HTML text and attributes without double-escaping entities already stored in the database */
function seo_e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
}

function seo_install($con)
{
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS tbl_seo (
        page VARCHAR(50) NOT NULL PRIMARY KEY,
        title TEXT NULL,
        keywords TEXT NULL,
        description TEXT NULL,
        canonical TEXT NULL,
        header_tags MEDIUMTEXT NULL,
        bottom_tags MEDIUMTEXT NULL
    ) DEFAULT CHARSET=utf8mb4");
    // Tables created before the canonical field existed
    $run = mysqli_query($con, "SHOW COLUMNS FROM tbl_seo LIKE 'canonical'");
    if ($run && mysqli_num_rows($run) === 0) {
        mysqli_query($con, "ALTER TABLE tbl_seo ADD COLUMN canonical TEXT NULL AFTER description");
    }
}

/** A canonical typed by an admin as a full URL: "/path" gets the site's domain, anything that is not a URL gives null */
function seo_canonical($url)
{
    $url = trim((string) $url);
    if (preg_match('#^/(?!/)#', $url)) {
        $url = SEO_SITE . $url;
    }
    return $url === '' || preg_match('#^https?://[^\s"\'<>/]+\.[^\s"<>]+$#iu', $url) ? $url : null;
}

/** Keywords from Settings, used by every page without its own */
function seo_default_keywords($con)
{
    $row = mysqli_fetch_assoc(mysqli_query($con, "SELECT keywords FROM tbl_company WHERE id='1'"));
    return trim((string) ($row['keywords'] ?? ''));
}

/**
 * The forms show defaults as filled-in values. An unchanged default is stored as '' so the page keeps
 * following it, for example when a new title changes the URL.
 */
function seo_unless_default($value, $default)
{
    $clean = function ($text) {
        return trim((string) preg_replace('/\s+/', ' ', (string) $text));
    };
    return $clean($value) === $clean($default) ? '' : trim((string) $value);
}

/** Saved SEO for one page; every field is '' when nothing is saved */
function seo_get($con, $page)
{
    $row = null;
    try {
        $stmt = $con->prepare('SELECT * FROM tbl_seo WHERE page = ?');
        if ($stmt) {
            $stmt->bind_param('s', $page);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('seo_get: ' . $e->getMessage());
    }
    $seo = [];
    foreach (['title', 'keywords', 'description', 'canonical', 'header_tags', 'bottom_tags'] as $field) {
        $seo[$field] = (string) ($row[$field] ?? '');
    }
    return $seo;
}

function seo_save($con, $page, $seo)
{
    $stmt = $con->prepare('REPLACE INTO tbl_seo (page, title, keywords, description, canonical, header_tags, bottom_tags) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('sssssss', $page, $seo['title'], $seo['keywords'], $seo['description'], $seo['canonical'], $seo['header_tags'], $seo['bottom_tags']);
    return $stmt->execute();
}

/**
 * Save the SEO fields of a blog or project form (seo_fields.php), keeping its header and bottom tags.
 * Returns '' or a note for the result message.
 */
function seo_save_fields($con, $page)
{
    if (!isset($_POST['seo_title'], $_POST['seo_description'], $_POST['seo_keywords'])) {
        return '';
    }
    try {
        seo_install($con);
        $old = seo_get($con, $page);
        $seo = $old;
        foreach (['title', 'description', 'keywords'] as $field) {
            $seo[$field] = trim((string) $_POST['seo_' . $field]);
        }
        $seo['keywords'] = seo_unless_default($seo['keywords'], seo_default_keywords($con));
        $canonical = seo_canonical(seo_unless_default($_POST['seo_canonical'] ?? $old['canonical'], $_POST['seo_canonical_default'] ?? ''));
        $seo['canonical'] = $canonical ?? $old['canonical'];
        if ($seo === $old || seo_save($con, $page, $seo)) {
            return $canonical === null ? ', but the canonical URL is not valid and was not saved' : '';
        }
    } catch (mysqli_sql_exception $e) {
        error_log('seo_save_fields: ' . $e->getMessage());
    }
    return ', but its SEO could not be saved';
}

/** Remove the SEO of a deleted project or blog */
function seo_delete($con, $page)
{
    try {
        $stmt = $con->prepare('DELETE FROM tbl_seo WHERE page = ?');
        if ($stmt) {
            $stmt->bind_param('s', $page);
            $stmt->execute();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('seo_delete: ' . $e->getMessage());
    }
}

/** Alt of an uploaded image, ready to print: the saved text, else the fallback (usually the item's title) */
function image_alt($alt, $fallback)
{
    return seo_e(trim((string) $alt) !== '' ? $alt : $fallback);
}

/** Plain text cut to a search-result friendly length */
function seo_excerpt($html, $length = 160)
{
    $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 3)) . '...' : $text;
}

/** Percent-encode a path without touching characters that are already valid in it */
function seo_url($path)
{
    return SEO_SITE . preg_replace_callback('#[^A-Za-z0-9\-._~!$&\'()*+,;=:@/]#', function ($m) {
        return rawurlencode($m[0]);
    }, $path);
}

/** GTM-style <noscript><iframe> is not valid in <head>: returns [tags for head, tags for the start of body] */
function seo_split_noscript($tags)
{
    $pattern = '#<noscript>\s*<iframe.*?</noscript>#is';
    preg_match_all($pattern, $tags, $found);
    return [preg_replace($pattern, '', $tags), implode("\n", $found[0])];
}

/**
 * Everything the public templates need for one page.
 * $seo_page may set: key, path, title, description, image, noindex. Saved SEO wins over these defaults.
 */
function seo_build($con, $seo_page, $global_keywords, $global_description)
{
    $key = $seo_page['key'] ?? '';
    $fixed = seo_pages()[$key] ?? ['', '/', 'PLATINUM INTERIORS LLC'];
    $saved = seo_get($con, $key);
    $common = seo_get($con, 'common');
    $first = function (...$values) {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }
        return '';
    };

    list($head, $body) = seo_split_noscript($common['header_tags'] . "\n" . $saved['header_tags']);
    return [
        'title' => $first($saved['title'], $seo_page['title'] ?? '', $fixed[2]),
        'description' => $first($saved['description'], seo_excerpt($seo_page['description'] ?? ''), $global_description),
        'keywords' => $first($saved['keywords'], $global_keywords),
        'url' => $first($saved['canonical'], seo_url($seo_page['path'] ?? $fixed[1])),
        'image' => seo_url($seo_page['image'] ?? '/assets/img/Web_Cover_Platinum.jpg'),
        'type' => strpos($key, 'blog:') === 0 ? 'article' : 'website',
        'noindex' => !empty($seo_page['noindex']),
        'head_tags' => trim($head),
        'body_tags' => $body,
        'bottom_tags' => trim($common['bottom_tags'] . "\n" . $saved['bottom_tags']),
    ];
}
