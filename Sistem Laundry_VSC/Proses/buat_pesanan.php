
<?php
include 'db.php';

$paket = pg_query($conn, "SELECT paketID, nama_paket, harga FROM paket_layanan ORDER BY nama_paket");
$outlet = pg_query($conn, "SELECT outletID, nama FROM outlet WHERE status_aktif = TRUE ORDER BY nama");

if (!$paket || !$outlet) {
    die("Gagal mengambil data layanan: " . pg_last_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pesan Laundry - SistemLaundry</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #eafaff;
    color: #111;
}

.navbar {
    background: #073da8;
    color: white;
    padding: 17px 5%;
    border-bottom: 5px solid #ff36a6;
    font-weight: 900;
    font-size: 20px;
}

.container {
    max-width: 720px;
    margin: 35px auto;
    padding: 25px;
}

h1 {
    color: #073da8;
    font-size: 27px;
    text-transform: uppercase;
}

form {
    background: white;
    border: 2px solid #111;
    padding: 25px;
    box-shadow: 6px 6px 0 #08c7ed;
}

label {
    display: block;
    margin-top: 15px;
    margin-bottom: 6px;
    font-weight: bold;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 2px solid #111;
    font-family: Arial, sans-serif;
    font-size: 14px;
    background: white;
}

button, .back {
    display: inline-block;
    margin-top: 22px;
    padding: 12px 18px;
    border: 2px solid #111;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 3px 3px 0 #111;
}

button {
    background: #ff36a6;
    color: #111;
}

.back {
    background: #08c7ed;
    color: #111;
}

button:hover, .back:hover {
    transform: translate(-2px, -2px);
}

.info {
    background: #fff0f8;
    border-left: 5px solid #ff36a6;
    padding: 12px;
    font-size: 13px;
    margin-bottom: 20px;
}

@media(max-width: 600px) {
    .container { padding: 15px; }
    form { padding: 18px; }
}
</style>
</head>

<body>

<div class="navbar">🧺 SISTEMLAUNDRY</div>

<div class="container">

<h1>Form Pemesanan Laundry</h1>

<p>Isi data berikut untuk melakukan pemesanan layanan laundry.</p>

<div class="info">
    Silakan isi data dengan benar. Pesanan akan diteruskan kepada petugas laundry.
</div>

<form action="simpan_pesanan.php" method="POST">

    <label>Nama Lengkap</label>
    <input type="text" name="nama" required maxlength="100">

    <label>Nomor Telepon / WhatsApp</label>
    <input type="tel" name="no_telepon" required maxlength="20">

    <label>Alamat Penjemputan</label>
    <textarea name="alamat" rows="3" required></textarea>

    <label>Pilih Outlet</label>
    <select name="outletID" required>
        <option value="">-- Pilih Outlet --</option>
        <?php while ($o = pg_fetch_assoc($outlet)): ?>
            <option value="<?= $o['outletid'] ?>">
                <?= htmlspecialchars($o['nama']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Pilih Paket Laundry</label>
    <select name="paketID" required>
        <option value="">-- Pilih Paket --</option>
        <?php while ($p = pg_fetch_assoc($paket)): ?>
            <option value="<?= $p['paketid'] ?>">
                <?= htmlspecialchars($p['nama_paket']) ?>
                - Rp <?= number_format($p['harga'], 0, ',', '.') ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Jumlah Item (pcs/pasang)</label>
    <input type="number" name="jumlah" min="1" value="1" required>

    <label>Berat Cucian (kg), jika menggunakan layanan kiloan</label>
    <input type="number" name="berat" min="0.1" step="0.1" placeholder="Contoh: 3.5">

    <label>Catatan Tambahan</label>
    <textarea name="catatan" rows="3" placeholder="Contoh: Dijemput sore hari"></textarea>

    <button type="submit">PESAN SEKARANG →</button>
    <a href="index.php" class="back">Kembali</a>

</form>
</div>

</body>
</html>
