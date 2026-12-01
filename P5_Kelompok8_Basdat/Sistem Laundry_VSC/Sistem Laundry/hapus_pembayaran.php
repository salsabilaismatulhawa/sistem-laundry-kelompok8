
<?php
include 'db.php';
include 'auth.php';
wajib_login(['kasir']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pembayaran.php");
    exit;
}

$id = $_POST['pembayaranID'] ?? '';

if (!ctype_digit((string) $id) || $id === '') {
    die("ID pembayaran tidak valid.");
}

$res = pg_query_params(
    $conn,
    "DELETE FROM pembayaran WHERE pembayaranID = $1",
    [$id]
);

if (!$res) {
    die("Gagal menghapus pembayaran: " . pg_last_error($conn));
}

header("Location: pembayaran.php");
exit;
?>
