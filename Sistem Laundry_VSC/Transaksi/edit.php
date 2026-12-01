<?php
include 'db.php';
include 'auth.php';
wajib_login(['kasir']);

$id = $_GET['id'] ?? 0;

$q_trx = pg_query_params($conn, "SELECT t.*, p.nama AS nama_pelanggan FROM transaksi t JOIN pelanggan p ON t.pelangganID = p.pelangganID WHERE t.transaksiID = $1", [$id]);
$trx = pg_fetch_assoc($q_trx);

if (!$trx) {
    die("Data transaksi tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status_transaksi = $_POST['status_transaksi'];
    $total_biaya      = (float) $trx['total_biaya'];
    $diskon           = min((float) $_POST['diskon'], $total_biaya);
    $total_bayar      = $total_biaya - $diskon;
    $tanggal_ambil    = ($status_transaksi === 'diambil') ? date('Y-m-d H:i:s') : null;

    $sql = "UPDATE transaksi
            SET status_transaksi = $1, diskon = $2, total_bayar = $3, tanggal_ambil = $4
            WHERE transaksiID = $5";
    $res = pg_query_params($conn, $sql, [$status_transaksi, $diskon, $total_bayar, $tanggal_ambil, $id]);

    if ($res) {
        header("Location: transaksi.php");
        exit;
    } else {
        $error = "Gagal update transaksi: " . pg_last_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Transaksi Laundry</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .btn-kembali { background: #6c757d; color: white; }
        .form-edit { max-width: 700px; margin: 0 auto; }
        .form-edit .btn { margin-top: 20px; padding: 12px 20px; font-size: 14px; }
        h2 { text-align: center; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <h2>Edit Transaksi #<?= $trx['transaksiid'] ?></h2>
    <?php if (isset($error)) echo "<p style='color:red; text-align:center;'>$error</p>"; ?>

    <form method="POST" class="form-edit">
        <label>Pelanggan</label>
        <input type="text" value="<?= htmlspecialchars($trx['nama_pelanggan']) ?>" disabled>

        <label>Total Biaya Awal (Rp)</label>
        <input type="text" value="Rp <?= number_format($trx['total_biaya'], 0, ',', '.') ?>" disabled>

        <label>Diskon (Rp)</label>
        <input type="number" name="diskon" min="0" max="<?= $trx['total_biaya'] ?>" value="<?= $trx['diskon'] ?>" required>

        <label>Status Transaksi</label>
        <select name="status_transaksi" required>
            <?php
            foreach (['diterima', 'diproses', 'selesai', 'diambil', 'dibatalkan'] as $st) {
                $selected = ($trx['status_transaksi'] === $st) ? 'selected' : '';
                echo "<option value='$st' $selected>" . ucfirst($st) . "</option>";
            }
            ?>
        </select>

        <button type="submit" class="btn btn-simpan">Update Transaksi</button>
        <a href="transaksi.php" class="btn btn-kembali">Batal</a>
    </form>
</body>
</html>