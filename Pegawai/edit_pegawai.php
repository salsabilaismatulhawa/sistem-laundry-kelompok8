
<?php
include 'db.php';
include 'auth.php';
wajib_login([]);

$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit((string) $id)) {
    die("ID pegawai tidak valid.");
}

if (isset($_POST['simpan'])) {
    $sql = "UPDATE pegawai
            SET outletID = $1, nama = $2, alamat = $3,
                no_hp = $4, tanggal_masuk = $5, gaji = $6, posisi = $7
            WHERE pegawaiID = $8";

    $res = pg_query_params($conn, $sql, [
        $_POST['outletID'],
        $_POST['nama'],
        $_POST['alamat'],
        $_POST['no_hp'],
        $_POST['tanggal_masuk'],
        (float) $_POST['gaji'],
        $_POST['posisi'],
        $id
    ]);

    if ($res) {
        header("Location: pegawai.php");
        exit;
    }

    $error = pg_last_error($conn);
}

$q = pg_query_params($conn, "SELECT * FROM pegawai WHERE pegawaiID = $1", [$id]);
$pegawai = pg_fetch_assoc($q);

if (!$pegawai) {
    die("Data pegawai tidak ditemukan.");
}

$outlet = pg_query($conn, "SELECT outletID, nama FROM outlet WHERE status_aktif = TRUE ORDER BY nama");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Pegawai</title>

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
    <h2>Edit Data Pegawai</h2>

    <?php if (isset($error)): ?>
        <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Pegawai</label>
        <input type="text" name="nama" value="<?= htmlspecialchars($pegawai['nama']) ?>" required>

        <label>Outlet</label>
        <select name="outletID" required>
            <?php while ($o = pg_fetch_assoc($outlet)): ?>
                <option value="<?= $o['outletid'] ?>"
                    <?= $o['outletid'] == $pegawai['outletid'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($o['nama']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Posisi</label>
        <input type="text" name="posisi" value="<?= htmlspecialchars($pegawai['posisi']) ?>" required>

        <label>No. HP</label>
        <input type="text" name="no_hp" value="<?= htmlspecialchars($pegawai['no_hp']) ?>" required>

        <label>Alamat</label>
        <input type="text" name="alamat" value="<?= htmlspecialchars($pegawai['alamat'] ?? '') ?>">

        <label>Tanggal Masuk</label>
        <input type="date" name="tanggal_masuk" value="<?= $pegawai['tanggal_masuk'] ?>" required>

        <label>Gaji</label>
        <input type="number" name="gaji" value="<?= $pegawai['gaji'] ?>" min="0" required>

        <button type="submit" name="simpan">SIMPAN PERUBAHAN</button>
        <a href="pegawai.php">KEMBALI</a>
    </form>
</div>
</body>
</html>
