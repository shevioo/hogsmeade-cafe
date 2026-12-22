
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$koneksi = new mysqli(
    'localhost',
    'root',
    '',
    'hogsmeade_cafe'
);

$koneksi->set_charset('utf8mb4');

// Fungsi untuk menjalankan query
function query($sql, $data = []) {
    global $koneksi;

    $stmt = $koneksi->prepare($sql);

    if (!empty($data)) {
        $types = '';

        foreach ($data as $value) {
            if (is_int($value)) {
                $types .= 'i';
            } else {
                $types .= 's';
            }
        }

        $stmt->bind_param($types, ...$data);
    }

    $stmt->execute();

    return $stmt->get_result();
}

// Fungsi keamanan output HTML
function e($data) {
    return htmlspecialchars(
        (string) $data,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Fungsi format rupiah
function rupiah($angka) {
    return 'Rp' . number_format(
        $angka,
        0,
        ',',
        '.'
    );
}

// Fungsi mengecek login dan hak akses
function wajib_login(...$roles) {

    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }

    if (
        !empty($roles) &&
        !in_array($_SESSION['user']['role'], $roles)
    ) {
        http_response_code(403);
        die('Anda tidak memiliki hak akses.');
    }

    return $_SESSION['user'];
}

// Fungsi token keamanan form
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

function token() {
    echo '<input type="hidden" name="token" value="' .
        e($_SESSION['token']) . '">';
}

// Validasi token setiap form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['token']) ||
        !hash_equals($_SESSION['token'], $_POST['token'])
    ) {
        die('Sesi tidak valid. Silakan muat ulang halaman.');
    }
}
?>
