
<?php
require 'koneksi.php';

$user = wajib_login();

$jumlah_menu = query(
    'SELECT COUNT(*) AS total FROM menus'
)->fetch_assoc()['total'];

$jumlah_transaksi = query(
    'SELECT COUNT(*) AS total FROM transaksis'
)->fetch_assoc()['total'];

$role = $user['role'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Beranda - Hogsmeade Café</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Georgia, serif;
    background: #f5eee2;
    color: #352719;
}

/* NAVIGASI */
nav {
    background: #740001;
    padding: 20px 35px;
    border-bottom: 4px solid #d3a625;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.brand {
    color: #d3a625;
    font-size: 21px;
    font-weight: bold;
}

nav a {
    color: #fff3d6;
    text-decoration: none;
    margin-left: 18px;
    font-size: 14px;
}

nav a:hover {
    color: #d3a625;
}

/* KONTEN */
.container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 20px;
}

/* WELCOME */
.welcome {
    background: #740001;
    color: #fff3d6;
    padding: 40px;
    border-radius: 10px;
    border-left: 7px solid #d3a625;
}

.welcome h1 {
    color: #e6bd55;
    font-size: 32px;
    margin-top: 0;
}

.welcome p {
    line-height: 1.7;
}

/* KARTU */
.cards {
    display: flex;
    gap: 20px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.card {
    background: #fff;
    padding: 25px;
    flex: 1;
    min-width: 220px;
    border: 1px solid #e0cda8;
    border-top: 5px solid #d3a625;
    border-radius: 8px;
}

.card h3 {
    color: #740001;
}

.card h2 {
    color: #b18a2c;
    font-size: 32px;
    margin: 10px 0;
}

.card p {
    color: #777;
    font-size: 14px;
}

/* FOOTER */
footer {
    text-align: center;
    color: #806b50;
    font-size: 13px;
    margin-top: 50px;
    padding: 20px;
}

@media (max-width: 600px) {
    nav {
        padding: 15px;
    }

    nav a {
        margin: 5px;
    }

    .welcome {
        padding: 25px;
    }

    .welcome h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<nav>

    <div class="brand">
        🦁 HOGSMEADE CAFÉ
    </div>

    <div>
        <a href="index.php">Beranda</a>

        <a href="menu.php">Menu</a>

        <?php if ($role === 'kasir'): ?>
            <a href="kasir.php">Transaksi</a>
        <?php endif; ?>

        <?php if ($role === 'owner' || $role === 'kasir'): ?>
            <a href="riwayat.php">Riwayat</a>
        <?php endif; ?>

        <?php if ($role === 'owner'): ?>
            <a href="laporan.php">Laporan</a>
        <?php endif; ?>

        <a href="logout.php">Logout</a>
    </div>

</nav>

<div class="container">

    <div class="welcome">

        <h1>Welcome to Hogsmeade Café!</h1>

        <p>
            Selamat datang,
            <b><?= e($user['nama']) ?></b>!
        </p>

        <p>
            Role: <?= e(ucfirst($role)) ?>
        </p>

        <p>
            Where Every Cup Holds a Little Magic.
            Nikmati keajaiban dalam setiap sajian kami.
        </p>

    </div>

    <div class="cards">

        <div class="card">

            <h3>☕ Jumlah Menu</h3>

            <h2><?= $jumlah_menu ?></h2>

            <p>Menu yang terdaftar di Hogsmeade Café.</p>

        </div>

        <?php if ($role === 'owner'): ?>

        <div class="card">

            <h3>📜 Total Transaksi</h3>

            <h2><?= $jumlah_transaksi ?></h2>

            <p>Seluruh transaksi yang telah tercatat.</p>

        </div>

        <?php endif; ?>

    </div>

</div>

<footer>
    Hogsmeade Café &copy; 2026
    <br>
    Gryffindor Edition
</footer>

</body>
</html>
