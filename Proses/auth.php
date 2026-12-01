<?php
session_start();

function wajib_login($role_boleh = []) {
    if (!isset($_SESSION['role'])) {
        header("Location: login.php");
        exit;
    }
    if ($_SESSION['role'] === 'pemilik') {
        return;
    }
    if (!in_array($_SESSION['role'], $role_boleh)) {
        die("Anda tidak punya akses ke halaman ini. <a href='logout.php'>Keluar</a>");
    }
}
?>