
<?php
include 'db.php';
include 'auth.php';
wajib_login(['kasir']);

$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id) || $id === '') {
    die("ID pembayaran tidak valid.");
}

$q = pg_query_params(
    $conn,
    "SELECT * FROM pembayaran WHERE pembayaranID = $1",
    [$id]
);

$pembayaran = pg_fetch_assoc($q);

if (!$pembayaran) {
    die("Data pembayaran tidak ditemukan.");
}

if (isset($_POST['simpan'])) {
    $sql = "UPDATE pembayaran
            SET tanggal = $1,
                metode = $2,
                jumlah = $3,
                status_bayar = $4
            WHERE pembayaranID = $5";

    $res = pg_query_params($conn, $sql, [
        $_POST['tanggal'],
        $_POST['metode'],
        (float) $_POST['jumlah'],
        $_POST['status_bayar'],
        $id
    ]);

    if ($res) {
        header("Location: pembayaran.php");
        exit;
    }

    $error = pg_last_error($conn);
}

$tanggal = date('Y-m-d', strtotime($pembayaran['tanggal']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Pembayaran</title>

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

        input {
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
    <h2>Edit Pembayaran</h2>

    <p>
        Transaksi #<?= htmlspecialchars($pembayaran['transaksiid']) ?>
    </p>

    <?php if (isset($error)): ?>
        <p style="color:red">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Tanggal Pembayaran</label>
        <input type="date" name="tanggal"
               value="<?= htmlspecialchars($tanggal) ?>" required>

        <label>Metode Pembayaran</label>
        <input type="text" name="metode"
               value="<?= htmlspecialchars($pembayaran['metode']) ?>" required>

        <label>Jumlah Pembayaran (Rp)</label>
        <input type="number" name="jumlah"
               value="<?= htmlspecialchars($pembayaran['jumlah']) ?>"
               min="0" step="any" required>

        <label>Status Pembayaran</label>
        <input type="text" name="status_bayar"
               value="<?= htmlspecialchars($pembayaran['status_bayar']) ?>"
               required>

        <button type="submit" name="simpan">
            SIMPAN PERUBAHAN
        </button>

        <a href="pembayaran.php">KEMBALI</a>

    </form>
</div>

</body>
</html>
