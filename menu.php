<?php
require 'koneksi.php';

$user = wajib_login();
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    token();

    if ($user['role'] !== 'admin') {
        die('Akses ditolak.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_menu'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $harga = (int) ($_POST['harga'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 0);

    if ($aksi === 'tambah' || $aksi === 'edit') {
        if ($nama === '' || !in_array($kategori, ['Kopi', 'Non-Kopi', 'Makanan'], true) || $harga <= 0 || $stok < 0) {
            $error = 'Data menu tidak valid.';
        } else {
            $gambar = null;

            if (!empty($_FILES['gambar']['name'])) {
                $file = $_FILES['gambar'];
                $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if (!in_array($ekstensi, ['jpg', 'jpeg', 'png'], true)) {
                    $error = 'Format gambar harus JPG, JPEG, atau PNG.';
                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $error = 'Ukuran gambar maksimal 2 MB.';
                } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Upload gambar gagal.';
                } else {
                    $info = getimagesize($file['tmp_name']);

                    if ($info === false) {
                        $error = 'File yang diunggah bukan gambar yang valid.';
                    } else {
                        if (!is_dir('uploads')) {
                            mkdir('uploads', 0755, true);
                        }

                        $gambar = uniqid('menu_', true) . '.' . $ekstensi;

                        if (!move_uploaded_file($file['tmp_name'], 'uploads/' . $gambar)) {
                            $error = 'Gagal menyimpan gambar.';
                        }
                    }
                }
            }

            if ($error === '') {
                if ($aksi === 'tambah') {
                    query(
                        "INSERT INTO menus (nama_menu, kategori, harga, stok, gambar)
                         VALUES (?, ?, ?, ?, ?)",
                        [$nama, $kategori, $harga, $stok, $gambar]
                    );

                    $pesan = 'Menu berhasil ditambahkan.';
                } else {
                    $id = (int) ($_POST['id'] ?? 0);

                    if ($gambar !== null) {
                        query(
                            "UPDATE menus SET nama_menu=?, kategori=?, harga=?, stok=?, gambar=? WHERE id=?",
                            [$nama, $kategori, $harga, $stok, $gambar, $id]
                        );
                    } else {
                        query(
                            "UPDATE menus SET nama_menu=?, kategori=?, harga=?, stok=? WHERE id=?",
                            [$nama, $kategori, $harga, $stok, $id]
                        );
                    }

                    $pesan = 'Menu berhasil diperbarui.';
                }
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);

        try {
            query("DELETE FROM menus WHERE id=?", [$id]);
            $pesan = 'Menu berhasil dihapus.';
        } catch (mysqli_sql_exception $e) {
            $error = 'Menu tidak bisa dihapus karena sudah tercatat dalam transaksi.';
        }
    }
}

$menus = query("SELECT * FROM menus ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Hogsmeade Café</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eef1f7;
            color: #222;
        }

        header {
            background: #0e1a40;
            color: white;
            padding: 20px 30px;
        }

        header h1 {
            margin: 0 0 5px;
        }

        nav {
            background: #162653;
            padding: 14px 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        nav a:hover {
            color: #d6b36a;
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

        input, select {
            width: 100%;
            padding: 10px;
            margin: 7px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            background: #0e1a40;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #946b2d;
        }

        .hapus {
            background: #a32626;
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
            background: #0e1a40;
            color: white;
        }

        .gambar {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 5px;
        }

        .pesan {
            color: green;
        }

        .error {
            color: red;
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
    <p>Manajemen Menu - Ravenclaw</p>
</header>

<nav>
    <a href="index.php">Beranda</a>
    <a href="menu.php">Menu</a>

    <?php if ($user['role'] === 'kasir'): ?>
        <a href="kasir.php">Transaksi</a>
    <?php endif; ?>

    <?php if (in_array($user['role'], ['owner', 'kasir'], true)): ?>
        <a href="riwayat.php">Riwayat</a>
    <?php endif; ?>

    <?php if ($user['role'] === 'owner'): ?>
        <a href="laporan.php">Laporan</a>
    <?php endif; ?>

    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <?php if ($pesan): ?>
        <p class="pesan"><?= e($pesan) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($user['role'] === 'admin'): ?>
    <div class="panel">
        <h2>Tambah Menu</h2>

        <form method="POST" enctype="multipart/form-data">
            <?php token(); ?>
            <input type="hidden" name="aksi" value="tambah">

            <label>Nama Menu</label>
            <input type="text" name="nama_menu" required>

            <label>Kategori</label>
            <select name="kategori" required>
                <option value="">Pilih Kategori</option>
                <option value="Kopi">Kopi</option>
                <option value="Non-Kopi">Non-Kopi</option>
                <option value="Makanan">Makanan</option>
            </select>

            <label>Harga</label>
            <input type="number" name="harga" min="1" required>

            <label>Stok</label>
            <input type="number" name="stok" min="0" required>

            <label>Gambar Menu</label>
            <input type="file" name="gambar" accept=".jpg,.jpeg,.png">

            <button type="submit">Tambah Menu</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="panel">
        <h2>Daftar Menu</h2>

        <table>
            <tr>
                <th>Gambar</th>
                <th>Nama Menu</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <?php if ($user['role'] === 'admin'): ?>
                    <th>Aksi</th>
                <?php endif; ?>
            </tr>

            <?php foreach ($menus as $menu): ?>
            <tr>
                <td>
                    <?php if ($menu['gambar']): ?>
                        <img class="gambar" src="uploads/<?= e($menu['gambar']) ?>" alt="Gambar menu">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <td><?= e($menu['nama_menu']) ?></td>
                <td><?= e($menu['kategori']) ?></td>
                <td><?= rupiah($menu['harga']) ?></td>
                <td><?= e($menu['stok']) ?></td>

                <?php if ($user['role'] === 'admin'): ?>
                <td>
                    <form method="POST" enctype="multipart/form-data">
                        <?php token(); ?>
                        <input type="hidden" name="aksi" value="edit">
                        <input type="hidden" name="id" value="<?= e($menu['id']) ?>">

                        <input type="text" name="nama_menu" value="<?= e($menu['nama_menu']) ?>" required>

                        <select name="kategori" required>
                            <option value="Kopi" <?= $menu['kategori'] === 'Kopi' ? 'selected' : '' ?>>Kopi</option>
                            <option value="Non-Kopi" <?= $menu['kategori'] === 'Non-Kopi' ? 'selected' : '' ?>>Non-Kopi</option>
                            <option value="Makanan" <?= $menu['kategori'] === 'Makanan' ? 'selected' : '' ?>>Makanan</option>
                        </select>

                        <input type="number" name="harga" value="<?= e($menu['harga']) ?>" min="1" required>
                        <input type="number" name="stok" value="<?= e($menu['stok']) ?>" min="0" required>

                        <input type="file" name="gambar" accept=".jpg,.jpeg,.png">

                        <button type="submit">Simpan Edit</button>
                    </form>

                    <form method="POST" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                        <?php token(); ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= e($menu['id']) ?>">
                        <button type="submit" class="hapus">Hapus</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

</div>

</body>
</html>