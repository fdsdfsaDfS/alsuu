<?php
require __DIR__ . '/config.php';

$error = '';

if (!empty($_SESSION['user'])) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $pdo->prepare('SELECT * FROM users WHERE username = :username');
    $statement->execute(['username' => $username]);
    $user = $statement->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        redirect('/index.php');
    }

    $error = 'Kullanici adi veya sifre hatali.';
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giriş - Ders Çalışma Planı</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <div class="brand-mark" aria-label="Ders Çalışma Planı"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="currentColor" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Zm16 0A2.5 2.5 0 0 0 17.5 3H13v15h4.5a2.5 2.5 0 0 1 2.5 2.5v-15ZM6 5h3v2H6V5Zm9 0h3v2h-3V5Z"/></svg></div>
    <h1>Ders Çalışma Planı</h1>
    <p>Hesabiniza giris yapin</p>
    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="auth-form">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Kullanici adi
            <input name="username" autocomplete="username" required autofocus>
        </label>
        <label>Sifre
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="button primary" type="submit">Giris yap</button>
    </form>
</main>
</body>
</html>
