<?php
require __DIR__ . '/config.php';
requireAdmin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] === 'admin' ? 'admin' : 'member';

        if ($name === '' || $username === '' || strlen($password) < 8) {
            $error = 'Tum alanlari doldurun; sifre en az 8 karakter olsun.';
        } else {
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, ?)'
                );
                $statement->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                $message = 'Kullanici olusturuldu.';
            } catch (PDOException $exception) {
                $error = 'Bu kullanici adi zaten kullaniliyor.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) $_POST['id'];
        if ($id === (int) $_SESSION['user']['id']) {
            $error = 'Kendi hesabinizi silemezsiniz.';
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            $message = 'Kullanici silindi.';
        }
    }
}

$users = $pdo->query(
    'SELECT id, name, username, role, created_at FROM users ORDER BY created_at DESC'
)->fetchAll();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kullanıcılar - Ders Çalışma Planı</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="content">
        <header class="topbar">
            <div>
                <p class="eyebrow">Yonetim</p>
                <h1>Kullanicilar</h1>
            </div>
        </header>

        <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

        <section class="grid-users">
            <form method="post" class="panel form-panel">
                <h2>Yeni kullanici</h2>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="create">
                <label>Ad soyad
                    <input name="name" required>
                </label>
                <label>Kullanici adi
                    <input name="username" required>
                </label>
                <label>Sifre
                    <input type="password" name="password" minlength="8" required>
                </label>
                <label>Yetki
                    <select name="role">
                        <option value="member">Uye</option>
                        <option value="admin">Yonetici</option>
                    </select>
                </label>
                <button class="button primary" type="submit">Olustur</button>
            </form>

            <section class="panel">
                <h2>Hesaplar</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Ad</th><th>Kullanici adi</th><th>Yetki</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= e($user['name']) ?></td>
                                <td><?= e($user['username']) ?></td>
                                <td><span class="badge"><?= e($user['role'] === 'admin' ? 'Yonetic' : 'Uye') ?></span></td>
                                <td>
                                    <?php if ((int) $user['id'] !== (int) $_SESSION['user']['id']): ?>
                                    <form method="post" onsubmit="return confirm('Kullanici silinsin mi?')">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <button class="icon-button danger" type="submit" title="Sil">&times;</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </main>
</div>
</body>
</html>
