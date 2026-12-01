
<?php
include 'db.php';

$outlets = [];
$q_outlet = pg_query(
    $conn,
    "SELECT * FROM outlet WHERE status_aktif = TRUE ORDER BY outletID"
);

if ($q_outlet) {
    while ($row = pg_fetch_assoc($q_outlet)) {
        $outlets[] = $row;
    }
}

$pakets = [];
$q_paket = pg_query(
    $conn,
    "SELECT * FROM paket_layanan ORDER BY paketID"
);

if ($q_paket) {
    while ($row = pg_fetch_assoc($q_paket)) {
        $pakets[] = $row;
    }
}

function ambilNama(array $row, array $kandidat, string $cadangan): string {
    foreach ($kandidat as $k) {
        if (isset($row[$k]) && $row[$k] !== '') {
            return $row[$k];
        }
    }

    return $cadangan;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pesan Laundry</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eafaff;
            font-family: Arial, sans-serif;
            padding: 40px 15px;
            color: #111;
        }

        .kartu {
            max-width: 560px;
            margin: auto;
            background: #fff;
            border: 2px solid #111;
            padding: 30px;
            box-shadow: 7px 7px 0 #ff36a6;
        }

        h1 {
            color: #073da8;
            margin-top: 0;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 16px 0 6px;
        }

        .hint {
            font-weight: normal;
            color: #555;
            font-size: 13px;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #111;
            font-size: 15px;
            font-family: inherit;
            background: #fff;
        }

        input:focus,
        select:focus,
        textarea:focus,
        button:focus-visible {
            outline: 3px solid #08c7ed;
            outline-offset: 2px;
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .baris {
            display: flex;
            gap: 12px;
        }

        .baris > div {
            flex: 1;
        }

        .info-pembayaran {
            margin-top: 18px;
            padding: 14px;
            border: 2px solid #111;
            background: #eafaff;
        }

        .info-pembayaran p {
            margin: 0 0 8px;
            font-size: 14px;
            line-height: 1.5;
        }

        .info-pembayaran small {
            color: #555;
            line-height: 1.5;
        }

        button {
            margin-top: 24px;
            width: 100%;
            background: #08c7ed;
            color: #111;
            padding: 14px;
            font-size: 16px;
            font-weight: bold;
            border: 2px solid #111;
            cursor: pointer;
        }

        button:hover {
            background: #4fdcf5;
        }

        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .peringatan {
            background: #fff3cd;
            border: 2px solid #111;
            padding: 12px;
            margin-bottom: 10px;
        }

        .kembali {
            display: inline-block;
            margin-top: 18px;
            color: #073da8;
        }

        @media (max-width: 480px) {
            .baris {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>

<body>

<div class="kartu">

    <h1>Pesan laundry</h1>

    <p>
        Isi data di bawah, lalu kirim.
        Nomor transaksi akan muncul setelah pesanan tersimpan.
    </p>

    <?php if (empty($outlets)): ?>
        <div class="peringatan">
            Belum ada outlet aktif. Tambahkan data outlet di database terlebih dahulu.
        </div>
    <?php endif; ?>

    <?php if (empty($pakets)): ?>
        <div class="peringatan">
            Belum ada paket layanan. Tambahkan data paket di database terlebih dahulu.
        </div>
    <?php endif; ?>

    <form action="simpan_pesanan.php" method="POST">

        <label for="nama">Nama lengkap</label>
        <input
            type="text"
            id="nama"
            name="nama"
            required
        >

        <label for="no_telepon">Nomor telepon</label>
        <input
            type="tel"
            id="no_telepon"
            name="no_telepon"
            placeholder="08xxxxxxxxxx"
            required
        >

        <label for="alamat">Alamat</label>
        <textarea
            id="alamat"
            name="alamat"
            required
        ></textarea>

        <label for="outletID">Outlet</label>

        <select id="outletID" name="outletID" required>
            <option value="">Pilih outlet</option>

            <?php foreach ($outlets as $o): ?>

                <?php
                $namaOutlet = ambilNama(
                    $o,
                    ['nama_outlet', 'nama', 'outlet_name'],
                    'Outlet #' . $o['outletid']
                );
                ?>

                <option value="<?= (int)$o['outletid'] ?>">
                    <?= htmlspecialchars($namaOutlet) ?>
                </option>

            <?php endforeach; ?>
        </select>

        <label for="paketID">Paket layanan</label>

        <select id="paketID" name="paketID" required>
            <option value="">Pilih paket</option>

            <?php foreach ($pakets as $p): ?>

                <?php
                $namaPaket = ambilNama(
                    $p,
                    ['nama_paket', 'nama_layanan', 'nama', 'paket'],
                    'Paket #' . $p['paketid']
                );
                ?>

                <option value="<?= (int)$p['paketid'] ?>">
                    <?= htmlspecialchars($namaPaket) ?>
                    - Rp <?= number_format((float)$p['harga'], 0, ',', '.') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <div class="baris">

            <div>
                <label for="jumlah">Jumlah</label>

                <input
                    type="number"
                    id="jumlah"
                    name="jumlah"
                    min="1"
                    value="1"
                    required
                >
            </div>

            <div>
                <label for="berat">
                    Berat (kg)
                    <span class="hint">opsional</span>
                </label>

                <input
                    type="number"
                    id="berat"
                    name="berat"
                    min="0.1"
                    step="0.1"
                >
            </div>

        </div>

        <label for="catatan">
            Catatan
            <span class="hint">opsional</span>
        </label>

        <textarea
            id="catatan"
            name="catatan"
            placeholder="Contoh: pisahkan pakaian putih"
        ></textarea>

        <div class="info-pembayaran">

            <p><strong>METODE PEMBAYARAN</strong></p>

            <small>
                Pilih metode pembayaran yang akan digunakan.
                Pembayaran akan dikonfirmasi oleh kasir.
            </small>

            <label for="metode">Pilih metode pembayaran</label>

            <select id="metode" name="metode" required>

                <option value="">-- Pilih Pembayaran --</option>

                <option value="tunai">Tunai</option>

                <option value="transfer">Transfer Bank</option>

                <option value="qris">QRIS</option>

            </select>

            <small id="keterangan-metode">
                Silakan pilih metode pembayaran.
            </small>

        </div>

        <button
            type="submit"
            <?= (empty($outlets) || empty($pakets)) ? 'disabled' : '' ?>
        >
            KIRIM PESANAN
        </button>

    </form>

    <a class="kembali" href="index.php">
        Kembali ke beranda
    </a>

</div>

<script>
const metode = document.getElementById('metode');
const keterangan = document.getElementById('keterangan-metode');

metode.addEventListener('change', function () {

    if (this.value === 'tunai') {
        keterangan.textContent =
            'Pembayaran dilakukan secara langsung di outlet.';
    }

    else if (this.value === 'transfer') {
        keterangan.textContent =
            'Lakukan transfer dan tunggu konfirmasi dari kasir.';
    }

    else if (this.value === 'qris') {
        keterangan.textContent =
            'Pembayaran melalui QRIS akan dikonfirmasi oleh kasir.';
    }

    else {
        keterangan.textContent =
            'Silakan pilih metode pembayaran.';
    }

});
</script>

</body>
</html>
