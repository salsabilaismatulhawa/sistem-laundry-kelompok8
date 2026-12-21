
<?php
include 'db.php';
include 'auth.php';
wajib_login(['pemilik']);

$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    die("ID mesin tidak valid.");
}

$q = pg_query_params(
    $conn,
    "SELECT * FROM mesin WHERE mesinid = $1",
    [$id]
);

$mesin = pg_fetch_assoc($q);

if (!$mesin) {
    die("Data mesin tidak ditemukan.");
}

if (isset($_POST['simpan'])) {
    $sql = "UPDATE mesin
            SET outletid = $1,
                jenis = $2,
                merk = $3,
                kapasitas = $4,
                status_fungsional = $5,
                tanggal_beli = $6
            WHERE mesinid = $7";

    $res = pg_query_params($conn, $sql, [
        $_POST['outletid'],
        $_POST['jenis'],
        $_POST['merk'],
        $_POST['kapasitas'],
        $_POST['status_fungsional'],
        $_POST['tanggal_beli'],
        $id
    ]);

    if ($res) {
        header("Location: mesin.php");
        exit;
    }

    $error = pg_last_error($conn);
}

$outlet = pg_query(
    $conn,
    "SELECT outletid, nama
     FROM outlet
     WHERE status_aktif = TRUE
     ORDER BY nama"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Mesin</title>

    <style>
        body {
            font-family: Arial;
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
            text-transform: uppercase;
            font-weight: 900;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin: 7px 0 15px;
            border: 2px solid #111;
            box-sizing: border-box;
        }

        label {
            font-weight: bold;
            font-size: 13px;
        }

        button, a {
            display: inline-block;
            padding: 12px 18px;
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
    <h2>Edit Data Mesin</h2>

    <?php if (isset($error)): ?>
        <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Outlet</label>
        <select name="outletid" required>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>"
                    <?= $o['outletid'] == $mesin['outletid'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($o['nama']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Jenis Mesin</label>
        <input type="text" name="jenis"
               value="<?= htmlspecialchars($mesin['jenis']) ?>" required>

        <label>Merk</label>
        <input type="text" name="merk"
               value="<?= htmlspecialchars($mesin['merk']) ?>" required>

        <label>Kapasitas</label>
        <input type="number" name="kapasitas"
               value="<?= htmlspecialchars($mesin['kapasitas']) ?>"
               min="0" step="any" required>

        <label>Status Fungsional</label>
        <input type="text" name="status_fungsional"
               value="<?= htmlspecialchars($mesin['status_fungsional']) ?>"
               required>

        <label>Tanggal Beli</label>
        <input type="date" name="tanggal_beli"
               value="<?= htmlspecialchars($mesin['tanggal_beli']) ?>"
               required>

        <button type="submit" name="simpan">
            SIMPAN PERUBAHAN
        </button>

        <a href="mesin.php">KEMBALI</a>

    </form>
</div>

</body>
</html>
