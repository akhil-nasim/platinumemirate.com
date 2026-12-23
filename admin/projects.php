<?php
require_once 'assets/includes/db.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <?php
    include("assets/css/style.php");
    ?>

    <title>Projects | Platinum Interiors LLC</title>
</head>

<body>

    <?php include("assets/content/navbar.php") ?>
    <section class="home">
        <div class="text">
            <div class="admin-card">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-lg-10">
                                <h4 class="card-title ms-0 fw-bold mb-0">PROJECTS</h4>
                            </div>
                            <div class="col-lg-2 text-end">
                                <a href="add_project.php" class="btn dashboard-btn me-auto btn-theme">ADD PROJECTS</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            if (isset($_GET["error"])) {
            ?>
                <div class="alert alert-danger text-center mt-2" role="alert">
                    <?php
                    $error = $_GET["error"];
                    echo $error;
                    ?>
                </div>

            <?php
            } else if (isset($_GET["success"])) {
            ?>
                <div class="alert alert-success text-center mt-2" role="alert">
                    <?php
                    $error = $_GET["success"];
                    echo $error;
                    ?>
                </div>
            <?php } ?>
            <div class="card custom-card-2 mt-3">
                <div class="card-body">
                    <table class="table table-bordered table-striped pt-3 datatable">
                        <thead>
                            <tr class="text-white" style="background-color: #000000;">
                                <th class="fit">Sl NO</th>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "select * from tbl_projects order by id DESC";
                            $result = mysqli_query($con, $query);
                            $slno = 0;
                            while ($row = mysqli_fetch_assoc($result)) {
                                $id = $row["id"];
                                $title = $row["title"];
                                $category = $row["category"];
                                $img = $row["cover_img"];
                                $category_sql = "select * from tbl_categories where id=$category";
                                $category_result = mysqli_query($con, $category_sql);
                                $category_row = mysqli_fetch_assoc($category_result);
                                $category_name = $category_row["title"];
                                $slno++;
                            ?>
                                <tr>
                                    <td class="fit"><?php echo $slno ?></td>
                                    <td><img src="../assets/img/projects/<?php echo $id ?>/<?php echo $img?>" width="70"></td>
                                    <td><?php echo $title ?></td>
                                    <td><?php echo $category_name ?></td>
                                    <td>
                                        <div class="d-flex">
                                            <form method="post" action="edit_project.php" class="me-1">
                                                <input type="hidden" name="id" value="<?php echo $id ?>">
                                                <button type="submit" name="update_project" class="btn btn-primary btn-sm" onclick="return confirm('Are you sure to update?');">Update</button>
                                            </form>
                                            <a href="seo.php?page=project:<?php echo $id ?>" class="btn btn-secondary btn-sm me-1">SEO</a>
                                            <form method="post" action="assets/functions/functions.php">
                                                <input type="hidden" name="id" value="<?php echo $id ?>">
                                                <button type="submit" name="delete_project" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure to delete?');" style="background-color: #ac0404; border: 0;">Delete</button>
                                            </form>
                                        </div>
                                    </td>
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
        changeNav("projects-nav");
    </script>
</body>

</html>