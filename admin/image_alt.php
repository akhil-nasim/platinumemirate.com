<?php
include("assets/includes/db.php");
require_once("assets/includes/seo.php");
seo_install($con);
$saved = seo_saved_alts($con);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include("assets/css/style.php");
    ?>
    <title>Image Alt | Platinum Interiors LLC</title>
</head>

<body>

    <?php include("assets/content/navbar.php") ?>
    <section class="home">
        <div class="text">
            <div class="admin-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title ms-0 fw-bold mb-0">IMAGE ALT</h4>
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
                    <p class="text-muted">Alt text for the fixed images on the website. It is optional: an empty field uses the default shown in it.
                        For projects, services, blogs, testimonials, clients and team, use the Alt field beside each image on its own edit page.</p>
                    <form method="post" action="assets/functions/functions.php">
                        <?php
                        $group = '';
                        foreach (seo_fixed_images() as $key => list($page, $name, $file, $default)) {
                            if ($page !== $group) {
                                $group = $page;
                                echo '<h6 class="fw-bold mt-4 mb-3">' . seo_e($page) . '</h6>';
                            }
                            $src = '../assets/img/' . implode('/', array_map('rawurlencode', explode('/', $file)));
                        ?>
                            <div class="row align-items-center mb-3">
                                <div class="col-4 col-md-2">
                                    <img src="<?php echo $src ?>" alt="" loading="lazy" style="width: 100%; height: 64px; object-fit: contain; background: #d9d9d9; border-radius: 6px;">
                                </div>
                                <div class="col-8 col-md-10">
                                    <label class="form-label" for="<?php echo $key ?>"><?php echo seo_e($name) ?> :</label>
                                    <input type="text" class="form-control form-control-sm" name="alt[<?php echo $key ?>]" id="<?php echo $key ?>" value="<?php echo seo_e($saved[$key] ?? '') ?>" placeholder="<?php echo seo_e($default) ?>">
                                </div>
                            </div>
                        <?php } ?>
                        <button type="submit" class="btn submit_btn btn-sm mt-3" name="update_image_alt" value="1" style="background-color: #fbb13b;">UPDATE</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <?php include("assets/content/script.php"); ?>
    <script>
        changeNav("image-alt-nav");
    </script>
</body>

</html>
