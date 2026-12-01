<?php
include 'db.php';
include 'auth.php';

wajib_login(['kasir']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pembayaran.php");
    exit;
}

$pembayaranID = $_POST['pembayaranID'] ?? '';

if (!ctype_digit((string)$pembayaranID)) {
    die("ID pembayaran tidak valid.");
}

$sql = "
    UPDATE pembayaran
    SET status_bayar = 'lunas'
    WHERE pembayaranID = $1
";

$result = pg_query_params($conn, $sql, [$pembayaranID]);

if (!$result) {
    die("Gagal mengonfirmasi pembayaran: " . pg_last_error($conn));
}

if (pg_affected_rows($result) === 0) {
    die("Data pembayaran tidak ditemukan.");
}

header("Location: pembayaran.php");
exit;
?>