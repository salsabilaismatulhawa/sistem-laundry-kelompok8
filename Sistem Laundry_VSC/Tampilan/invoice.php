<?php
include 'db.php';

$id = $_GET['id'] ?? '';

if (!ctype_digit((string)$id)) {
    die("Nomor transaksi tidak valid.");
}

$sql = "
    SELECT
        t.transaksiID,
        t.tanggal_masuk,
        t.estimasi_selesai,
        t.status_transaksi,
        t.total_bayar,
        p.nama AS nama_pelanggan,
        o.nama AS nama_outlet,
        b.metode,
        b.status_bayar
    FROM transaksi t
    JOIN pelanggan p ON t.pelangganID = p.pelangganID
    JOIN outlet o ON t.outletID = o.outletID
    LEFT JOIN pembayaran b ON t.transaksiID = b.transaksiID
    WHERE t.transaksiID = $1
";

$result = pg_query_params($conn, $sql, [$id]);

if (!$result || pg_num_rows($result) === 0) {
    die("Data transaksi tidak ditemukan.");
}

$data = pg_fetch_assoc($result);

$metode = [
    'tunai' => 'Tunai',
    'transfer' => 'Transfer Bank',
    'qris' => 'QRIS'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice Laundry</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #e8f8ff;
    padding: 30px;
}
.invoice {
    max-width: 600px;
    margin: auto;
    background: white;
    border: 2px solid black;
    padding: 25px;
}
h2 {
    background: #00d9ff;
    padding: 15px;
    text-align: center;
}
.info {
    margin: 12px 0;
}
.status {
    font-weight: bold;
    color: #e6007e;
}
button, a {
    display: inline-block;
    padding: 10px 15px;
    background: #0057ff;
    color: white;
    border: none;
    text-decoration: none;
    margin-top: 15px;
    cursor: pointer;
}
@media print {
    button, a {
        display: none;
    }
}
</style>
</head>
<body>

<div class="invoice">
    <h2>INVOICE LAUNDRY</h2>

    <div class="info">
        <b>Nomor Transaksi:</b>
        <?= htmlspecialchars($data['transaksiid']) ?>
    </div>

    <div class="info">
        <b>Nama Pelanggan:</b>
        <?= htmlspecialchars($data['nama_pelanggan']) ?>
    </div>

    <div class="info">
        <b>Outlet:</b>
        <?= htmlspecialchars($data['nama_outlet']) ?>
    </div>

    <div class="info">
        <b>Tanggal Masuk:</b>
        <?= htmlspecialchars($data['tanggal_masuk']) ?>
    </div>

    <div class="info">
        <b>Estimasi Selesai:</b>
        <?= htmlspecialchars($data['estimasi_selesai']) ?>
    </div>

    <hr>

    <div class="info">
        <b>Total Pembayaran:</b>
        Rp <?= number_format((float)$data['total_bayar'], 0, ',', '.') ?>
    </div>

    <div class="info">
        <b>Metode Pembayaran:</b>
        <?= htmlspecialchars($metode[$data['metode']] ?? '-') ?>
    </div>

    <div class="info">
        <b>Status Pembayaran:</b>
        <span class="status">
            <?= htmlspecialchars($data['status_bayar'] ?? 'belum_lunas') ?>
        </span>
    </div>

    <button onclick="window.print()">Cetak Invoice</button>
    <a href="index.php">Kembali ke Beranda</a>
</div>

</body>
</html>