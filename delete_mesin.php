
<?php
include 'db.php';
include 'auth.php';
wajib_login(['pemilik']);

$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    die("ID mesin tidak valid.");
}

$res = pg_query_params(
    $conn,
    "DELETE FROM mesin WHERE mesinid = $1",
    [$id]
);

if ($res) {
    header("Location: mesin.php");
    exit;
}

die("Gagal menghapus data mesin: " . pg_last_error($conn));
