
<?php
require 'koneksi.php';

$user = wajib_login('owner', 'kasir');

// Owner melihat semua transaksi
if ($user['role'] === 'owner') {
    $riwayat = query(
        "SELECT t.*, u.nama AS nama_kasir
         FROM transaksis t
         JOIN users u ON t.user_id = u.id
         ORDER BY t.tanggal_transaksi DESC"
    )->fetch_all(MYSQLI_ASSOC);
} else {
    // Kasir hanya melihat transaksi miliknya
    $riwayat = query(
        "SELECT t.*, u.nama AS nama_kasir
         FROM transaksis t
         JOIN users u ON t.user_id = u.id
         WHERE t.user_id = ?
         ORDER BY t.tanggal_transaksi DESC",
        [$user['id']]
    )->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Hogsmeade Café</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #edf2ee;
            color: #292929;
        }

        header {
            background: #1a472a;
            color: white;
            padding: 20px 30px;
        }

        header h1 {
            margin: 0 0 5px;
        }

        nav {
            background: #0e2b1b;
            padding: 14px 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        nav a:hover {
            color: #c0c0c0;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .panel {
            background: white;
            padding: 22px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #1a472a;
            color: white;
        }

        .detail {
            display: inline-block;
            background: #1a472a;
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 5px;
        }

        .detail:hover {
            background: #28633d;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media (max-width: 700px) {
            .panel {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Hogsmeade Café</h1>
    <p>Riwayat Transaksi - Slytherin</p>
</header>

<nav>
    <a href="index.php">Beranda</a>
    <a href="menu.php">Menu</a>

    <?php if ($user['role'] === 'kasir'): ?>
        <a href="kasir.php">Transaksi</a>
    <?php endif; ?>

    <a href="riwayat.php">Riwayat</a>

    <?php if ($user['role'] === 'owner'): ?>
        <a href="laporan.php">Laporan</a>
    <?php endif; ?>

    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <div class="panel">
        <h2>Daftar Riwayat Transaksi</h2>

        <table>
            <tr>
                <th>No.</th>
                <th>Kode Transaksi</th>
                <th>Nama Pelanggan</th>
                <th>Nama Kasir</th>
                <th>Tanggal</th>
                <th>Total Pembayaran</th>
                <th>Aksi</th>
            </tr>

            <?php if (count($riwayat) > 0): ?>
                <?php $no = 1; ?>

                <?php foreach ($riwayat as $transaksi): ?>
                <tr>
                    <td><?= $no++ ?></td>

                    <td><?= e($transaksi['kode_transaksi']) ?></td>

                    <td><?= e($transaksi['nama_pelanggan']) ?></td>

                    <td><?= e($transaksi['nama_kasir']) ?></td>

                    <td><?= e($transaksi['tanggal_transaksi']) ?></td>

                    <td><?= rupiah($transaksi['total_bayar']) ?></td>

                    <td>
                        <a
                            href="detail.php?id=<?= e($transaksi['id']) ?>"
                            class="detail"
                        >
                            Detail
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="7" class="kosong">
                        Belum ada transaksi.
                    </td>
                </tr>
            <?php endif; ?>

        </table>
    </div>

</div>

</body>
</html>
