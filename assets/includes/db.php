<?php
if (is_file(dirname(__DIR__, 2) . '/.env.local.php')) {
    require dirname(__DIR__, 2) . '/.env.local.php'; // local XAMPP only, see .claude/env.local.example.php
} else {
    $con = new mysqli("localhost", "u688626878_platinum", "WgO8t@1C", "u688626878_platinum");
}
?>