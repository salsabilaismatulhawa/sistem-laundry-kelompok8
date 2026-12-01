<?php
include 'db.php';
include 'auth.php';

wajib_login(['kasir']);

$pegawaiID = (int)($_SESSION['pegawaiid'] ?? 0);
$adalahPemilik = ($_SESSION['role'] === 'pemilik');
$pesan = '';
$jenisPesan = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    
    if ($aksi === 'tambah') {

        $transaksiID = (int)($_POST['transaksiID'] ?? 0);
        $metode = $_POST['metode'] ?? '';

        
        if ($adalahPemilik) {
            $pegawaiID = (int)($_POST['kasirID'] ?? 0);
        }

        if ($transaksiID <= 0 || $pegawaiID <= 0 || !in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
            $pesan = 'Data pembayaran tidak valid.';
            $jenisPesan = 'error';
        } else {

            $q_transaksi = pg_query_params(
                $conn,
                "SELECT total_bayar FROM transaksi WHERE transaksiID = $1",
                [$transaksiID]
            );

            if (!$q_transaksi || pg_num_rows($q_transaksi) === 0) {
                $pesan = 'Transaksi tidak ditemukan.';
                $jenisPesan = 'error';
            } else {

                $cek = pg_query_params(
                    $conn,
                    "SELECT pembayaranID FROM pembayaran WHERE transaksiID = $1",
                    [$transaksiID]
                );

                if (!$cek) {
                    $pesan = pg_last_error($conn);
                    $jenisPesan = 'error';
                } elseif (pg_num_rows($cek) > 0) {
                    $pesan = 'Transaksi tersebut sudah memiliki data pembayaran.';
                    $jenisPesan = 'error';
                } else {

                    $jumlah = (float)pg_fetch_result($q_transaksi, 0, 'total_bayar');

                    $q_id = pg_query(
                        $conn,
                        "SELECT COALESCE(MAX(pembayaranID), 0) + 1 AS id_baru FROM pembayaran"
                    );

                    if (!$q_id) {
                        $pesan = pg_last_error($conn);
                        $jenisPesan = 'error';
                    } else {

                        $pembayaranID = (int)pg_fetch_result($q_id, 0, 'id_baru');

                        $insert = pg_query_params(
                            $conn,
                            "INSERT INTO pembayaran
                             (pembayaranID, transaksiID, kasirID, tanggal, metode, jumlah, status_bayar)
                             VALUES ($1, $2, $3, CURRENT_TIMESTAMP, $4, $5, 'belum_lunas')",
                            [$pembayaranID, $transaksiID, $pegawaiID, $metode, $jumlah]
                        );

                        if ($insert) {
                            $pesan = 'Pembayaran berhasil ditambahkan.';
                            $jenisPesan = 'success';
                        } else {
                            $pesan = pg_last_error($conn);
                            $jenisPesan = 'error';
                        }
                    }
                }
            }
        }
    }

    
    elseif ($aksi === 'edit') {

        $pembayaranID = (int)($_POST['pembayaranID'] ?? 0);
        $metode = $_POST['metode'] ?? '';
        $jumlah = (float)($_POST['jumlah'] ?? 0);

        if (
            $pembayaranID <= 0 ||
            !in_array($metode, ['tunai', 'transfer', 'qris', 'tempo'], true) ||
            $jumlah <= 0
        ) {
            $pesan = 'Data edit pembayaran tidak valid.';
            $jenisPesan = 'error';
        } else {

            $update = pg_query_params(
                $conn,
                "UPDATE pembayaran SET metode = $1, jumlah = $2 WHERE pembayaranID = $3",
                [$metode, $jumlah, $pembayaranID]
            );

            if ($update && pg_affected_rows($update) > 0) {
                $pesan = 'Data pembayaran berhasil diperbarui.';
                $jenisPesan = 'success';
            } else {
                $pesan = $update ? 'Data pembayaran tidak ditemukan.' : pg_last_error($conn);
                $jenisPesan = 'error';
            }
        }
    }

    
    elseif ($aksi === 'hapus') {

        $pembayaranID = (int)($_POST['pembayaranID'] ?? 0);

        $hapus = pg_query_params(
            $conn,
            "DELETE FROM pembayaran WHERE pembayaranID = $1",
            [$pembayaranID]
        );

        if ($hapus && pg_affected_rows($hapus) > 0) {
            $pesan = 'Data pembayaran berhasil dihapus.';
            $jenisPesan = 'success';
        } else {
            $pesan = $hapus ? 'Data pembayaran tidak ditemukan.' : pg_last_error($conn);
            $jenisPesan = 'error';
        }
    }

    
    elseif ($aksi === 'konfirmasi') {

        $pembayaranID = (int)($_POST['pembayaranID'] ?? 0);

        $update = pg_query_params(
            $conn,
            "UPDATE pembayaran
             SET status_bayar = 'lunas'
             WHERE pembayaranID = $1
             AND status_bayar <> 'lunas'",
            [$pembayaranID]
        );

        if ($update && pg_affected_rows($update) > 0) {
            $pesan = 'Pembayaran berhasil dikonfirmasi lunas.';
            $jenisPesan = 'success';
        } else {
            $pesan = $update ? 'Pembayaran sudah lunas atau tidak ditemukan.' : pg_last_error($conn);
            $jenisPesan = 'error';
        }
    }

    header(
        "Location: pembayaran.php?pesan=" . urlencode($pesan) .
        "&jenis=" . urlencode($jenisPesan)
    );
    exit;
}


if (isset($_GET['pesan'])) {
    $pesan = $_GET['pesan'];
    $jenisPesan = $_GET['jenis'] ?? 'success';
}


$transaksi = pg_query($conn, "
    SELECT t.transaksiID, p.nama AS nama_pelanggan, t.total_bayar
    FROM transaksi t
    JOIN pelanggan p ON t.pelangganID = p.pelangganID
    WHERE NOT EXISTS (
        SELECT 1 FROM pembayaran b WHERE b.transaksiID = t.transaksiID
    )
    ORDER BY t.transaksiID DESC
");
if (!$transaksi) {
    die(pg_last_error($conn));
}


$daftarKasir = pg_query($conn, "
    SELECT k.pegawaiID, p.nama
    FROM kasir k
    JOIN pegawai p ON k.pegawaiID = p.pegawaiID
    ORDER BY p.nama
");


$result = pg_query($conn, "
    SELECT
        b.pembayaranID,
        b.transaksiID,
        p.nama AS nama_pelanggan,
        b.tanggal,
        b.metode,
        b.jumlah,
        b.status_bayar,
        pg.nama AS nama_kasir
    FROM pembayaran b
    JOIN transaksi t ON b.transaksiID = t.transaksiID
    JOIN pelanggan p ON t.pelangganID = p.pelangganID
    JOIN pegawai pg ON b.kasirID = pg.pegawaiID
    ORDER BY b.tanggal DESC
");
if (!$result) {
    die(pg_last_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Pembayaran</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #e8f8ff;
    padding: 25px;
}

h2 {
    background: #00d9ff;
    padding: 15px;
}

h3 {
    margin-top: 25px;
}

.form-box {
    background: white;
    border: 2px solid black;
    padding: 20px;
    margin-bottom: 25px;
}

input, select {
    padding: 9px;
    margin: 5px 0 12px;
    border: 1px solid black;
    width: 100%;
    box-sizing: border-box;
}

button {
    background: #0057ff;
    color: white;
    padding: 8px 12px;
    border: none;
    cursor: pointer;
    margin: 2px;
}

button:hover {
    opacity: 0.8;
}

.btn-hapus {
    background: #e6004c;
}

.btn-edit {
    background: #ff9900;
    color: black;
}

.btn-lunas {
    background: #008b50;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th, td {
    border: 2px solid black;
    padding: 10px;
    text-align: left;
    vertical-align: top;
}

th {
    background: #ff4fa3;
}

.status-lunas {
    color: green;
    font-weight: bold;
}

.status-belum {
    color: red;
    font-weight: bold;
}

.notifikasi {
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid black;
    background: #d9ffe9;
}

.notifikasi.error {
    background: #ffdede;
}

.aksi {
    min-width: 330px;
}

.edit-form {
    display: flex;
    gap: 6px;
    align-items: center;
    margin: 0;
}

.edit-form select {
    width: 120px;
    margin: 0;
}

.edit-form input[type=number] {
    width: 110px;
    margin: 0;
}

.aksi-tombol {
    display: flex;
    gap: 6px;
    margin-top: 8px;
}

.aksi-tombol form {
    margin: 0;
}

.aksi button {
    margin: 0;
    white-space: nowrap;
}
</style>
</head>

<body>

<?php include 'navbar.php'; ?>

<h2>DATA PEMBAYARAN</h2>

<?php if ($pesan !== ''): ?>
<div class="notifikasi <?= $jenisPesan === 'error' ? 'error' : '' ?>">
    <?= htmlspecialchars($pesan) ?>
</div>
<?php endif; ?>


<!-- FORM TAMBAH PEMBAYARAN -->
<div class="form-box">

<h3>Tambah Pembayaran</h3>

<form method="POST" action="pembayaran.php">

    <input type="hidden" name="aksi" value="tambah">

    <label>Transaksi</label>
    <select name="transaksiID" required>
        <option value="">-- Pilih Transaksi --</option>
        <?php while ($t = pg_fetch_assoc($transaksi)): ?>
        <option value="<?= htmlspecialchars($t['transaksiid']) ?>">
            Transaksi #<?= htmlspecialchars($t['transaksiid']) ?>
            - <?= htmlspecialchars($t['nama_pelanggan']) ?>
            - Rp <?= number_format((float)$t['total_bayar'], 0, ',', '.') ?>
        </option>
        <?php endwhile; ?>
    </select>

    <label>Metode Pembayaran</label>
    <select name="metode" required>
        <option value="">-- Pilih Metode --</option>
        <option value="tunai">Tunai</option>
        <option value="transfer">Transfer Bank</option>
        <option value="qris">QRIS</option>
    </select>

    <?php if ($adalahPemilik): ?>
    <label>Dicatat oleh kasir</label>
    <select name="kasirID" required>
        <option value="">-- Pilih Kasir --</option>
        <?php while ($k = pg_fetch_assoc($daftarKasir)): ?>
        <option value="<?= htmlspecialchars($k['pegawaiid']) ?>"><?= htmlspecialchars($k['nama']) ?></option>
        <?php endwhile; ?>
    </select>
    <?php endif; ?>

    <button type="submit">Tambah Pembayaran</button>

</form>
</div>


<!-- TABEL PEMBAYARAN -->
<h3>Daftar Pembayaran</h3>

<table>

<thead>
<tr>
    <th>ID Pembayaran</th>
    <th>ID Transaksi</th>
    <th>Pelanggan</th>
    <th>Tanggal</th>
    <th>Metode</th>
    <th>Jumlah</th>
    <th>Status</th>
    <th>Kasir</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>

<?php while ($b = pg_fetch_assoc($result)): ?>

<tr>

    <td><?= htmlspecialchars($b['pembayaranid']) ?></td>
    <td><?= htmlspecialchars($b['transaksiid']) ?></td>
    <td><?= htmlspecialchars($b['nama_pelanggan']) ?></td>
    <td><?= htmlspecialchars($b['tanggal']) ?></td>
    <td><?= htmlspecialchars($b['metode']) ?></td>
    <td>Rp <?= number_format((float)$b['jumlah'], 0, ',', '.') ?></td>

    <td>
        <?php if ($b['status_bayar'] === 'lunas'): ?>
            <span class="status-lunas">Lunas</span>
        <?php else: ?>
            <span class="status-belum">Belum Lunas</span>
        <?php endif; ?>
    </td>

    <td><?= htmlspecialchars($b['nama_kasir']) ?></td>

    <td class="aksi">

        <!-- FORM EDIT -->
        <form method="POST" action="pembayaran.php" class="edit-form">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="pembayaranID"
                   value="<?= htmlspecialchars($b['pembayaranid']) ?>">

            <select name="metode" required>
                <?php foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS', 'tempo' => 'Tempo'] as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $b['metode'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>

            <input type="number" name="jumlah"
                   value="<?= htmlspecialchars($b['jumlah']) ?>"
                   min="1" step="0.01" required>

            <button type="submit" class="btn-edit">Simpan Edit</button>
        </form>

        <div class="aksi-tombol">
            <?php if ($b['status_bayar'] !== 'lunas'): ?>
            <form method="POST" action="pembayaran.php"
                  onsubmit="return confirm('Konfirmasi pembayaran ini sebagai lunas?')">
                <input type="hidden" name="aksi" value="konfirmasi">
                <input type="hidden" name="pembayaranID"
                       value="<?= htmlspecialchars($b['pembayaranid']) ?>">
                <button type="submit" class="btn-lunas">Konfirmasi Lunas</button>
            </form>
            <?php endif; ?>

            <form method="POST" action="pembayaran.php"
                  onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?')">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="pembayaranID"
                       value="<?= htmlspecialchars($b['pembayaranid']) ?>">
                <button type="submit" class="btn-hapus">Hapus</button>
            </form>
        </div>

    </td>

</tr>

<?php endwhile; ?>

</tbody>
</table>

</body>
</html>