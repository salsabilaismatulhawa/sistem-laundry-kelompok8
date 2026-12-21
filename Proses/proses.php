
<?php
include 'db.php';
include 'auth.php';
wajib_login(['operator']);

$hasil = $_GET['hasil'] ?? '';

if (isset($_POST['ubah'])) {
    $transaksiID = (int)($_POST['transaksiID'] ?? 0);
    $statusBaru = $_POST['status_baru'] ?? '';

    $statusValid = ['diterima', 'diproses', 'selesai'];

    if ($transaksiID > 0 && in_array($statusBaru, $statusValid, true)) {
        $update = pg_query_params(
            $conn,
            "UPDATE transaksi
             SET status_transaksi = $1
             WHERE transaksiID = $2",
            [$statusBaru, $transaksiID]
        );

        if (!$update) {
            die("Gagal mengubah status: " . pg_last_error($conn));
        }
    }

    header("Location: proses.php");
    exit;
}

if (isset($_POST['pakai_bahan'])) {
    $transaksiID = (int)($_POST['transaksiID'] ?? 0);
    $stokID = (int)($_POST['stokID'] ?? 0);
    $jumlahPakai = (float)($_POST['jumlah_pakai'] ?? 0);

    $hasil = 'gagal';

    if ($transaksiID > 0 && $stokID > 0 && $jumlahPakai > 0) {

        pg_query($conn, "BEGIN");

        $cek = pg_query_params(
            $conn,
            "SELECT s.stokID, s.stok_barang
             FROM transaksi t
             JOIN stok_barang s ON s.outletID = t.outletID
             WHERE t.transaksiID = $1
               AND s.stokID = $2
             FOR UPDATE OF s",
            [$transaksiID, $stokID]
        );

        if ($cek && pg_num_rows($cek) > 0) {
            $stok = pg_fetch_assoc($cek);
            $stokTersedia = (float)$stok['stok_barang'];

            if ($stokTersedia >= $jumlahPakai) {

                $layanan = pg_query_params(
                    $conn,
                    "SELECT pl.jenis_layananID
                     FROM detail_transaksi dt
                     JOIN paket_layanan pl
                     ON dt.paketID = pl.paketID
                     WHERE dt.transaksiID = $1
                     ORDER BY dt.detailID
                     LIMIT 1",
                    [$transaksiID]
                );

                if ($layanan && pg_num_rows($layanan) > 0) {

                    $dataLayanan = pg_fetch_assoc($layanan);

                    $kurangi = pg_query_params(
                        $conn,
                        "UPDATE stok_barang
                         SET stok_barang = stok_barang - $1
                         WHERE stokID = $2",
                        [$jumlahPakai, $stokID]
                    );

                    if ($kurangi) {

                        $simpan = pg_query_params(
                            $conn,
                            "INSERT INTO pemakaian
                             (transaksiID, jenis_layananID, stokID, jumlah_pakai)
                             VALUES ($1, $2, $3, $4)",
                            [
                                $transaksiID,
                                $dataLayanan['jenis_layananid'],
                                $stokID,
                                $jumlahPakai
                            ]
                        );

                        if ($simpan && pg_query($conn, "COMMIT")) {
                            $hasil = 'ok';
                        } else {
                            pg_query($conn, "ROLLBACK");
                            $hasil = 'error';
                        }

                    } else {
                        pg_query($conn, "ROLLBACK");
                        $hasil = 'error';
                    }

                } else {
                    pg_query($conn, "ROLLBACK");
                    $hasil = 'error';
                }

            } else {
                pg_query($conn, "ROLLBACK");
                $hasil = 'habis';
            }

        } else {
            pg_query($conn, "ROLLBACK");
            $hasil = 'gagal';
        }
    }

    header("Location: proses.php?hasil=" . $hasil);
    exit;
}

$sql = "SELECT
            t.transaksiID,
            t.outletID,
            p.nama AS nama_pelanggan,
            pl.nama_paket,
            dt.jumlah,
            dt.berat,
            dt.catatan,
            t.estimasi_selesai,
            t.status_transaksi
        FROM transaksi t
        JOIN pelanggan p
        ON t.pelangganID = p.pelangganID
        JOIN detail_transaksi dt
        ON t.transaksiID = dt.transaksiID
        JOIN paket_layanan pl
        ON dt.paketID = pl.paketID
        WHERE t.status_transaksi IN ('diterima', 'diproses', 'selesai')
        ORDER BY t.estimasi_selesai ASC";

$result = pg_query($conn, $sql);

if (!$result) {
    die("Gagal mengambil data transaksi: " . pg_last_error($conn));
}

$barang = [];

$qb = pg_query(
    $conn,
    "SELECT stokID, outletID, nama_barang, stok_barang
     FROM stok_barang
     ORDER BY nama_barang"
);

if (!$qb) {
    die("Gagal mengambil data stok: " . pg_last_error($conn));
}

while ($b = pg_fetch_assoc($qb)) {
    $barang[$b['outletid']][] = $b;
}

$terpakai = [];

$qt = pg_query(
    $conn,
    "SELECT
        u.transaksiID,
        s.nama_barang,
        SUM(u.jumlah_pakai) AS total
     FROM pemakaian u
     JOIN stok_barang s
     ON u.stokID = s.stokID
     WHERE u.transaksiID IS NOT NULL
     GROUP BY u.transaksiID, s.nama_barang
     ORDER BY s.nama_barang"
);

if (!$qt) {
    die("Gagal mengambil riwayat pemakaian: " . pg_last_error($conn));
}

while ($u = pg_fetch_assoc($qt)) {
    $terpakai[$u['transaksiid']][] =
        $u['nama_barang'] . ' (' . (float)$u['total'] . ')';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laundry Berjalan</title>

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

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            background: white;
            border: 3px solid #111;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #111;
            padding: 10px;
            text-align: left;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #08c7ed;
            font-weight: 900;
            text-transform: uppercase;
        }

        tr:nth-child(even) {
            background: #f0f7ff;
        }

        select, input[type=number] {
            padding: 8px;
            border: 2px solid #111;
            width: 100%;
        }

        .btn {
            background: #ffe36e;
            border: 2px solid #111;
            padding: 8px 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-bahan {
            background: #073da8;
            color: white;
        }

        .form-bahan {
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 150px;
        }

        .ok {
            background: #d1fae5;
            color: #047857;
            padding: 12px;
            margin: 10px 0;
            font-weight: bold;
        }

        .err {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            margin: 10px 0;
            font-weight: bold;
        }

        .kecil {
            font-size: 12px;
            color: #555;
        }
    </style>
</head>

<body>

<?php include 'navbar.php'; ?>

<h2>Laundry yang Sedang Berjalan</h2>

<?php if ($hasil === 'ok'): ?>
    <div class="ok">
        Pemakaian bahan berhasil disimpan dan stok sudah berkurang.
    </div>

<?php elseif ($hasil === 'habis'): ?>
    <div class="err">
        Stok bahan tidak mencukupi untuk pemakaian tersebut.
    </div>

<?php elseif ($hasil === 'gagal'): ?>
    <div class="err">
        Data pemakaian tidak valid atau bahan tidak sesuai dengan outlet transaksi.
    </div>

<?php elseif ($hasil === 'error'): ?>
    <div class="err">
        Gagal menyimpan pemakaian bahan. Silakan periksa kembali database.
    </div>
<?php endif; ?>

<div class="table-wrapper">
<table>
    <tr>
        <th>Transaksi</th>
        <th>Pelanggan</th>
        <th>Paket</th>
        <th>Jumlah / Berat</th>
        <th>Catatan</th>
        <th>Estimasi Selesai</th>
        <th>Status</th>
        <th>Ubah Status</th>
        <th>Pakai Bahan</th>
        <th>Bahan Terpakai</th>
    </tr>

    <?php if (pg_num_rows($result) == 0): ?>
        <tr>
            <td colspan="10">Tidak ada cucian berjalan.</td>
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
            <?= htmlspecialchars($row['jumlah']) ?> pcs /
            <?= htmlspecialchars($row['berat'] ?? '-') ?> kg
        </td>

        <td>
            <?= htmlspecialchars($row['catatan'] ?? '-') ?>
        </td>

        <td>
            <?= htmlspecialchars($row['estimasi_selesai']) ?>
        </td>

        <td>
            <?= htmlspecialchars($row['status_transaksi']) ?>
        </td>

        <td>
            <form method="POST" style="margin:0;">
                <input type="hidden" name="transaksiID"
                       value="<?= $row['transaksiid'] ?>">

                <select name="status_baru">
                    <?php foreach (['diterima', 'diproses', 'selesai'] as $st): ?>
                        <option value="<?= $st ?>"
                            <?= $row['status_transaksi'] === $st ? 'selected' : '' ?>>
                            <?= ucfirst($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="ubah" class="btn">
                    UBAH
                </button>
            </form>
        </td>

        <td>
            <form method="POST" class="form-bahan">
                <input type="hidden" name="transaksiID"
                       value="<?= $row['transaksiid'] ?>">

                <select name="stokID" required>
                    <option value="">Pilih bahan</option>

                    <?php foreach ($barang[$row['outletid']] ?? [] as $b): ?>
                        <option value="<?= (int)$b['stokid'] ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?>
                            (sisa <?= (float)$b['stok_barang'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="number"
                       name="jumlah_pakai"
                       min="0.01"
                       step="0.01"
                       placeholder="Jumlah dipakai"
                       required>

                <button type="submit" name="pakai_bahan"
                        class="btn btn-bahan">
                    SIMPAN
                </button>
            </form>
        </td>

        <td class="kecil">
            <?= isset($terpakai[$row['transaksiid']])
                ? htmlspecialchars(implode(', ', $terpakai[$row['transaksiid']]))
                : '-' ?>
        </td>
    </tr>
    <?php endwhile; ?>

</table>
</div>

</body>
</html>
