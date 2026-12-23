<?php
include("assets/includes/db.php");
require_once("assets/includes/sitemap.php");

$pages = [];
$problem = '';
try {
    $pages = sitemap_sync($con, sitemap_pages($con));
} catch (Throwable $e) {
    error_log('admin/sitemap.php: ' . $e->getMessage());
    $problem = 'The sitemap could not be read. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include("assets/css/style.php");
    ?>
    <title>Sitemap | Platinum Interiors LLC</title>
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
                                <h4 class="card-title ms-0 fw-bold mb-0">SITEMAP</h4>
                            </div>
                            <div class="col-md-7 text-md-end">
                                <?php foreach (['sitemap.xml', 'robots.txt', 'llms.txt'] as $file) { ?>
                                    <a href="../<?php echo $file ?>" target="_blank" class="btn btn-outline-dark btn-sm"><?php echo $file ?></a>
                                <?php } ?>
                                <form method="post" action="assets/functions/functions.php" class="d-inline">
                                    <button type="submit" name="reset_sitemap" value="1" class="btn btn-theme btn-sm" onclick="return confirm('Rebuild the sitemap and set the date of every page to today?');">Reset Sitemap</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($problem || isset($_GET["error"])) { ?>
                <div class="alert alert-danger text-center mt-2" role="alert"><?php echo seo_e($problem ?: $_GET["error"]) ?></div>
            <?php } else if (isset($_GET["success"])) { ?>
                <div class="alert alert-success text-center mt-2" role="alert"><?php echo seo_e($_GET["success"]) ?></div>
            <?php } ?>

            <div class="card custom-card-2 mt-3">
                <div class="card-body">
                    <p class="text-muted">The sitemap updates by itself when content is added, changed or deleted. Reset it only to start again with today's date on every page. Pages set to noindex, or with another page as their canonical URL, are left out.</p>
                    <table class="table table-bordered table-striped pt-3 datatable">
                        <thead>
                            <tr class="text-white" style="background-color: #000000;">
                                <th class="fit">Sl NO</th>
                                <th class="fit">Type</th>
                                <th>Page</th>
                                <th>URL</th>
                                <th class="fit">Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $slno = 0;
                            foreach ($pages as $page) { ?>
                                <tr>
                                    <td><?php echo ++$slno ?></td>
                                    <td><?php echo $page['group'] ?></td>
                                    <td><?php echo seo_e($page['title']) ?></td>
                                    <td class="text-break"><a href="<?php echo seo_e($page['url']) ?>" target="_blank"><?php echo seo_e($page['url']) ?></a></td>
                                    <td class="text-nowrap"><?php echo $page['lastmod'] ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
    <?php include("assets/content/script.php"); ?>
    <script>
        changeNav("sitemap-nav");
    </script>
</body>

</html>
