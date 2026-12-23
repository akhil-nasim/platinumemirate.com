<?php
include("assets/includes/db.php");
require_once("assets/includes/seo.php");
seo_install($con);

// Everything that can have its own SEO: key => [name, live path, default title, default description]
$company = mysqli_fetch_assoc(mysqli_query($con, "select keywords, meta_desc from tbl_company where id='1'"));
$groups = ['Pages' => ['common' => ['Common (all pages)', '', '', '']], 'Projects' => [], 'Blogs' => []];
foreach (seo_pages() as $key => $page) {
    $groups['Pages'][$key] = [$page[0], $page[1], $page[2], $company['meta_desc']];
}
$run = mysqli_query($con, "select id, title, keyword, description from tbl_projects order by id DESC");
while ($row = mysqli_fetch_assoc($run)) {
    $groups['Projects']['project:' . $row['id']] = [$row['title'], '/project/' . $row['keyword'], $row['title'] . ' - PLATINUM INTERIORS LLC', seo_excerpt($row['description'])];
}
$run = mysqli_query($con, "select id, title, keyword, short_desc from tbl_blogs order by id DESC");
while ($row = mysqli_fetch_assoc($run)) {
    $groups['Blogs']['blog:' . $row['id']] = [$row['title'], '/blog/' . $row['keyword'], $row['title'] . ' - PLATINUM INTERIORS LLC', seo_excerpt($row['short_desc'])];
}

$pages = $groups['Pages'] + $groups['Projects'] + $groups['Blogs'];
$current = isset($_GET["page"]) && is_string($_GET["page"]) && isset($pages[$_GET["page"]]) ? $_GET["page"] : 'home';
list($name, $path, $default_title, $default_description) = $pages[$current];
$is_common = $current === 'common';
$seo = seo_get($con, $current);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include("assets/css/style.php");
    ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" integrity="sha384-KZO2FRYNmIHerhfYMjCIUaJeGBRXP7CN24SiNSG+wdDzgwvxWbl16wMVtWiJTcMt" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" integrity="sha384-IrMr0LFnIMa9H6HhC5VVqVuWNEIwspnRLKQc0SUyPj4Cy4s02DiWDZEoJOo5WNK6" crossorigin="anonymous">
    <style>
        #page + .select2-container {
            max-width: 340px;
            min-width: 0;
        }

        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option.select2-results__option--highlighted {
            background-color: #f3ead6;
            color: #000;
        }

        .select2-container--bootstrap-5 .select2-dropdown .select2-results__options .select2-results__option[aria-selected=true]:not(.select2-results__option--highlighted) {
            background-color: #C29300;
            color: #fff;
        }
    </style>
    <title>SEO | Platinum Interiors LLC</title>
</head>

<body>

    <?php include("assets/content/navbar.php") ?>
    <section class="home">
        <div class="text">
            <div class="admin-card">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <h4 class="card-title ms-0 fw-bold mb-0">SEO</h4>
                            </div>
                            <div class="col-md-7">
                                <form method="get" action="seo.php" class="d-flex align-items-center justify-content-md-end">
                                    <label class="form-label mb-0 me-2 text-nowrap" for="page">Select Page :</label>
                                    <select class="form-select form-select-sm" style="max-width: 340px;" name="page" id="page" onchange="this.form.submit()">
                                        <?php foreach ($groups as $group => $items) {
                                            if (!$items) continue; ?>
                                            <optgroup label="<?php echo $group ?>">
                                                <?php foreach ($items as $key => $item) { ?>
                                                    <option value="<?php echo seo_e($key) ?>" <?php if ($key === $current) echo 'selected' ?>><?php echo seo_e($item[0]) ?></option>
                                                <?php } ?>
                                            </optgroup>
                                        <?php } ?>
                                    </select>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (isset($_GET["error"])) { ?>
                <div class="alert alert-danger text-center mt-2" role="alert"><?php echo seo_e($_GET["error"]) ?></div>
            <?php } else if (isset($_GET["success"])) { ?>
                <div class="alert alert-success text-center mt-2" role="alert"><?php echo seo_e($_GET["success"]) ?></div>
            <?php } ?>

            <div class="card custom-card-2 mt-3">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1"><?php echo seo_e($name) ?></h5>
                    <?php if ($is_common) { ?>
                        <p class="text-muted mb-3">These tags are added to every page. The default meta keywords and description are in <a href="settings.php#keywords">Settings</a>.</p>
                    <?php } else { ?>
                        <p class="text-muted mb-3"><a href="<?php echo seo_e(seo_url($path)) ?>" target="_blank"><?php echo seo_e(SEO_SITE . $path) ?></a><br>Every field is optional. An empty field uses the default shown in it.</p>
                    <?php } ?>

                    <form method="post" action="assets/functions/functions.php" id="seoForm">
                        <input type="hidden" name="update_seo" value="1">
                        <input type="hidden" name="page" value="<?php echo seo_e($current) ?>">

                        <?php if (!$is_common) { ?>
                            <div class="mb-3">
                                <label class="form-label" for="title">Meta Title : <small class="text-muted" data-count="title" data-best="60"></small></label>
                                <input type="text" class="form-control" name="title" id="title" value="<?php echo seo_e($seo['title']) ?>" placeholder="<?php echo seo_e($default_title) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="description">Meta Description : <small class="text-muted" data-count="description" data-best="160"></small></label>
                                <textarea class="form-control" name="description" id="description" rows="3" placeholder="<?php echo seo_e($default_description ?: $company['meta_desc']) ?>"><?php echo seo_e($seo['description']) ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="keywords">Meta Keywords :</label>
                                <input type="text" class="form-control" name="keywords" id="keywords" value="<?php echo seo_e($seo['keywords'] ?: $company['keywords']) ?>" placeholder="keyword one, keyword two">
                                <small class="text-muted">Starts with the keywords from Settings. Change them here to use different ones on this page only.</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="canonical">Canonical URL :</label>
                                <input type="text" class="form-control" name="canonical" id="canonical" value="<?php echo seo_e($seo['canonical'] ?: seo_url($path)) ?>">
                                <input type="hidden" name="canonical_default" value="<?php echo seo_e(seo_url($path)) ?>">
                                <small class="text-muted">This page's own URL is the default and is right for most pages. Change it only if another URL is the main version.</small>
                            </div>
                        <?php } ?>

                        <div class="mb-3">
                            <label class="form-label" for="header_tags">Header Meta Tags :</label>
                            <textarea class="form-control font-monospace" name="header_tags" id="header_tags" rows="7" spellcheck="false"><?php echo htmlspecialchars($seo['header_tags'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            <small class="text-muted">HTML placed inside &lt;head&gt;, such as verification tags, schema or tracking code.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="bottom_tags">Bottom Meta Tags :</label>
                            <textarea class="form-control font-monospace" name="bottom_tags" id="bottom_tags" rows="7" spellcheck="false"><?php echo htmlspecialchars($seo['bottom_tags'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            <small class="text-muted">HTML placed just before &lt;/body&gt;.</small>
                        </div>
                        <button type="submit" class="btn submit_btn btn-sm" style="background-color: #fbb13b;">UPDATE</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <?php include("assets/content/script.php"); ?>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js" integrity="sha384-JnbsSLBmv2/R0fUmF2XYIcAEMPHEAO51Gitn9IjL4l89uFTIgtLF1+jqIqqd9FSk" crossorigin="anonymous"></script>
    <script>
        changeNav("seo-nav");

        // Without Select2 (blocked or offline) the normal dropdown keeps working
        if ($.fn.select2) {
            $('#page').select2({ theme: 'bootstrap-5', width: '100%' }).on('select2:open', function () {
                document.querySelector('.select2-container--open .select2-search__field').focus();
            });
        }

        $('[data-count]').each(function () {
            const label = $(this), field = $('#' + label.data('count'));
            const show = () => label.text('(' + field.val().length + ' characters, best under ' + label.data('best') + ')');
            field.on('input', show);
            show();
        });

        // Hosting firewalls reject posted <script> tags, so the two HTML fields are sent base64-encoded
        $('#seoForm').on('submit', function () {
            const form = this;
            ['header_tags', 'bottom_tags'].forEach(function (name) {
                const bytes = new TextEncoder().encode(form.elements[name].value);
                let binary = '';
                bytes.forEach(b => binary += String.fromCharCode(b));
                $('<input type="hidden">').attr('name', name + '_b64').val(btoa(binary)).appendTo(form);
                form.elements[name].disabled = true;
            });
        });
        // Coming back with the browser's Back button must not leave the fields disabled
        window.addEventListener('pageshow', function () {
            $('#seoForm input[name$="_b64"]').remove();
            $('#header_tags, #bottom_tags').prop('disabled', false);
        });
    </script>
</body>

</html>
