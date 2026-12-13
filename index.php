<?php
require __DIR__ . '/config.php';
requireLogin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $planDate = $_POST['plan_date'] ?? '';
        $startTime = $_POST['start_time'] ?: null;
        $endTime = $_POST['end_time'] ?: null;
        $status = in_array($_POST['status'] ?? '', ['planned', 'in_progress', 'done', 'cancelled'], true)
            ? $_POST['status'] : 'planned';
        $subject = trim($_POST['subject'] ?? '');
        $questionsSolved = max(0, (int) ($_POST['questions_solved'] ?? 0));
        $videosWatched = max(0, (int) ($_POST['videos_watched'] ?? 0));
        $resourceLinks = trim($_POST['resource_links'] ?? '');
        $assigneeId = $_POST['assignee_id'] !== '' ? (int) $_POST['assignee_id'] : null;

        if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate)) {
            $error = 'Baslik ve tarih zorunlu.';
        } else {
            if ($id > 0) {
                $statement = $pdo->prepare(
                    'UPDATE plans SET title=?, description=?, plan_date=?, start_time=?, end_time=?, status=?,
                     subject=?, questions_solved=?, videos_watched=?, resource_links=?, assignee_id=? WHERE id=?'
                );
                $statement->execute([$title, $description, $planDate, $startTime, $endTime, $status,
                    $subject, $questionsSolved, $videosWatched, $resourceLinks, $assigneeId, $id]);
                $message = 'Plan guncellendi.';
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO plans (title, description, plan_date, start_time, end_time, status,
                     subject, questions_solved, videos_watched, resource_links, assignee_id, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([$title, $description, $planDate, $startTime, $endTime, $status,
                    $subject, $questionsSolved, $videosWatched, $resourceLinks, $assigneeId, $_SESSION['user']['id']]);
                $message = 'Plan olusturuldu.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) $_POST['id'];
        $pdo->prepare('DELETE FROM plans WHERE id=?')->execute([$id]);
        $message = 'Plan silindi.';
    }
}

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));

$statement = $pdo->prepare(
    'SELECT p.*, u.name AS assignee_name
     FROM plans p LEFT JOIN users u ON u.id=p.assignee_id
     WHERE p.plan_date BETWEEN ? AND ? ORDER BY p.plan_date, p.start_time'
);
$statement->execute([$start, $end]);
$plans = $statement->fetchAll();

$plansByDate = [];
foreach ($plans as $plan) {
    $plansByDate[$plan['plan_date']][] = $plan;
}
$users = $pdo->query('SELECT id, name FROM users ORDER BY name')->fetchAll();

$previous = date('Y-m', strtotime($start . ' -1 month'));
$next = date('Y-m', strtotime($start . ' +1 month'));
$turkishMonths = [
    1 => 'Ocak', 'Subat', 'Mart', 'Nisan', 'Mayis', 'Haziran',
    'Temmuz', 'Agustos', 'Eylul', 'Ekim', 'Kasım', 'Aralik',
];
$monthTitle = $turkishMonths[(int) date('n', strtotime($start))] . ' ' . date('Y', strtotime($start));
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Takvim - Ders Çalışma Planı</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="content">
        <header class="topbar">
            <div>
                <p class="eyebrow">Takvim</p>
                <h1><?= e($monthTitle) ?></h1>
            </div>
            <div class="topbar-actions">
                <a class="button ghost" href="?month=<?= e($previous) ?>">&#8592;</a>
                <a class="button ghost" href="?month=<?= date('Y-m') ?>">Bugun</a>
                <a class="button ghost" href="?month=<?= e($next) ?>">&#8594;</a>
                <button class="button primary" type="button" data-open-plan>+ Yeni plan</button>
            </div>
        </header>

        <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

        <section class="calendar">
            <div class="calendar-head"><span>Pzt</span><span>Sal</span><span>Car</span><span>Per</span><span>Cum</span><span>Cmt</span><span>Paz</span></div>
            <div class="calendar-grid">
                <?php
                $first = new DateTime($start);
                $offset = (int) $first->format('N') - 1;
                $daysInMonth = (int) $first->format('t');
                for ($i = 0; $i < $offset; $i++): ?>
                    <div class="day empty"></div>
                <?php endfor;
                for ($day = 1; $day <= $daysInMonth; $day++):
                    $date = $month . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                    $isToday = $date === date('Y-m-d');
                ?>
                    <div class="day <?= $isToday ? 'today' : '' ?>">
                        <button class="day-number" type="button" data-open-plan data-date="<?= e($date) ?>" title="Bu gune plan ekle"><?= $day ?></button>
                        <?php foreach ($plansByDate[$date] ?? [] as $plan): ?>
                            <button class="plan-chip status-<?= e($plan['status']) ?>" type="button"
                                data-edit-plan
                                data-id="<?= (int) $plan['id'] ?>"
                                data-title="<?= e($plan['title']) ?>"
                                data-description="<?= e($plan['description'] ?? '') ?>"
                                data-date="<?= e($plan['plan_date']) ?>"
                                data-start="<?= e($plan['start_time'] ?? '') ?>"
                                data-end="<?= e($plan['end_time'] ?? '') ?>"
                                data-status="<?= e($plan['status']) ?>"
                                data-subject="<?= e($plan['subject'] ?? '') ?>"
                                data-questions="<?= (int) $plan['questions_solved'] ?>"
                                data-videos="<?= (int) $plan['videos_watched'] ?>"
                                data-links="<?= e($plan['resource_links'] ?? '') ?>"
                                data-assignee="<?= (int) ($plan['assignee_id'] ?? 0) ?>">
                                <?php if ($plan['start_time']): ?><span><?= e(substr($plan['start_time'], 0, 5)) ?></span><?php endif; ?>
                                <?= e($plan['title']) ?>
                                <?php if ((int) $plan['questions_solved'] > 0): ?>
                                    <small><?= (int) $plan['questions_solved'] ?> soru</small>
                                <?php endif; ?>
                                <?php if ((int) $plan['videos_watched'] > 0): ?>
                                    <small><?= (int) $plan['videos_watched'] ?> video</small>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    </main>
</div>

<dialog id="plan-dialog">
    <form method="post" class="modal-form">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" id="plan-id" value="0">
        <div class="modal-header">
            <h2 id="dialog-title">Yeni plan</h2>
            <button type="button" class="icon-button" data-close-modal>&times;</button>
        </div>
        <label>Baslik
            <input name="title" id="plan-title" required>
        </label>
        <label>Aciklama
            <textarea name="description" id="plan-description" rows="3"></textarea>
        </label>
        <div class="form-row">
            <label>Ders / Konu
                <input name="subject" id="plan-subject" placeholder="Orn. Matematik - Türev">
            </label>
            <label>Çözülen soru sayısı
                <input type="number" name="questions_solved" id="plan-questions" min="0" value="0">
            </label>
        </div>
        <div class="form-row">
            <label>İzlenen video sayısı
                <input type="number" name="videos_watched" id="plan-videos" min="0" value="0">
            </label>
            <label>Durum
                <select name="status" id="plan-status">
                    <option value="planned">Planlandi</option>
                    <option value="in_progress">Devam ediyor</option>
                    <option value="done">Tamamlandi</option>
                    <option value="cancelled">Iptal</option>
                </select>
            </label>
        </div>
        <label>Video / kaynak linkleri
            <textarea name="resource_links" id="plan-links" rows="3" placeholder="Her satira bir link yazin&#10;https://..."></textarea>
        </label>
        <div id="plan-link-preview" class="link-preview"></div>
        <div class="form-row">
            <label>Tarih
                <input type="date" name="plan_date" id="plan-date" required>
            </label>
            <label>Atanan kisi
                <select name="assignee_id" id="plan-assignee">
                    <option value="">Atanmadı</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['id'] ?>"><?= e($user['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="form-row">
            <label>Baslangic
                <input type="time" name="start_time" id="plan-start">
            </label>
            <label>Bitis
                <input type="time" name="end_time" id="plan-end">
            </label>
        </div>
        <div class="modal-actions">
            <button type="button" class="button danger" id="delete-plan-button">Sil</button>
            <button type="button" class="button ghost" data-close-modal>Iptal</button>
            <button type="submit" class="button primary">Kaydet</button>
        </div>
    </form>
</dialog>

<script src="assets/app.js"></script>
</body>
</html>
