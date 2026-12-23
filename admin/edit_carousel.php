<?php
include("assets/includes/db.php");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <?php
    include("assets/css/style.php");
    ?>

    <title>Edit Carousel | Platinum Interiors LLC</title>
    <style>
        #cImage,
        #vImage,
        .image-div {
            padding: 10px 27px;
            border: 1px dashed;
        }

        .image-div img {
            height: 75px;
            width: 100px;
            border-radius: 6px;
            object-fit: cover;
        }
    </style>
</head>

<body>
    <?php include("assets/content/navbar.php") ?>
    <section class="home">
        <div class="text">
            <div class="admin-card mt-4">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-11">
                                <h4 class="card-title ms-0 fw-bold mt-2">EDIT CAROUSEL</h4>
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

            <?php
            $id = $_POST["id"];
            $sql = "select * from tbl_carousels where id='$id'";
            $run = mysqli_query($con, $sql);
            $row = mysqli_fetch_array($run);

            $img = $row["img"];
            $img_alt = $row["img_alt"];
            $device = $row["device"];
            $title = $row["title"];
            $description = $row["description"];
            ?>

            <form method="post" action="assets/functions/functions.php" enctype="multipart/form-data">
                <div class="card custom-card-2 mt-2">
                    <div class="card-body p-4 data-table">
                        <div class="row">
                            <div class="mb-3 col-12">
                                <label class="form-label" for="title">Title:</label>
                                <input type="text" class="form-control" name="title" placeholder="Title" id="title"
                                    value="<?php echo $title ?>" required>
                            </div>
                            <div class="mb-3 col-12">
                                <label class="form-label" for="description">Description:</label>
                                <textarea type="text" class="form-control" name="description" placeholder="Description"
                                    id="description" required><?php echo $description ?></textarea>
                            </div>
                            <div class="mb-3 col-12 col-md-12">
                                <label class="form-label" for="image">Image:</label>
                                <input type="file" class="form-control form-control-sm" name="img" id="image"
                                    accept="image/png, image/gif, image/jpeg, image/webp">


                                <div id="cImage" class="altImg mt-3">
                                    <div class="row">
                                        <div class="col-12 text-end">
                                            <button class="btn btn-sm btn-danger br-0" style="border-radius:0px"
                                                type="button" onclick="removeImage(this,'image')">Remove</button>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <img src="../assets/img/carousels/<?php echo $id ?>/<?php echo $img ?>"
                                                width="50" class="float-end">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="image">Alt :</label>
                                            <input type="text" class="form-control form-control-sm"
                                                value="<?php echo htmlspecialchars((string) $img_alt, ENT_QUOTES, 'UTF-8', false) ?>" name='alt'>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="col-md-12" id="home_content">
                                <div class="row">
                                    <div class="mb-3 col-md-12">
                                        <label class="form-label" for="device">Device :</label>
                                        <select class="form-control" id="device" name="device" required>
                                            <option value="">Select Device</option>
                                            <option value="desktop">Desktop</option>
                                            <option value="mobile">Mobile</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="id" value="<?php echo $id ?>">
                        <input type="hidden" name="old_img" value="<?php echo $img ?>">
                        <button type="submit" class="btn btn-success float-end w-100" id="submit" name="update_carousel"
                            style="background-color:#fbb13b; border:none;">SUBMIT</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
    <?php include("assets/content/script.php"); ?>
    <script>
        function removeImage(button, input) {

            $(button).parents('.altImg').addClass('d-none')
            $(button).parents('.altImg').find('input').val('')
            $('#' + input).val('')

        }

        changeNav("categories-nav");
        $("#device").val('<?php echo $device ?>');

        $('#image').on('change', function () {
            var file = this.files[0];

            if (file) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#cImage').find('img').attr('src', e.target.result);
                    $('#cImage').removeClass('d-none');
                }

                reader.readAsDataURL(file);
            } else {
                $('#cImage').addClass('d-none');
            }
        });
    </script>
</body>

</html>