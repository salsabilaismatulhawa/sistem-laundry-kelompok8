
<?php
include 'db.php';
include 'auth.php';
wajib_login([]);

$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id) || $id === '') {
    die("ID stok tidak valid.");
}

if (isset($_POST['simpan'])) {
    $sql = "UPDATE stok_barang
            SET outletID = $1,
                nama_barang = $2,
                stok_barang = $3,
                harga_barang = $4,
                stok_minimum = $5
            WHERE stokID = $6";

    $res = pg_query_params($conn, $sql, [
        $_POST['outletID'],
        $_POST['nama_barang'],
        (int) $_POST['stok_barang'],
        (float) $_POST['harga_barang'],
        (int) $_POST['stok_minimum'],
        $id
    ]);

    if ($res) {
        header("Location: stok.php");
        exit;
    }

    $error = pg_last_error($conn);
}

$q = pg_query_params(
    $conn,
    "SELECT * FROM stok_barang WHERE stokID = $1",
    [$id]
);

$barang = pg_fetch_assoc($q);

if (!$barang) {
    die("Barang tidak ditemukan.");
}

$outlet = pg_query(
    $conn,
    "SELECT outletID, nama FROM outlet
     WHERE status_aktif = TRUE ORDER BY nama"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Stok Barang</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #073da8;
            padding: 25px;
        }

        .box {
            max-width: 550px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border: 4px solid #111;
            box-shadow: 8px 8px 0 #ff36a6;
        }

        h2 {
            font-weight: 900;
            text-transform: uppercase;
        }

        label {
            display: block;
            font-weight: bold;
            font-size: 13px;
            margin-top: 15px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 2px solid #111;
        }

        button, a {
            display: inline-block;
            padding: 12px 18px;
            margin-top: 20px;
            border: 2px solid #111;
            font-weight: bold;
            text-decoration: none;
            color: #111;
            cursor: pointer;
        }

        button {
            background: #08c7ed;
        }

        a {
            background: #ffe36e;
        }
    </style>
</head>

<body>

<div class="box">
    <h2>Edit Stok Barang</h2>

    <?php if (isset($error)): ?>
        <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Outlet</label>
        <select name="outletID" required>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>"
                    <?= $o['outletid'] == $barang['outletid'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($o['nama']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Nama Barang</label>
        <input type="text" name="nama_barang"
               value="<?= htmlspecialchars($barang['nama_barang']) ?>" required>

        <label>Jumlah Stok</label>
        <input type="number" name="stok_barang"
               value="<?= $barang['stok_barang'] ?>" min="0" required>

        <label>Harga Satuan (Rp)</label>
        <input type="number" name="harga_barang"
               value="<?= $barang['harga_barang'] ?>" min="0" required>

        <label>Stok Minimum</label>
        <input type="number" name="stok_minimum"
               value="<?= $barang['stok_minimum'] ?>" min="0" required>

        <button type="submit" name="simpan">
            SIMPAN PERUBAHAN
        </button>

        <a href="stok.php">KEMBALI</a>

    </form>
</div>

</body>
</html>
