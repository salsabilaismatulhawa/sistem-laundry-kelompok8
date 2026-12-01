
<?php
include 'db.php';
include 'auth.php';

if (isset($_POST['login'])) {
    $q = pg_query_params($conn, "SELECT * FROM akun_login WHERE username = $1", [$_POST['username']]);
    $akun = pg_fetch_assoc($q);

    if ($akun && password_verify($_POST['password'], $akun['password'])) {
        $_SESSION['akunid']    = $akun['akunid'];
        $_SESSION['username']  = $akun['username'];
        $_SESSION['role']      = $akun['role'];
        $_SESSION['pegawaiid'] = $akun['pegawaiid'];

        if ($akun['role'] === 'operator')  header("Location: proses.php");
        elseif ($akun['role'] === 'kurir') header("Location: pengiriman.php");
        else                               header("Location: transaksi.php");
        exit;
    } else {
        $error = "Username atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Staf | Laundry Pop</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #073da8;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            color: #111;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: #fff;
            border: 4px solid #111;
            box-shadow: 10px 10px 0 #ff36a6;
        }

        .login-header {
            background: #08c7ed;
            border-bottom: 4px solid #111;
            padding: 25px 30px;
            text-align: center;
        }

        .login-header .tag {
            display: inline-block;
            background: #ffe36e;
            border: 2px solid #111;
            padding: 5px 12px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .login-header h1 {
            margin: 0;
            font-size: 30px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: -1px;
        }

        .login-header p {
            margin: 8px 0 0;
            font-size: 13px;
        }

        .login-form {
            padding: 30px;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            margin: 0 0 7px;
            font-size: 22px;
            font-weight: 900;
        }

        .welcome p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 2px solid #111;
            background: #f5f5f5;
            font-size: 14px;
            outline: none;
        }

        input:focus {
            background: #e8faff;
            border-color: #073da8;
            box-shadow: 4px 4px 0 #08c7ed;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            background: #ff36a6;
            color: #111;
            border: 3px solid #111;
            font-size: 15px;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 5px 5px 0 #111;
            transition: 0.15s;
        }

        button:hover {
            background: #ffe36e;
            transform: translate(2px, 2px);
            box-shadow: 3px 3px 0 #111;
        }

        .error {
            background: #ffe1e1;
            border: 2px solid #d00000;
            color: #b00000;
            padding: 11px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .back-link {
            display: block;
            margin-top: 25px;
            text-align: center;
            color: #073da8;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
        }

        .back-link:hover {
            color: #ff36a6;
            text-decoration: underline;
        }

        .login-footer {
            background: #111;
            color: white;
            text-align: center;
            padding: 12px;
            font-size: 11px;
            letter-spacing: 1px;
        }

        @media (max-width: 480px) {
            .login-form {
                padding: 23px;
            }

            .login-header h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">

        <div class="login-header">
            <span class="tag">STAFF ACCESS</span>
            <h1>LAUNDRY POP!</h1>
            <p>One login, all your laundry tasks.</p>
        </div>

        <div class="login-form">
            <div class="welcome">
                <h2>Welcome Back!</h2>
                <p>Silakan masuk menggunakan akun staf Anda.</p>
            </div>

            <?php if (isset($error)) : ?>
                <div class="error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username"
                       placeholder="Masukkan username"
                       autocomplete="username" required>

                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Masukkan password"
                       autocomplete="current-password" required>

                <button type="submit" name="login">
                    MASUK SEKARANG →
                </button>
            </form>

            <a href="index.php" class="back-link">
                ← Kembali ke halaman utama
            </a>
        </div>

       
    </div>
</body>
</html>
