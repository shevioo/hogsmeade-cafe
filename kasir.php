
<?php
require 'koneksi.php';

$user = wajib_login('kasir');

$pesan = '';
$error = '';

if (isset($_GET['sukses'])) {
    $pesan = 'Transaksi berhasil disimpan! Kode transaksi: ' . $_GET['sukses'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    token();

    $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
    $jumlah_menu = $_POST['jumlah'] ?? [];

    if ($nama_pelanggan === '') {
        $nama_pelanggan = 'Umum';
    }

    try {
        $koneksi->begin_transaction();

        // Mengunci data stok selama transaksi berlangsung
        $hasil = $koneksi->query(
            "SELECT id, nama_menu, harga, stok FROM menus WHERE stok > 0 FOR UPDATE"
        );

        $daftar_menu = [];

        while ($row = $hasil->fetch_assoc()) {
            $daftar_menu[$row['id']] = $row;
        }

        $pesanan = [];
        $total_bayar = 0;

        foreach ($jumlah_menu as $id => $jumlah) {
            $id = (int) $id;
            $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

            if ($jumlah === false || $jumlah < 0) {
                throw new Exception('Jumlah pesanan tidak valid.');
            }

            if ($jumlah === 0) {
                continue;
            }

            if (!isset($daftar_menu[$id])) {
                throw new Exception('Menu tidak ditemukan atau stok habis.');
            }

            $menu = $daftar_menu[$id];

            if ($jumlah > (int) $menu['stok']) {
                throw new Exception('Stok ' . $menu['nama_menu'] . ' tidak mencukupi.');
            }

            $subtotal = (int) $menu['harga'] * $jumlah;
            $total_bayar += $subtotal;

            $pesanan[] = [
                'id' => $id,
                'harga' => (int) $menu['harga'],
                'jumlah' => $jumlah,
                'subtotal' => $subtotal
            ];
        }

        if (count($pesanan) === 0) {
            throw new Exception('Pilih minimal satu menu.');
        }

        // Membuat kode transaksi unik
        $kode_transaksi = 'TRX-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(3)));

        // Simpan transaksi utama
        $stmt = $koneksi->prepare(
            "INSERT INTO transaksis
            (kode_transaksi, user_id, nama_pelanggan, total_bayar)
            VALUES (?, ?, ?, ?)"
        );

        $user_id = (int) $user['id'];

        $stmt->bind_param(
            "sisi",
            $kode_transaksi,
            $user_id,
            $nama_pelanggan,
            $total_bayar
        );

        $stmt->execute();
        $transaksi_id = $koneksi->insert_id;
        $stmt->close();

        // Simpan detail transaksi dan kurangi stok
        $stmt_detail = $koneksi->prepare(
            "INSERT INTO detail_transaksis
            (transaksi_id, menu_id, harga_satuan, jumlah, subtotal)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt_stok = $koneksi->prepare(
            "UPDATE menus SET stok = stok - ? WHERE id = ?"
        );

        foreach ($pesanan as $item) {
            $stmt_detail->bind_param(
                "iiiii",
                $transaksi_id,
                $item['id'],
                $item['harga'],
                $item['jumlah'],
                $item['subtotal']
            );

            $stmt_detail->execute();

            $stmt_stok->bind_param(
                "ii",
                $item['jumlah'],
                $item['id']
            );

            $stmt_stok->execute();
        }

        $stmt_detail->close();
        $stmt_stok->close();

        $koneksi->commit();

        header('Location: kasir.php?sukses=' . urlencode($kode_transaksi));
        exit;

    } catch (Throwable $e) {
        $koneksi->rollback();
        $error = $e->getMessage();
    }
}

$menus = query(
    "SELECT * FROM menus WHERE stok > 0 ORDER BY kategori, nama_menu"
)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Hogsmeade Café</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5eee2;
            color: #292929;
        }

        header {
            background: #740001;
            color: white;
            padding: 20px 30px;
        }

        header h1 {
            margin: 0 0 5px;
        }

        nav {
            background: #4b0000;
            padding: 14px 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        nav a:hover {
            color: #d3a625;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .panel {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        input[type="text"] {
            width: 100%;
            margin: 8px 0 18px;
        }

        input[type="number"] {
            width: 75px;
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
            background: #740001;
            color: white;
        }

        button {
            background: #740001;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #a00000;
        }

        .pesan {
            color: green;
            font-weight: bold;
        }

        .error {
            color: red;
            font-weight: bold;
        }

        .total {
            font-size: 20px;
            font-weight: bold;
            margin: 20px 0;
            color: #740001;
        }

        @media (max-width: 650px) {
            .panel {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Hogsmeade Café</h1>
    <p>Transaksi Kasir - Gryffindor</p>
</header>

<nav>
    <a href="index.php">Beranda</a>
    <a href="menu.php">Menu</a>
    <a href="kasir.php">Transaksi</a>
    <a href="riwayat.php">Riwayat</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <?php if ($pesan): ?>
        <p class="pesan"><?= e($pesan) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="panel">
        <h2>Transaksi Penjualan</h2>

        <form method="POST">
            <?php token(); ?>

            <label>Nama Pelanggan</label>
            <input type="text" name="nama_pelanggan"
                   placeholder="Masukkan nama pelanggan">

            <h3>Pilih Menu</h3>

            <table>
                <tr>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Jumlah</th>
                </tr>

                <?php foreach ($menus as $menu): ?>
                <tr>
                    <td><?= e($menu['nama_menu']) ?></td>
                    <td><?= e($menu['kategori']) ?></td>
                    <td><?= rupiah($menu['harga']) ?></td>
                    <td><?= e($menu['stok']) ?></td>
                    <td>
                        <input
                            type="number"
                            name="jumlah[<?= e($menu['id']) ?>]"
                            min="0"
                            max="<?= e($menu['stok']) ?>"
                            value="0"
                        >
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <button type="submit">Simpan Transaksi</button>
        </form>
    </div>

</div>

</body>
</html>
