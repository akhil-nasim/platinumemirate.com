<?php
session_start();
// $con = new mysqli("localhost", "root","","platinum");
if (is_file(dirname(__DIR__, 3) . '/.env.local.php')) {
    require dirname(__DIR__, 3) . '/.env.local.php'; // local XAMPP only, see .claude/env.local.example.php
} else {
    $con = new mysqli("localhost", "u688626878_platinum", "WgO8t@1C", "u688626878_platinum");
}
if (!isset($_SESSION["habrix_admin_loggedin"]) && strpos($_SERVER['SCRIPT_FILENAME'], '/admin/') !== false && !in_array(basename($_SERVER['SCRIPT_FILENAME']), array('login.php', 'functions.php'), true)) { header("Location: login.php"); exit; } // SECURITY-FIX 2026-11-07

?>
