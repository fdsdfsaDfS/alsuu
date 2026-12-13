<?php
require __DIR__ . '/config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim($_POST['name'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name === '' || $username === '' || strlen($password) < 8) {
        $error = 'Tum alanlari doldurun ve sifre en az 8 karakter olsun.';
    } else {
        $check = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ((int) $check > 0) {
            $error = 'Kurulum zaten tamamlanmis.';
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, "admin")'
            );
            $statement->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['setup_complete'] = true;
            $message = 'Yoneticiniz olusturuldu. Simdi giris yapabilirsiniz.';
        }
    }
}

$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>İlk Kurulum - Ders Çalışma Planı</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <h1>Ilk Kurulum</h1>
    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
        <a class="button primary" href="login.php">Giris sayfasina git</a>
    <?php elseif ($userCount > 0): ?>
        <div class="alert">Kurulum zaten tamamlanmis.</div>
        <a class="button primary" href="login.php">Giris yap</a>
    <?php else: ?>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label>Ad soyad
                <input name="name" required>
            </label>
            <label>Kullanici adi
                <input name="username" required>
            </label>
            <label>Sifre
                <input type="password" name="password" minlength="8" required>
            </label>
            <button class="button primary" type="submit">Yoneticiyi olustur</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
