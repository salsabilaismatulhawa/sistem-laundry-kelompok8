
<?php
include 'db.php';
include 'auth.php';
wajib_login(['pemilik', 'operator']);

$sql = "SELECT m.*, o.nama AS nama_outlet
        FROM mesin m
        JOIN outlet o ON m.outletid = o.outletid
        ORDER BY m.mesinid";

$q = pg_query($conn, $sql);

if (!$q) {
    die(pg_last_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Mesin</title>

    <style>
        body {
            font-family: Arial;
            background: #eef7ff;
            padding: 25px;
        }

        .container {
            background: white;
            padding: 25px;
            border: 3px solid #111;
            box-shadow: 8px 8px 0 #ff36a6;
            overflow-x: auto;
        }

        h2 {
            text-transform: uppercase;
            font-weight: 900;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 2px solid #111;
            padding: 12px;
            text-align: center;
        }

        th {
            background: #073da8;
            color: white;
        }

        button, a {
            display: inline-block;
            padding: 9px 13px;
            border: 2px solid #111;
            font-weight: bold;
            text-decoration: none;
            color: #111;
            cursor: pointer;
        }

        .tambah {
            background: #08c7ed;
        }

        .edit {
            background: #ffe36e;
        }

        .hapus {
            background: #ff36a6;
        }
    </style>
</head>

<body>

<?php include 'navbar.php'; ?>

<div class="container">
    <h2>Data Mesin</h2>

    <?php if ($_SESSION['role'] === 'pemilik'): ?>
        <a href="create_mesin.php" class="tambah">
            + TAMBAH MESIN
        </a>
    <?php endif; ?>

    <table>
        <tr>
            <th>ID Mesin</th>
            <th>Outlet</th>
            <th>Jenis Mesin</th>
            <th>Merk</th>
            <th>Kapasitas</th>
            <th>Status Fungsional</th>
            <th>Tanggal Beli</th>

            <?php if ($_SESSION['role'] === 'pemilik'): ?>
                <th>Aksi</th>
            <?php endif; ?>
        </tr>

        <?php while ($row = pg_fetch_assoc($q)): ?>
            <tr>
                <td><?= htmlspecialchars($row['mesinid']) ?></td>
                <td><?= htmlspecialchars($row['nama_outlet']) ?></td>
                <td><?= htmlspecialchars($row['jenis']) ?></td>
                <td><?= htmlspecialchars($row['merk']) ?></td>
                <td><?= htmlspecialchars($row['kapasitas']) ?></td>
                <td><?= htmlspecialchars($row['status_fungsional']) ?></td>
                <td><?= htmlspecialchars($row['tanggal_beli']) ?></td>

                <?php if ($_SESSION['role'] === 'pemilik'): ?>
                    <td>
                        <a class="edit"
                           href="edit_mesin.php?id=<?= $row['mesinid'] ?>">
                           EDIT
                        </a>

                        <a class="hapus"
                           href="delete_mesin.php?id=<?= $row['mesinid'] ?>"
                           onclick="return confirm('Yakin ingin menghapus mesin ini?')">
                           HAPUS
                        </a>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>
