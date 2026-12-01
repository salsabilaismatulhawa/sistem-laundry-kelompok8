
<?php
session_start();
$_SESSION = [];
session_destroy();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Logout</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #073da8;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #111;
        }

        .logout-card {
            width: 100%;
            max-width: 420px;
            background: white;
            border: 4px solid #111;
            box-shadow: 10px 10px 0 #ff36a6;
            text-align: center;
        }

        .logout-header {
            background: #08c7ed;
            border-bottom: 4px solid #111;
            padding: 30px 20px;
        }

        .logout-icon {
            width: 75px;
            height: 75px;
            background: #ffe36e;
            border: 3px solid #111;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 18px;
            font-size: 35px;
            font-weight: bold;
        }

        h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .logout-content {
            padding: 30px;
        }

        .logout-content p {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            margin: 0 0 25px;
        }

        .home-button {
            display: block;
            background: #ff36a6;
            color: #111;
            border: 3px solid #111;
            padding: 14px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 900;
            box-shadow: 5px 5px 0 #111;
            transition: 0.15s;
        }

        .home-button:hover {
            background: #ffe36e;
            transform: translate(2px, 2px);
            box-shadow: 3px 3px 0 #111;
        }
    </style>
</head>

<body>
    <div class="logout-card">
        <div class="logout-header">
            <div class="logout-icon">✓</div>
            <h1>LOGOUT BERHASIL!</h1>
        </div>

        <div class="logout-content">
            <p>
                Anda telah berhasil keluar dari akun staf.
                Terima kasih telah menggunakan layanan kami!
            </p>

            <a href="index.php" class="home-button">
                KEMBALI KE BERANDA →
            </a>
        </div>
    </div>
</body>
</html>
