<?php
include 'db.php';
include 'auth.php';
wajib_login(['kurir', 'kasir']);

$role = $_SESSION['role'];


if (isset($_POST['tambah']) && $role !== 'kurir') {
    pg_query_params($conn,
        "INSERT INTO pickup_delivery (transaksiID, kurirID, alamat_jemput, tanggal_jemput, waktu_jemput, status_pengantaran)
         VALUES ($1, $2, $3, $4, $5, 'menunggu_jemput')",
        [$_POST['transaksiID'], $_POST['kurirID'], $_POST['alamat_jemput'], $_POST['tanggal_jemput'], $_POST['waktu_jemput']]);
    header("Location: pengiriman.php");
    exit;
}


if (isset($_POST['ubah'])) {
    $sql_ubah = "UPDATE pickup_delivery
                 SET status_pengantaran = $1::varchar,
                     tanggal_antar = CASE WHEN $1::varchar IN ('diantar','selesai') THEN COALESCE(tanggal_antar, CURRENT_DATE) ELSE tanggal_antar END,
                     waktu_antar   = CASE WHEN $1::varchar IN ('diantar','selesai') THEN COALESCE(waktu_antar, CURRENT_TIME) ELSE waktu_antar END
                 WHERE pickupID = $2";
    $p = [$_POST['status_baru'], $_POST['pickupID']];
    if ($role === 'kurir') {         
        $sql_ubah .= " AND kurirID = $3";
        $p[] = $_SESSION['pegawaiid'];
    }
    pg_query_params($conn, $sql_ubah, $p);
    header("Location: pengiriman.php");
    exit;
}


$trx = pg_query($conn, "SELECT t.transaksiID, p.nama FROM transaksi t
                        JOIN pelanggan p ON t.pelangganID = p.pelangganID
                        WHERE t.status_transaksi <> 'dibatalkan' ORDER BY t.transaksiID DESC");
$kurir = pg_query($conn, "SELECT k.pegawaiID, pg.nama, k.area FROM kurir k
                          JOIN pegawai pg ON k.pegawaiID = pg.pegawaiID ORDER BY pg.nama");


$sql = "SELECT pd.pickupID, pd.transaksiID, pd.alamat_jemput, pd.tanggal_jemput, pd.waktu_jemput,
               pd.status_pengantaran, pd.tanggal_antar, pd.waktu_antar,
               p.nama AS nama_pelanggan, p.no_telepon, pg.nama AS nama_kurir
        FROM pickup_delivery pd
        JOIN transaksi t ON pd.transaksiID = t.transaksiID
        JOIN pelanggan p ON t.pelangganID = p.pelangganID
        JOIN pegawai pg ON pd.kurirID = pg.pegawaiID";
$params = [];
if ($role === 'kurir') {
    $sql .= " WHERE pd.kurirID = $1";
    $params[] = $_SESSION['pegawaiid'];
}
$sql .= " ORDER BY pd.pickupID DESC";
$result = pg_query_params($conn, $sql, $params);

$status_list = ['menunggu_jemput', 'dijemput', 'menunggu_antar', 'diantar', 'selesai'];
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengiriman</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 14px; }
        th { background-color: #f2f2f2; }
        .form-box { background: #f9f9f9; padding: 15px; border: 1px solid #ddd; margin-bottom: 20px; border-radius: 4px; }
        input, select { padding: 6px; margin-right: 8px; margin-bottom: 8px; }
        .btn { background-color: #28a745; color: white; border: none; padding: 6px 12px; border-radius: 3px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <h2>Status Pengiriman</h2>

    <?php if ($role !== 'kurir'): ?>
    <div class="form-box">
        <strong>+ Buat Tugas Jemput/Antar</strong><br><br>
        <form method="POST">
            <select name="transaksiID" required>
                <?php while ($t = pg_fetch_assoc($trx)): ?>
                    <option value="<?= $t['transaksiid'] ?>">#<?= $t['transaksiid'] ?> - <?= htmlspecialchars($t['nama']) ?></option>
                <?php endwhile; ?>
            </select>
            <select name="kurirID" required>
                <?php while ($k = pg_fetch_assoc($kurir)): ?>
                    <option value="<?= $k['pegawaiid'] ?>"><?= htmlspecialchars($k['nama']) ?> (<?= $k['area'] ?>)</option>
                <?php endwhile; ?>
            </select>
            <input type="text" name="alamat_jemput" placeholder="Alamat jemput" required>
            <input type="date" name="tanggal_jemput" value="<?= date('Y-m-d') ?>" required>
            <input type="time" name="waktu_jemput" value="09:00" required>
            <button type="submit" name="tambah" class="btn">Simpan</button>
        </form>
    </div>
    <?php endif; ?>

    <table>
        <tr>
            <th>ID</th><th>Transaksi</th><th>Pelanggan</th><th>No. Telepon</th><th>Alamat Jemput</th>
            <th>Jadwal Jemput</th><th>Jadwal Antar</th><th>Kurir</th><th>Status</th><th>Ubah</th>
        </tr>
        <?php if (pg_num_rows($result) == 0) echo "<tr><td colspan='10'>Belum ada tugas pengiriman.</td></tr>"; ?>
        <?php while ($row = pg_fetch_assoc($result)): ?>
        <tr>
            <td><?= $row['pickupid'] ?></td>
            <td>#<?= $row['transaksiid'] ?></td>
            <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
            <td><?= $row['no_telepon'] ?></td>
            <td><?= htmlspecialchars($row['alamat_jemput']) ?></td>
            <td><?= $row['tanggal_jemput'] ?> <?= substr($row['waktu_jemput'], 0, 5) ?></td>
            <td><?= $row['tanggal_antar'] ? $row['tanggal_antar'] . ' ' . substr($row['waktu_antar'], 0, 5) : '-' ?></td>
            <td><?= htmlspecialchars($row['nama_kurir']) ?></td>
            <td><?= str_replace('_', ' ', $row['status_pengantaran']) ?></td>
            <td>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="pickupID" value="<?= $row['pickupid'] ?>">
                    <select name="status_baru">
                        <?php foreach ($status_list as $st): ?>
                            <option value="<?= $st ?>" <?= $row['status_pengantaran'] === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="ubah" class="btn">Ubah</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>