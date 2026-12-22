
<?php
require 'koneksi.php';

$user = wajib_login('owner', 'kasir');

$id = (int) ($_GET['id'] ?? 0);

$hasil = query(
    "SELECT t.*, u.nama AS nama_kasir
     FROM transaksis t
     JOIN users u ON t.user_id = u.id
     WHERE t.id = ?",
    [$id]
);

$transaksi = $hasil->fetch_assoc();

if (!$transaksi) {
    die('Transaksi tidak ditemukan.');
}

// Kasir hanya boleh melihat transaksi miliknya sendiri
if ($user['role'] === 'kasir' && $transaksi['user_id'] != $user['id']) {
    die('Anda tidak memiliki akses ke transaksi ini.');
}

$detail = query(
    "SELECT d.*, m.nama_menu
     FROM detail_transaksis d
     JOIN menus m ON d.menu_id = m.id
     WHERE d.transaksi_id = ?",
    [$id]
)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi - Hogsmeade Café</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f5eee2;
            color: #292929;
        }

        .struk {
            max-width: 650px;
            margin: auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
        }

        h1 {
            text-align: center;
            color: #740001;
            margin-bottom: 5px;
        }

        .subjudul {
            text-align: center;
            color: #777;
        }

        .informasi {
            margin: 25px 0;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 5px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #740001;
            color: white;
        }

        .total {
            text-align: right;
            font-size: 20px;
            font-weight: bold;
            color: #740001;
            margin-top: 25px;
        }

        .tombol {
            margin-top: 25px;
            text-align: center;
        }

        button, .kembali {
            display: inline-block;
            padding: 11px 18px;
            background: #740001;
            color: white;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            margin: 5px;
        }

        button:hover, .kembali:hover {
            background: #a00000;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .struk {
                box-shadow: none;
            }

            .tombol {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="struk">

    <h1>Hogsmeade Café</h1>
    <p class="subjudul">Bukti Transaksi Pembelian</p>

    <hr>

    <div class="informasi">
        <strong>Kode Transaksi:</strong>
        <?= e($transaksi['kode_transaksi']) ?><br>

        <strong>Nama Pelanggan:</strong>
        <?= e($transaksi['nama_pelanggan']) ?><br>

        <strong>Nama Kasir:</strong>
        <?= e($transaksi['nama_kasir']) ?><br>

        <strong>Tanggal:</strong>
        <?= e($transaksi['tanggal_transaksi']) ?>
    </div>

    <table>
        <tr>
            <th>Menu</th>
            <th>Harga</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
        </tr>

        <?php foreach ($detail as $item): ?>
        <tr>
            <td><?= e($item['nama_menu']) ?></td>
            <td><?= rupiah($item['harga_satuan']) ?></td>
            <td><?= e($item['jumlah']) ?></td>
            <td><?= rupiah($item['subtotal']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="total">
        Total: <?= rupiah($transaksi['total_bayar']) ?>
    </div>

    <p style="text-align:center; margin-top:30px;">
        Terima kasih telah berkunjung ke Hogsmeade Café!
    </p>

    <div class="tombol">
        <button onclick="window.print()">Cetak Struk</button>

        <?php if ($user['role'] === 'kasir'): ?>
            <a href="kasir.php" class="kembali">Kembali</a>
        <?php else: ?>
            <a href="riwayat.php" class="kembali">Kembali</a>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
