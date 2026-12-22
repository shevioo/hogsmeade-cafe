
<?php
require 'koneksi.php';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = query(
        'SELECT * FROM users WHERE username = ?',
        [$username]
    )->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'username' => $user['username'],
            'role' => $user['role']
        ];

        header('Location: index.php');
        exit;

    } else {
        $error = 'Username atau password salah!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login - Hogsmeade Café</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Georgia, serif;
    background: #21180f;
    color: #f5e6c8;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-box {
    width: 350px;
    max-width: 90%;
    padding: 35px;
    background: #352719;
    border: 2px solid #b79550;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 0 25px rgba(183,149,80,0.2);
}

.icon {
    font-size: 55px;
}

h1 {
    color: #e2bd72;
    margin-bottom: 5px;
}

.subtitle {
    color: #c8b99f;
    font-size: 13px;
    margin-bottom: 25px;
}

input {
    width: 100%;
    padding: 12px;
    margin: 9px 0;
    border: 1px solid #a88b56;
    border-radius: 5px;
    background: #f5ead6;
    font-size: 14px;
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    background: #b79550;
    color: #21180f;
    border: none;
    border-radius: 5px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #e2bd72;
}

.error {
    color: #ff9999;
    font-size: 13px;
}
</style>
</head>

<body>

<div class="login-box">

    <div class="icon">🪄</div>

    <h1>Hogsmeade Café</h1>

    <p class="subtitle">
        Where Every Cup Holds a Little Magic
    </p>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <?php token(); ?>

        <input
            type="text"
            name="username"
            placeholder="Username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">Masuk ke Kedai</button>

    </form>

</div>

</body>
</html>
