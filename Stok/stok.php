
<?php
include 'db.php';
include 'auth.php';
wajib_login([]);

$outlet = pg_query($conn, "SELECT outletID, nama FROM outlet WHERE status_aktif = TRUE ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $sql = "INSERT INTO stok_barang
            (outletID, nama_barang, stok_barang, harga_barang, stok_minimum)
            VALUES ($1, $2, $3, $4, $5)";

    $res = pg_query_params($conn, $sql, [
        $_POST['outletID'],
        $_POST['nama_barang'],
        (int) $_POST['stok_barang'],
        (float) $_POST['harga_barang'],
        (int) $_POST['stok_minimum']
    ]);

    if (!$res) {
        $error = "Gagal menambah barang: " . pg_last_error($conn);
    } else {
        header("Location: stok.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stok'])) {
    $res = pg_query_params(
        $conn,
        "UPDATE stok_barang SET stok_barang = $1 WHERE stokID = $2",
        [(int) $_POST['stok_baru'], $_POST['stokID']]
    );

    if (!$res) {
        $error = "Gagal memperbarui stok: " . pg_last_error($conn);
    } else {
        header("Location: stok.php");
        exit;
    }
}

$result = pg_query($conn, "SELECT s.*, o.nama AS nama_outlet
                           FROM stok_barang s
                           JOIN outlet o ON s.outletID = o.outletID
                           ORDER BY s.stokID ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stok Barang Laundry</title>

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

        .btn-update {
            background: #ffe36e;
        }

        .btn-edit {
            background: #ffe36e;
        }

        .btn-hapus {
            background: #ff36a6;
        }

        .table-wrapper {
            overflow-x: auto;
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

        .status {
            font-weight: bold;
            white-space: nowrap;
        }

        .aman {
            color: #087a35;
        }

        .menipis {
            color: #bd6900;
        }

        .habis {
            color: #d00000;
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
    </style>
</head>

<body>

<?php include 'navbar.php'; ?>

<h2>Kelola Stok Barang & Bahan</h2>

<?php if (isset($error)): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="form-box">
    <strong>+ TAMBAH BARANG BARU</strong>

    <form method="POST">
        <select name="outletID" required>
            <option value="">Pilih Outlet</option>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>">
                    <?= htmlspecialchars($o['nama']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="text" name="nama_barang"
               placeholder="Nama Barang" required>

        <input type="number" name="stok_barang"
               placeholder="Stok Awal" min="0" required>

        <input type="number" name="stok_minimum"
               placeholder="Batas Minimum" min="0" required>

        <input type="number" name="harga_barang"
               placeholder="Harga Satuan (Rp)" min="0" required>

        <button type="submit" name="tambah" class="btn-tambah">
            + SIMPAN BARANG
        </button>
    </form>
</div>

<h2>Daftar Persediaan Barang</h2>

<div class="table-wrapper">
<table>
    <tr>
        <th>ID</th>
        <th>Outlet</th>
        <th>Nama Barang</th>
        <th>Harga Satuan</th>
        <th>Stok Minimum</th>
        <th>Stok Saat Ini</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>

    <?php while ($row = pg_fetch_assoc($result)):
        $stok = (int) $row['stok_barang'];
        $minimum = (int) $row['stok_minimum'];

        if ($stok <= 0) {
            $status = "Habis";
            $kelas = "habis";
        } elseif ($stok <= $minimum) {
            $status = "Perlu Restock!";
            $kelas = "menipis";
        } else {
            $status = "Aman";
            $kelas = "aman";
        }
    ?>
    <tr>
        <td><?= $row['stokid'] ?></td>
        <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
        <td>Rp <?= number_format($row['harga_barang'], 0, ',', '.') ?></td>
        <td><?= $row['stok_minimum'] ?></td>

        <td>
            <form method="POST" style="margin:0;">
                <input type="hidden" name="stokID"
                       value="<?= $row['stokid'] ?>">

                <input type="number" name="stok_baru"
                       value="<?= $row['stok_barang'] ?>"
                       min="0" required
                       style="width:75px; margin:0;">

                <button type="submit" name="update_stok"
                        class="btn-update">
                    UPDATE
                </button>
            </form>
        </td>

        <td class="status <?= $kelas ?>">
            <?= $status ?>
        </td>

        <td class="aksi">
            <a class="btn btn-edit"
               href="edit_stok.php?id=<?= $row['stokid'] ?>">
                EDIT
            </a>

            <form method="POST" action="hapus_stok.php"
                  style="display:inline;"
                  onsubmit="return confirm('Yakin ingin menghapus barang ini?')">

                <input type="hidden" name="stokID"
                       value="<?= $row['stokid'] ?>">

                <button type="submit" class="btn-hapus">
                    HAPUS
                </button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
</div>

</body>
</html>
