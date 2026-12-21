
<link rel="stylesheet" href="style.css">

<?php $role = $_SESSION['role'] ?? ''; ?>

<style>
    .navbar {
        background: #073da8;
        padding: 13px 22px;
        margin: -20px -20px 25px -20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        font-family: Arial, sans-serif;
        color: white;
        border-bottom: 5px solid #ec36a8;
    }

    .nav-brand {
        font-family: Arial, sans-serif;
        font-size: 19px;
        font-weight: 900;
        color: white;
        text-decoration: none;
        letter-spacing: -0.5px;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
    }

    .nav-menu {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .nav-menu a {
        color: white;
        text-decoration: none;
        padding: 9px 11px;
        font-family: Arial, sans-serif;
        font-size: 12px;
        font-weight: bold;
        transition: 0.15s;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
    }

    .nav-menu a:hover {
        background: #ec36a8;
        color: white;
    }

    .nav-user {
        font-family: Tahoma, sans-serif;
        font-size: 12px;
        color: #ffffff;
        margin: 0 8px;
    }

    .nav-logout {
        background: white;
        color: #073da8 !important;
        border: none !important;
        padding: 8px 13px !important;
        font-weight: bold;
    }

    .nav-logout:hover {
        background: #ffe36e !important;
        color: #171717 !important;
    }

    @media (max-width: 750px) {
        .navbar {
            align-items: flex-start;
            flex-direction: column;
        }

        .nav-menu {
            gap: 3px;
        }
    }
</style>

<div class="navbar">

    <a href="index.php" class="nav-brand">
        🧺 SistemLaundry
    </a>

    <div class="nav-menu">

        <?php
        if (in_array($role, ['kasir', 'pemilik'])) {
            echo "<a href='transaksi.php'>Transaksi</a>";
            echo "<a href='pembayaran.php'>Pembayaran</a>";
        }

        if (in_array($role, ['operator', 'pemilik'])) {
            echo "<a href='proses.php'>Laundry Berjalan</a>";
        }

        if (in_array($role, ['kurir', 'kasir', 'pemilik'])) {
            echo "<a href='pengiriman.php'>Pengiriman</a>";
        }

        if ($role === 'pemilik') {
            echo "<a href='pegawai.php'>Pegawai</a>";
            echo "<a href='stok.php'>Stok Barang</a>";
        }

        if (in_array($role, ['operator', 'pemilik'])) {
            echo "<a href='mesin.php'>Mesin</a>";
        }
        ?>

        <span class="nav-user">
            <?= htmlspecialchars($_SESSION['username'] ?? '') ?>
            (<?= htmlspecialchars($role) ?>)
        </span>

        <a href="logout.php" class="nav-logout">
            Keluar
        </a>

    </div>
</div>
