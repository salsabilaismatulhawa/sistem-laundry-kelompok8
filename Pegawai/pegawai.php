
<?php
include 'db.php';
include 'auth.php';
wajib_login([]);

$outlet = pg_query($conn, "SELECT outletID, nama FROM outlet WHERE status_aktif = TRUE ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $sql = "INSERT INTO pegawai (outletID, nama, alamat, no_hp, tanggal_masuk, gaji, posisi)
            VALUES ($1, $2, $3, $4, $5, $6, $7)";

    $res = pg_query_params($conn, $sql, [
        $_POST['outletID'],
        $_POST['nama'],
        $_POST['alamat'],
        $_POST['no_hp'],
        $_POST['tanggal_masuk'],
        (float) $_POST['gaji'],
        $_POST['posisi']
    ]);

    if (!$res) {
        $error = "Gagal menambah pegawai: " . pg_last_error($conn);
    } else {
        header("Location: pegawai.php");
        exit;
    }
}

$result = pg_query($conn, "SELECT pg.*, o.nama AS nama_outlet
                           FROM pegawai pg
                           JOIN outlet o ON pg.outletID = o.outletID
                           ORDER BY pg.pegawaiID DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Pegawai Laundry</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f4f7ff;
            color: #111;
        }

        h2 {
            font-size: 25px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .form-box {
            background: white;
            padding: 20px;
            border: 3px solid #111;
            box-shadow: 5px 5px 0 #08c7ed;
            margin-bottom: 25px;
        }

        .form-box strong {
            display: block;
            margin-bottom: 15px;
            font-size: 17px;
        }

        input, select {
            padding: 10px;
            margin: 5px 5px 5px 0;
            border: 2px solid #111;
            font-size: 13px;
        }

        button, .btn {
            display: inline-block;
            padding: 9px 13px;
            border: 2px solid #111;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            color: #111;
            font-size: 12px;
        }

        .btn-tambah {
            background: #08c7ed;
            box-shadow: 3px 3px 0 #111;
        }

        .btn-edit {
            background: #ffe36e;
        }

        .btn-hapus {
            background: #ff36a6;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
            background: white;
            border: 3px solid #111;
        }

        th, td {
            border: 1px solid #111;
            padding: 11px;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #08c7ed;
            font-weight: 900;
            text-transform: uppercase;
        }

        tr:nth-child(even) {
            background: #f0f7ff;
        }

        .error {
            background: #ffe1e1;
            border: 2px solid #d00000;
            color: #b00000;
            padding: 12px;
            margin-bottom: 15px;
        }

        .aksi {
            white-space: nowrap;
        }

        .table-wrapper {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<?php include 'navbar.php'; ?>

<h2>Kelola Data Pegawai</h2>

<?php if (isset($error)): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="form-box">
    <strong>+ TAMBAH PEGAWAI BARU</strong>

    <form method="POST">
        <input type="text" name="nama" placeholder="Nama Pegawai" required>

        <select name="outletID" required>
            <option value="">Pilih Outlet</option>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>">
                    <?= htmlspecialchars($o['nama']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="text" name="posisi" placeholder="Posisi" required>
        <input type="text" name="no_hp" placeholder="No. HP" minlength="10" required>
        <input type="text" name="alamat" placeholder="Alamat">
        <input type="date" name="tanggal_masuk" value="<?= date('Y-m-d') ?>" required>
        <input type="number" name="gaji" placeholder="Gaji (Rp)" min="0" required>

        <button type="submit" name="tambah" class="btn-tambah">
            + SIMPAN PEGAWAI
        </button>
    </form>
</div>

<h2>Daftar Pegawai</h2>

<div class="table-wrapper">
    <table>
        <tr>
            <th>ID</th>
            <th>Nama Pegawai</th>
            <th>Outlet</th>
            <th>Posisi</th>
            <th>No. HP</th>
            <th>Alamat</th>
            <th>Tanggal Masuk</th>
            <th>Gaji</th>
            <th>Aksi</th>
        </tr>

        <?php while ($row = pg_fetch_assoc($result)): ?>
        <tr>
            <td><?= $row['pegawaiid'] ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
            <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
            <td><?= htmlspecialchars($row['posisi']) ?></td>
            <td><?= htmlspecialchars($row['no_hp']) ?></td>
            <td><?= htmlspecialchars($row['alamat'] ?? '') ?></td>
            <td><?= $row['tanggal_masuk'] ?></td>
            <td>Rp <?= number_format($row['gaji'], 0, ',', '.') ?></td>

            <td class="aksi">
                <a class="btn btn-edit"
                   href="edit_pegawai.php?id=<?= $row['pegawaiid'] ?>">
                    EDIT
                </a>

                <a class="btn btn-hapus"
                   href="hapus_pegawai.php?id=<?= $row['pegawaiid'] ?>"
                   onclick="return confirm('Yakin ingin menghapus pegawai ini?')">
                    HAPUS
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>
