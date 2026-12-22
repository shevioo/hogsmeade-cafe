
<?php
require 'koneksi.php';

$user = wajib_login('owner');

// Tanggal laporan
$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi tanggal
$awal_valid = DateTime::createFromFormat('Y-m-d', $tanggal_awal);
$akhir_valid = DateTime::createFromFormat('Y-m-d', $tanggal_akhir);

if (
    !$awal_valid ||
    $awal_valid->format('Y-m-d') !== $tanggal_awal ||
    !$akhir_valid ||
    $akhir_valid->format('Y-m-d') !== $tanggal_akhir ||
    $tanggal_awal > $tanggal_akhir
) {
    $tanggal_awal = date('Y-m-01');
    $tanggal_akhir = date('Y-m-d');
}

// Ringkasan transaksi
$ringkasan = query(
    "SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_bayar), 0) AS omzet
     FROM transaksis
     WHERE DATE(tanggal_transaksi) BETWEEN ? AND ?",
    [$tanggal_awal, $tanggal_akhir]
)->fetch_assoc();

// Laporan penjualan per menu
$laporan_menu = query(
    "SELECT
        m.nama_menu,
        COALESCE(SUM(d.jumlah), 0) AS jumlah_terjual,
        COALESCE(SUM(d.subtotal), 0) AS total_penjualan
     FROM detail_transaksis d
     JOIN menus m ON d.menu_id = m.id
     JOIN transaksis t ON d.transaksi_id = t.id
     WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ?
     GROUP BY m.id, m.nama_menu
     ORDER BY jumlah_terjual DESC",
    [$tanggal_awal, $tanggal_akhir]
)->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Hogsmeade Café</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f4e8;
            color: #292929;
        }

        header {
            background: #ecb939;
            color: #222;
            padding: 20px 30px;
        }

        header h1 {
            margin: 0 0 5px;
        }

        nav {
            background: #222;
            padding: 14px 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        nav a:hover {
            color: #ecb939;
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
            margin-bottom: 25px;
        }

        .filter {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: end;
        }

        .filter div {
            flex: 1;
            min-width: 180px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            background: #222;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #555;
        }

        .ringkasan {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .kartu {
            flex: 1;
            min-width: 200px;
            background: #ecb939;
            padding: 20px;
            border-radius: 8px;
        }

        .kartu h3 {
            margin-top: 0;
        }

        .angka {
            font-size: 25px;
            font-weight: bold;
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
            background: #222;
            color: white;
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

        @media print {
            nav, .filter-panel, .cetak {
                display: none;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Hogsmeade Café</h1>
    <p>Laporan Penjualan - Hufflepuff</p>
</header>

<nav>
    <a href="index.php">Beranda</a>
    <a href="menu.php">Menu</a>
    <a href="riwayat.php">Riwayat</a>
    <a href="laporan.php">Laporan</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <div class="panel filter-panel">
        <h2>Filter Laporan</h2>

        <form method="GET" class="filter">
            <div>
                <label>Tanggal Awal</label>
                <input
                    type="date"
                    name="tanggal_awal"
                    value="<?= e($tanggal_awal) ?>"
                    required
                >
            </div>

            <div>
                <label>Tanggal Akhir</label>
                <input
                    type="date"
                    name="tanggal_akhir"
                    value="<?= e($tanggal_akhir) ?>"
                    required
                >
            </div>

            <button type="submit">Tampilkan Laporan</button>
        </form>
    </div>

    <div class="panel">
        <h2>Ringkasan Penjualan</h2>

        <p>
            Periode:
            <?= e($tanggal_awal) ?> sampai <?= e($tanggal_akhir) ?>
        </p>

        <div class="ringkasan">
            <div class="kartu">
                <h3>Total Transaksi</h3>
                <div class="angka">
                    <?= e($ringkasan['total_transaksi']) ?>
                </div>
            </div>

            <div class="kartu">
                <h3>Total Omzet</h3>
                <div class="angka">
                    <?= rupiah($ringkasan['omzet']) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Rincian Penjualan Menu</h2>

        <table>
            <tr>
                <th>No.</th>
                <th>Nama Menu</th>
                <th>Jumlah Terjual</th>
                <th>Total Penjualan</th>
            </tr>

            <?php if (count($laporan_menu) > 0): ?>
                <?php $no = 1; ?>

                <?php foreach ($laporan_menu as $item): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= e($item['nama_menu']) ?></td>
                    <td><?= e($item['jumlah_terjual']) ?></td>
                    <td><?= rupiah($item['total_penjualan']) ?></td>
                </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="4" class="kosong">
                        Belum ada penjualan pada periode ini.
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="cetak" style="text-align:center; margin-bottom:30px;">
        <button onclick="window.print()">Cetak Laporan</button>
    </div>

</div>

</body>
</html>
