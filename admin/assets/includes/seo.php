<?php
/**
 * Page-wise SEO and image alt text, shared by the admin panel and the public site.
 *
 * tbl_seo        one row per page: "common", a key from seo_pages(), "project:<id>" or "blog:<id>"
 * tbl_image_alt  alt text for the fixed images in seo_fixed_images()
 *
 * Both tables are created the first time an admin opens the SEO or Image Alt page.
 * Until then the public site uses the defaults.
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

/** Images written into the page templates: key => [page, name, file, default alt] */
function seo_fixed_images()
{
    return [
        'header_logo' => ['All pages', 'Header logo', 'logo/Logo-Platinum.svg', 'Platinum Interiors LLC'],
        'footer_logo_platinum' => ['All pages', 'Footer logo - Platinum', 'logo/Logo-Platinum.svg', 'Platinum Interiors LLC'],
        'footer_logo_platoplus' => ['All pages', 'Footer logo - Platoplus', 'logo/platoplus Logo.svg', 'Platoplus Design & Fitout LLC'],
        'home_banner_1' => ['Home', 'Banner 1', 'home/Platinum - bnr.jpg.jpeg', 'Custom interiors and joinery by Platinum Interiors LLC'],
        'home_banner_1_logo' => ['Home', 'Banner 1 logo', 'home/Platinum logo.svg', 'Platinum Interiors LLC'],
        'home_banner_2' => ['Home', 'Banner 2', 'home/Platinum - bnr-1.jpg.jpeg', 'Turnkey design and fit-out by Platoplus Design & Fitout LLC'],
        'home_banner_2_logo' => ['Home', 'Banner 2 logo', 'home/Design&Fitout Logo.svg', 'Platoplus Design & Fitout LLC'],
        'home_years' => ['Home', 'Years of experience', 'home/12 + year.jpg.jpeg', '12+ years of experience'],
        'home_about' => ['Home', 'About image', 'home/about-img-platinum.png', 'About Platinum Interiors'],
        'company_banner' => ['Company', 'Banner', 'about/about-banner.jpg', 'About Platinum Interiors LLC'],
        'company_about' => ['Company', 'About image', 'about/About-img-platinum-2.png', 'Platinum Interiors LLC'],
        'service_banner' => ['Service', 'Banner', 'home/service-banner-img.jpg', 'Interior design and fit-out services by Platinum Interiors LLC'],
        'contact_banner' => ['Contact', 'Banner', 'contact/contact-img-platinum.png', 'Contact Platinum Interiors LLC'],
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
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS tbl_image_alt (
        image VARCHAR(50) NOT NULL PRIMARY KEY,
        alt TEXT NULL
    ) DEFAULT CHARSET=utf8mb4");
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
        $canonical = seo_canonical($_POST['seo_canonical'] ?? $old['canonical']);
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

/** Alt texts saved for the fixed images: key => alt */
function seo_saved_alts($con)
{
    $alts = [];
    try {
        $run = mysqli_query($con, 'SELECT image, alt FROM tbl_image_alt');
        while ($run && $row = mysqli_fetch_assoc($run)) {
            $alts[$row['image']] = (string) $row['alt'];
        }
    } catch (mysqli_sql_exception $e) {
        error_log('seo_saved_alts: ' . $e->getMessage());
    }
    return $alts;
}

function seo_save_alts($con, $alts)
{
    $stmt = $con->prepare('REPLACE INTO tbl_image_alt (image, alt) VALUES (?, ?)');
    if (!$stmt) {
        return false;
    }
    foreach (array_keys(seo_fixed_images()) as $key) {
        $alt = isset($alts[$key]) && is_string($alts[$key]) ? trim($alts[$key]) : '';
        $stmt->bind_param('ss', $key, $alt);
        if (!$stmt->execute()) {
            return false;
        }
    }
    return true;
}

/** Alt of a fixed image, ready to print: the saved text, else the default */
function fixed_alt($key)
{
    global $con;
    static $saved = null;
    if ($saved === null) {
        $saved = seo_saved_alts($con);
    }
    return image_alt($saved[$key] ?? '', seo_fixed_images()[$key][3]);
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
        'keywords' => implode(', ', array_filter(array_map('trim', [$saved['keywords'], (string) $global_keywords]), 'strlen')),
        'url' => $first($saved['canonical'], seo_url($seo_page['path'] ?? $fixed[1])),
        'image' => seo_url($seo_page['image'] ?? '/assets/img/Web_Cover_Platinum.jpg'),
        'type' => strpos($key, 'blog:') === 0 ? 'article' : 'website',
        'noindex' => !empty($seo_page['noindex']),
        'head_tags' => trim($head),
        'body_tags' => $body,
        'bottom_tags' => trim($common['bottom_tags'] . "\n" . $saved['bottom_tags']),
    ];
}
