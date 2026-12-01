<?php
include 'db.php';
include 'auth.php';
wajib_login(['kasir', 'pemilik']);  

$id = $_GET['id'] ?? 0;


pg_query($conn, "BEGIN");
pg_query_params($conn, "DELETE FROM item_cucian WHERE detailID IN (SELECT detailID FROM detail_transaksi WHERE transaksiID = $1)", [$id]);
pg_query_params($conn, "DELETE FROM detail_transaksi WHERE transaksiID = $1", [$id]);
pg_query_params($conn, "DELETE FROM pembayaran WHERE transaksiID = $1", [$id]);
pg_query_params($conn, "DELETE FROM pickup_delivery WHERE transaksiID = $1", [$id]);
$res = pg_query_params($conn, "DELETE FROM transaksi WHERE transaksiID = $1", [$id]);
pg_query($conn, $res ? "COMMIT" : "ROLLBACK");

header("Location: transaksi.php");
exit;
?>