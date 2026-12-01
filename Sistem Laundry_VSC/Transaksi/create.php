<?php
include 'db.php';
include 'auth.php';
wajib_login(['kasir']);

$pelanggan = pg_query($conn, "SELECT pelangganID, nama, tipe_pelanggan FROM pelanggan WHERE status_aktif = TRUE ORDER BY nama");
$kasir     = pg_query($conn, "SELECT k.pegawaiID, p.nama FROM kasir k JOIN pegawai p ON k.pegawaiID = p.pegawaiID ORDER BY p.nama");
$outlet    = pg_query($conn, "SELECT outletID, nama FROM outlet WHERE status_aktif = TRUE ORDER BY nama");
$paket     = pg_query($conn, "SELECT paketID, nama_paket, harga FROM paket_layanan ORDER BY nama_paket");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelangganID      = $_POST['pelangganID'];
    $kasirID          = $_POST['kasirID'];
    $outletID         = $_POST['outletID'];
    $paketID          = $_POST['paketID'];
    $jumlah           = (int) $_POST['jumlah'];
    $berat            = !empty($_POST['berat']) ? (float) $_POST['berat'] : null;
    $tanggal_masuk    = str_replace('T', ' ', $_POST['tanggal_masuk']) . ':00';
    $estimasi_selesai = str_replace('T', ' ', $_POST['estimasi_selesai']) . ':00';
    $status_transaksi = $_POST['status_transaksi'];
    $diskon           = (float) $_POST['diskon'];
    $catatan          = $_POST['catatan'];

    $q_harga = pg_query_params($conn, "SELECT harga FROM paket_layanan WHERE paketID = $1", [$paketID]);
    $harga_satuan = (float) pg_fetch_result($q_harga, 0, 'harga');

    $pengali     = ($berat !== null && $berat > 0) ? $berat : $jumlah;
    $subtotal    = $harga_satuan * $pengali;
    $total_biaya = $subtotal;
    if ($diskon > $total_biaya) $diskon = $total_biaya;   
    $total_bayar = $total_biaya - $diskon;

    $sql_trx = "INSERT INTO transaksi (pelangganID, kasirID, outletID, tanggal_masuk, estimasi_selesai, status_transaksi, total_biaya, diskon, total_bayar)
                VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9) RETURNING transaksiID";
    $res_trx = pg_query_params($conn, $sql_trx, [
        $pelangganID, $kasirID, $outletID, $tanggal_masuk, $estimasi_selesai,
        $status_transaksi, $total_biaya, $diskon, $total_bayar
    ]);

    if ($res_trx) {
        $new_id = pg_fetch_result($res_trx, 0, 'transaksiid');

        
        $sql_det = "INSERT INTO detail_transaksi (transaksiID, paketID, jumlah, berat, subtotal, catatan)
                    VALUES ($1, $2, $3, $4, $5, $6)";
        pg_query_params($conn, $sql_det, [$new_id, $paketID, $jumlah, $berat, $subtotal, $catatan]);

        header("Location: transaksi.php");
        exit;
    } else {
        $error = "Gagal menambah transaksi: " . pg_last_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Transaksi Laundry</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .btn-kembali { background: #6c757d; color: white; }
        .form-tambah { max-width: 700px; margin: 0 auto; }
        .form-tambah .btn { margin-top: 20px; padding: 12px 20px; font-size: 14px; }
        h2 { text-align: center; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <h2>+ Tambah Transaksi Laundry</h2>
    <?php if (isset($error)) echo "<p style='color:red; text-align:center;'>$error</p>"; ?>

    <form method="POST" class="form-tambah">
        <label>Pelanggan</label>
        <select name="pelangganID" required>
            <?php while ($p = pg_fetch_assoc($pelanggan)): ?>
                <option value="<?= $p['pelangganid'] ?>"><?= htmlspecialchars($p['nama']) ?> (<?= $p['tipe_pelanggan'] ?>)</option>
            <?php endwhile; ?>
        </select>

        <label>Outlet</label>
        <select name="outletID" required>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>"><?= htmlspecialchars($o['nama']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Kasir</label>
        <select name="kasirID" required>
            <?php while ($k = pg_fetch_assoc($kasir)): ?>
                <option value="<?= $k['pegawaiid'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Paket Layanan</label>
        <select name="paketID" required>
            <?php while ($pl = pg_fetch_assoc($paket)): ?>
                <option value="<?= $pl['paketid'] ?>"><?= htmlspecialchars($pl['nama_paket']) ?> - Rp <?= number_format($pl['harga'], 0, ',', '.') ?></option>
            <?php endwhile; ?>
        </select>

        <label>Jumlah Item (pcs/pasang)</label>
        <input type="number" name="jumlah" min="1" value="1" required>

        <label>Berat (kg), kosongkan jika layanan bukan per kg</label>
        <input type="number" step="0.1" name="berat" placeholder="Contoh: 3.5">

        <label>Tanggal Masuk</label>
        <input type="datetime-local" name="tanggal_masuk" value="<?= date('Y-m-d\TH:i') ?>" required>

        <label>Estimasi Selesai</label>
        <input type="datetime-local" name="estimasi_selesai" value="<?= date('Y-m-d\TH:i', strtotime('+2 days')) ?>" required>

        <label>Status Transaksi</label>
        <select name="status_transaksi" required>
            <option value="diterima">Diterima</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
            <option value="diambil">Diambil</option>
        </select>

        <label>Diskon (Rp)</label>
        <input type="number" name="diskon" min="0" value="0" required>

        <label>Catatan Detail</label>
        <textarea name="catatan" rows="2" placeholder="Opsional"></textarea>

        <button type="submit" class="btn btn-simpan">Simpan Transaksi</button>
        <a href="transaksi.php" class="btn btn-kembali">Batal</a>
    </form>
</body>
</html>