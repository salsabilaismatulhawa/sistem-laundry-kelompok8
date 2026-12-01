
<?php
include 'db.php';
include 'auth.php';

wajib_login(['kasir']);

$query = "SELECT 
            t.transaksiID,
            p.nama AS nama_pelanggan,
            STRING_AGG(DISTINCT pl.nama_paket, ', ') AS nama_paket,
            t.tanggal_masuk,
            t.total_bayar,
            t.status_transaksi
          FROM transaksi t
          JOIN pelanggan p ON t.pelangganID = p.pelangganID
          JOIN detail_transaksi dt ON t.transaksiID = dt.transaksiID
          JOIN paket_layanan pl ON dt.paketID = pl.paketID
          GROUP BY t.transaksiID, p.nama
          ORDER BY t.tanggal_masuk DESC";

$result = pg_query($conn, $query);

if (!$result) {
    die(pg_last_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Transaksi Laundry</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f8fafc;
            color: #333;
        }

        h2 {
            margin-bottom: 18px;
            color: #164e4a;
        }

        .btn-tambah {
            display: inline-block;
            background-color: #0d9488;
            color: white;
            padding: 9px 15px;
            text-decoration: none;
            border-radius: 4px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .btn-tambah:hover {
            background-color: #0f766e;
        }

        .table-container {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow-x: auto;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 13px;
        }

        th {
            background-color: #e6f4f1;
            color: #164e4a;
            padding: 12px 10px;
            text-align: left;
            border-bottom: 2px solid #b7dcd5;
        }

        td {
            padding: 11px 10px;
            border-bottom: 1px solid #eee;
        }

        tbody tr:hover {
            background-color: #f1f9f7;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 3px;
            font-size: 12px;
            background-color: #eee;
        }

        .diterima {
            background-color: #dbeafe;
            color: #1d4ed8;
        }

        .diproses {
            background-color: #fef3c7;
            color: #92400e;
        }

        .selesai {
            background-color: #d1fae5;
            color: #047857;
        }

        .diambil {
            background-color: #e5e7eb;
            color: #374151;
        }

        .btn {
            display: inline-block;
            padding: 6px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
        }

        .btn-edit {
            background-color: #facc15;
            color: #333;
        }

        .btn-hapus {
            background-color: #dc5555;
            color: white;
        }

        .btn:hover {
            opacity: 0.8;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #777;
        }
    </style>
</head>

<body>

    <?php include 'navbar.php'; ?>

    <h2>Daftar Transaksi Laundry</h2>

    <a href="create.php" class="btn-tambah">
        + Tambah Transaksi
    </a>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Paket Layanan</th>
                    <th>Tanggal Masuk</th>
                    <th>Total Bayar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (pg_num_rows($result) == 0): ?>
                    <tr>
                        <td colspan="7" class="kosong">
                            Belum ada data transaksi.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($row = pg_fetch_assoc($result)): ?>
                    <tr>
                        <td>#<?= $row['transaksiid'] ?></td>

                        <td>
                            <?= htmlspecialchars($row['nama_pelanggan']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_paket']) ?>
                        </td>

                        <td>
                            <?= date('d/m/Y H:i', strtotime($row['tanggal_masuk'])) ?>
                        </td>

                        <td>
                            Rp <?= number_format($row['total_bayar'], 0, ',', '.') ?>
                        </td>

                        <td>
                            <span class="status <?= htmlspecialchars($row['status_transaksi']) ?>">
                                <?= ucfirst(htmlspecialchars($row['status_transaksi'])) ?>
                            </span>
                        </td>

                        <td>
                            <a href="edit.php?id=<?= $row['transaksiid'] ?>"
                               class="btn btn-edit">Edit</a>

                            <?php if (in_array($_SESSION['role'], ['pemilik', 'kasir'])): ?>
                                <a href="delete.php?id=<?= $row['transaksiid'] ?>"
                                   class="btn btn-hapus"
                                   onclick="return confirm('Yakin ingin menghapus transaksi ini?')">
                                   Hapus
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</body>
</html>
