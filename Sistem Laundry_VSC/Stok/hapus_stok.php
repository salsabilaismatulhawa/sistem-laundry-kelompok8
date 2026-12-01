
<?php
include 'db.php';
include 'auth.php';
wajib_login([]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stok.php");
    exit;
}

$id = $_POST['stokID'] ?? '';

if (!ctype_digit((string) $id) || $id === '') {
    die("ID stok tidak valid.");
}

$res = pg_query_params(
    $conn,
    "DELETE FROM stok_barang WHERE stokID = $1",
    [$id]
);

if (!$res) {
    die("Gagal menghapus barang: " . pg_last_error($conn));
}

header("Location: stok.php");
exit;
?>
