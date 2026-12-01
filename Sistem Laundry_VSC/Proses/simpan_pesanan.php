
<?php
include 'db.php';

function gagal($pesan) {
    echo "<!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Pesanan Gagal</title>
    </head>
    <body style='font-family:Arial;padding:30px;background:#eafaff'>
        <h2 style='color:#073da8'>Pesanan Belum Berhasil Disimpan</h2>
        <p>" . htmlspecialchars($pesan) . "</p>
        <a href='pesan.php'>Kembali ke Form Pemesanan</a>
    </body>
    </html>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pesan.php");
    exit;
}


$nama = trim($_POST['nama'] ?? '');
$telepon = trim($_POST['no_telepon'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

$outletID = (int)($_POST['outletID'] ?? 0);
$paketID = (int)($_POST['paketID'] ?? 0);
$jumlah = (int)($_POST['jumlah'] ?? 0);

$beratInput = trim($_POST['berat'] ?? '');
$berat = ($beratInput !== '') ? (float)$beratInput : null;

$catatan = trim($_POST['catatan'] ?? '');


$metode = strtolower(trim($_POST['metode'] ?? ''));

$metodeValid = [
    'tunai',
    'transfer',
    'qris'
];


if (
    $nama === '' ||
    $telepon === '' ||
    $alamat === '' ||
    $outletID <= 0 ||
    $paketID <= 0 ||
    $jumlah <= 0
) {
    gagal("Mohon lengkapi semua data wajib.");
}

if ($berat !== null && $berat <= 0) {
    gagal("Berat harus lebih besar dari nol.");
}

if (!in_array($metode, $metodeValid, true)) {
    gagal("Silakan pilih metode pembayaran yang tersedia.");
}


if (!pg_query($conn, "BEGIN")) {
    gagal(pg_last_error($conn));
}

try {

    
    $q_paket = pg_query_params(
        $conn,
        "SELECT harga FROM paket_layanan WHERE paketID = $1",
        [$paketID]
    );

    if (!$q_paket || pg_num_rows($q_paket) === 0) {
        throw new Exception("Paket laundry tidak ditemukan.");
    }

    $harga = (float)pg_fetch_result($q_paket, 0, 'harga');

    if ($harga <= 0) {
        throw new Exception("Harga paket tidak valid.");
    }

    
    $q_outlet = pg_query_params(
        $conn,
        "SELECT outletID FROM outlet
         WHERE outletID = $1 AND status_aktif = TRUE",
        [$outletID]
    );

    if (!$q_outlet || pg_num_rows($q_outlet) === 0) {
        throw new Exception("Outlet tidak ditemukan atau tidak aktif.");
    }

    
    $q_kasir = pg_query(
        $conn,
        "SELECT pegawaiID FROM kasir
         ORDER BY pegawaiID
         LIMIT 1"
    );

    if (!$q_kasir || pg_num_rows($q_kasir) === 0) {
        throw new Exception("Belum ada kasir terdaftar.");
    }

    $kasirID = (int)pg_fetch_result(
        $q_kasir,
        0,
        'pegawaiid'
    );

    
    $q_columns = pg_query(
        $conn,
        "SELECT column_name
         FROM information_schema.columns
         WHERE table_schema = 'public'
         AND table_name = 'pelanggan'"
    );

    if (!$q_columns) {
        throw new Exception("Gagal membaca tabel pelanggan.");
    }

    $columns = [];

    while ($c = pg_fetch_assoc($q_columns)) {
        $columns[] = $c['column_name'];
    }

    if (!in_array('nama', $columns, true)) {
        throw new Exception("Kolom nama tidak ditemukan pada tabel pelanggan.");
    }

    $phoneColumn = null;

    foreach (
        ['no_telepon', 'nomor_telepon', 'telepon', 'no_hp']
        as $candidate
    ) {
        if (in_array($candidate, $columns, true)) {
            $phoneColumn = $candidate;
            break;
        }
    }

    $dataPelanggan = [
        'nama' => $nama
    ];

    if ($phoneColumn !== null) {
        $dataPelanggan[$phoneColumn] = $telepon;
    }

    if (in_array('alamat', $columns, true)) {
        $dataPelanggan['alamat'] = $alamat;
    }

    if (in_array('tipe_pelanggan', $columns, true)) {
        $dataPelanggan['tipe_pelanggan'] = 'reguler';
    }

    if (in_array('status_aktif', $columns, true)) {
        $dataPelanggan['status_aktif'] = true;
    }

    
    $pelangganID = null;

    if ($phoneColumn !== null) {

        $q_lama = pg_query_params(
            $conn,
            "SELECT pelangganID FROM pelanggan
             WHERE " . pg_escape_identifier($conn, $phoneColumn) . " = $1
             LIMIT 1",
            [$telepon]
        );

        if (!$q_lama) {
            throw new Exception("Gagal mencari data pelanggan.");
        }

        if (pg_num_rows($q_lama) > 0) {
            $pelangganID = (int)pg_fetch_result(
                $q_lama,
                0,
                'pelangganid'
            );
        }
    }

    
    if ($pelangganID === null) {

        $insertColumns = [];
        $placeholders = [];
        $values = [];

        foreach ($dataPelanggan as $column => $value) {

            $insertColumns[] = pg_escape_identifier(
                $conn,
                $column
            );

            $values[] = $value;

            $placeholders[] = '$' . count($values);
        }

        $sql_pelanggan = "
            INSERT INTO pelanggan
            (" . implode(', ', $insertColumns) . ")
            VALUES (" . implode(', ', $placeholders) . ")
            RETURNING pelangganID
        ";

        $q_pelanggan = pg_query_params(
            $conn,
            $sql_pelanggan,
            $values
        );

        if (!$q_pelanggan) {
            throw new Exception(
                "Gagal menyimpan pelanggan: " . pg_last_error($conn)
            );
        }

        $pelangganID = (int)pg_fetch_result(
            $q_pelanggan,
            0,
            'pelangganid'
        );
    }

    
    $pengali = ($berat !== null) ? $berat : $jumlah;

    $subtotal = $harga * $pengali;
    $diskon = 0;
    $total_bayar = $subtotal;

    $tanggalMasuk = date('Y-m-d H:i:s');

    $estimasiSelesai = date(
        'Y-m-d H:i:s',
        strtotime('+2 days')
    );

    
    $sql_transaksi = "
        INSERT INTO transaksi
        (
            pelangganID,
            kasirID,
            outletID,
            tanggal_masuk,
            estimasi_selesai,
            status_transaksi,
            total_biaya,
            diskon,
            total_bayar
        )
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9)
        RETURNING transaksiID
    ";

    $q_transaksi = pg_query_params(
        $conn,
        $sql_transaksi,
        [
            $pelangganID,
            $kasirID,
            $outletID,
            $tanggalMasuk,
            $estimasiSelesai,
            'diterima',
            $subtotal,
            $diskon,
            $total_bayar
        ]
    );

    if (!$q_transaksi) {
        throw new Exception(
            "Gagal menyimpan transaksi: " . pg_last_error($conn)
        );
    }

    $transaksiID = (int)pg_fetch_result(
        $q_transaksi,
        0,
        'transaksiid'
    );

    
    $sql_detail = "
        INSERT INTO detail_transaksi
        (
            transaksiID,
            paketID,
            jumlah,
            berat,
            subtotal,
            catatan
        )
        VALUES ($1,$2,$3,$4,$5,$6)
    ";

    $q_detail = pg_query_params(
        $conn,
        $sql_detail,
        [
            $transaksiID,
            $paketID,
            $jumlah,
            $berat,
            $subtotal,
            $catatan
        ]
    );

    if (!$q_detail) {
        throw new Exception(
            "Gagal menyimpan detail pesanan: " . pg_last_error($conn)
        );
    }

    
    $q_id_pembayaran = pg_query(
        $conn,
        "SELECT COALESCE(MAX(pembayaranID), 0) + 1 AS id_baru
         FROM pembayaran"
    );

    if (!$q_id_pembayaran) {
        throw new Exception(
            "Gagal mengambil ID pembayaran: " . pg_last_error($conn)
        );
    }

    $pembayaranID = (int)pg_fetch_result(
        $q_id_pembayaran,
        0,
        'id_baru'
    );

    
    $sql_pembayaran = "
        INSERT INTO pembayaran
        (
            pembayaranID,
            transaksiID,
            kasirID,
            tanggal,
            metode,
            jumlah,
            status_bayar
        )
        VALUES ($1,$2,$3,CURRENT_TIMESTAMP,$4,$5,$6)
    ";

    $q_pembayaran = pg_query_params(
        $conn,
        $sql_pembayaran,
        [
            $pembayaranID,
            $transaksiID,
            $kasirID,
            $metode,
            $total_bayar,
            'belum_lunas'
        ]
    );

    if (!$q_pembayaran) {
        throw new Exception(
            "Gagal menyimpan pembayaran: " . pg_last_error($conn)
        );
    }

    
    if (!pg_query($conn, "COMMIT")) {
        throw new Exception("Gagal menyelesaikan transaksi.");
    }

    
    header("Location: invoice.php?id=" . $transaksiID);
    exit;

} catch (Throwable $e) {

    pg_query($conn, "ROLLBACK");

    gagal($e->getMessage());
}
?>
