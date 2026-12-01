

<?php
include 'db.php';

$paket = pg_query($conn, "SELECT pl.nama_paket, pl.harga, pl.diskon, pl.catatan, jl.satuan
                          FROM paket_layanan pl
                          JOIN jenis_layanan jl ON pl.jenis_layananID = jl.jenis_layananID
                          ORDER BY pl.paketID");

$outlet = pg_query($conn, "SELECT nama, alamat, no_telepon, jam_buka, jam_tutup
                           FROM outlet WHERE status_aktif = TRUE ORDER BY nama");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SistemLaundry - Layanan Laundry</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Tahoma, sans-serif;
            background: #eafaff;
            color: #111;
        }

        .navbar {
            background: #073da8;
            color: white;
            padding: 17px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 5px solid #ff36a6;
        }

        .brand {
            font-size: 21px;
            font-weight: 900;
            letter-spacing: 0.5px;
        }

        .login-btn {
            background: #ff36a6;
            color: #111;
            border: 2px solid #111;
            padding: 10px 17px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            box-shadow: 3px 3px 0 #111;
        }

        .login-btn:hover {
            background: #fff;
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0 #111;
        }

        .hero {
            background: #08c7ed;
            text-align: center;
            padding: 65px 20px;
            border-bottom: 4px solid #111;
        }

        .hero h1 {
            font-size: 36px;
            font-weight: 900;
            text-transform: uppercase;
            margin: 0 0 15px;
            color: #073da8;
            letter-spacing: 1px;
        }

        .hero p {
            margin: 0;
            font-size: 15px;
            font-weight: bold;
            color: #111;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 25px;
        }

        .section-title {
            font-size: 22px;
            font-weight: 900;
            text-transform: uppercase;
            border-left: 7px solid #ff36a6;
            padding: 8px 13px;
            margin-bottom: 23px;
            color: #073da8;
        }

        .package-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }

        .package-card {
            background: white;
            padding: 19px;
            border: 2px solid #111;
            box-shadow: 5px 5px 0 #08c7ed;
            transition: 0.15s;
        }

        .package-card:hover {
            transform: translate(-3px, -3px);
            box-shadow: 8px 8px 0 #ff36a6;
        }

        .category {
            display: inline-block;
            padding: 5px 9px;
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            border: 1px solid #111;
            margin-bottom: 12px;
        }

        .hemat {
            background: #b9f7df;
            color: #111;
        }

        .gercep {
            background: #ffe36e;
            color: #111;
        }

        .premium {
            background: #ffb7e1;
            color: #111;
        }

        .package-card h3 {
            font-size: 15px;
            line-height: 1.4;
            margin: 0 0 10px;
            font-weight: bold;
        }

        .price {
            font-size: 17px;
            font-weight: 900;
            color: #073da8;
            margin-bottom: 8px;
        }

        .description {
            font-size: 12px;
            color: #444;
        }

        .discount {
            color: #e60075;
            font-weight: 900;
        }

        .outlet-section {
            margin-top: 55px;
            margin-bottom: 55px;
        }

        .outlet-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .outlet-card {
            background: white;
            padding: 21px;
            border: 2px solid #111;
            box-shadow: 5px 5px 0 #ff36a6;
            transition: 0.15s;
        }

        .outlet-card:hover {
            transform: translate(-3px, -3px);
            box-shadow: 8px 8px 0 #08c7ed;
        }

        .outlet-card h3 {
            color: #073da8;
            font-size: 17px;
            font-weight: 900;
            margin: 0 0 14px;
        }

        .outlet-info {
            font-size: 13px;
            line-height: 1.8;
            color: #333;
        }

        footer {
            background: #073da8;
            color: white;
            text-align: center;
            padding: 23px;
            border-top: 5px solid #ff36a6;
            font-size: 13px;
            font-weight: bold;
        }

        @media (max-width: 900px) {
            .package-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .outlet-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 550px) {
            .navbar {
                padding: 14px 17px;
                gap: 15px;
            }

            .brand {
                font-size: 17px;
            }

            .login-btn {
                padding: 8px 10px;
                font-size: 11px;
            }

            .hero {
                padding: 45px 18px;
            }

            .hero h1 {
                font-size: 25px;
            }

            .hero p {
                font-size: 13px;
                line-height: 1.6;
            }

            .package-grid,
            .outlet-grid {
                grid-template-columns: 1fr;
            }

            .container {
                padding: 0 18px;
            }
        }
    </style>
</head>

<body>

    <div class="navbar">
        <div class="brand">🧺 SISTEMLAUNDRY</div>
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <a href="pesan.php" class="login-btn">PESAN LAUNDRY →</a>
    <a href="login.php" class="login-btn">LOGIN ADMIN →</a>
</div>
    </div>

    <section class="hero">
        <h1>Reservasi Laundry Express & Kiloan</h1>
        <p>Pilih paket layanan sesuai kebutuhanmu, isi form order, dan kurir kami siap menjemput!</p>
    </section>

    <main class="container">

        <section>
            <h2 class="section-title">Daftar Paket & Harga Layanan</h2>

            <div class="package-grid">

                <?php while ($row = pg_fetch_assoc($paket)): ?>

                    <?php
                    $nama = $row['nama_paket'];

                    if (stripos($nama, 'Hemat') !== false) {
                        $kategori = 'Hemat';
                        $kelas = 'hemat';
                        $waktu = $row['catatan'];
                    } elseif (stripos($nama, 'Gercep') !== false) {
                        $kategori = 'Gercep';
                        $kelas = 'gercep';
                        $waktu = $row['catatan'];
                    } else {
                        $kategori = 'Premium';
                        $kelas = 'premium';
                        $waktu = $row['catatan'];
                    }
                    ?>

                    <div class="package-card">

                        <span class="category <?= $kelas ?>">
                            <?= htmlspecialchars($kategori) ?>
                        </span>

                        <h3><?= htmlspecialchars($nama) ?></h3>

                        <div class="price">
                            Rp <?= number_format($row['harga'], 0, ',', '.') ?>
                            / <?= htmlspecialchars($row['satuan']) ?>
                        </div>

                        <div class="description">
                            <?php if ((float)$row['diskon'] > 0): ?>
                                <span class="discount">
                                    Promo diskon <?= (float)$row['diskon'] ?>%
                                </span>
                            <?php else: ?>
                                <?= htmlspecialchars($waktu ?? '') ?>
                            <?php endif; ?>
                        </div>

                    </div>

                <?php endwhile; ?>

            </div>
        </section>

        <section class="outlet-section">

            <h2 class="section-title">📍 Outlet Kami</h2>

            <div class="outlet-grid">

                <?php while ($o = pg_fetch_assoc($outlet)): ?>

                    <div class="outlet-card">

                        <h3>📍 <?= htmlspecialchars($o['nama']) ?></h3>

                        <div class="outlet-info">
                            <div>
                                <strong>Alamat:</strong><br>
                                <?= htmlspecialchars($o['alamat']) ?>
                            </div>

                            <div>
                                <strong>Telepon:</strong>
                                <?= htmlspecialchars($o['no_telepon']) ?>
                            </div>

                            <div>
                                <strong>Jam Operasional:</strong>
                                <?= substr($o['jam_buka'], 0, 5) ?>
                                -
                                <?= substr($o['jam_tutup'], 0, 5) ?>
                            </div>
                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        </section>

    </main>

    <footer>
        &copy; <?= date('Y') ?> SistemLaundry. Layanan Laundry Bersih dan Terpercaya.
    </footer>

</body>
</html>
