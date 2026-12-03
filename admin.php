<?php
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $allowed_statuses = ['Новая', 'В работе', 'Готов', 'Отменена'];

    if (in_array($status, $allowed_statuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
    }
    $redirectStatus = urlencode($_GET['status'] ?? '');
    $redirectSearch = urlencode($_GET['q'] ?? '');
    header("Location: admin.php?updated=1"
        . ($redirectStatus ? "&status=$redirectStatus" : "")
        . ($redirectSearch ? "&q=$redirectSearch" : ""));
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$searchQuery = trim($_GET['q'] ?? '');
$allowedFilters = ['Новая', 'В работе', 'Готов', 'Отменена'];

$conditions = [];
$params = [];

if (in_array($statusFilter, $allowedFilters)) {
    $conditions[] = "o.status = ?";
    $params[] = $statusFilter;
}

if ($searchQuery !== '') {
    $conditions[] = "(u.full_name LIKE ? OR u.phone LIKE ? OR o.comment LIKE ?)";
    $like = "%$searchQuery%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

$perPage = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id $whereSql");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

$sql = "
    SELECT o.*, u.full_name, u.phone, a.title AS album_title, a.price
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN album_types a ON o.album_type_id = a.id
    $whereSql
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

function getBadgeClass($status) {
    return match($status) {
        'Новая' => 'badge-new',
        'В работе' => 'badge-work',
        'Готов' => 'badge-done',
        'Отменена' => 'badge-cancel',
        default => 'badge-new'
    };
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора — КлассБук</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <a href="admin.php" class="brand">📸 КлассБук <span style="font-size:0.75rem; background:#EEF2FF; padding:2px 8px; border-radius:6px;">ADMIN</span></a>
        <div class="nav-user">
            <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Выйти</a>
        </div>
    </header>

    <main class="container">
        <section class="card">
            <div class="toolbar">
                <h2>Управление заявками (<?= $totalRows ?>)</h2>

                <form method="GET" class="search-box">
                    <?php if ($statusFilter): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                    <?php endif; ?>
                    <input type="search" name="q" placeholder="Поиск по ФИО, телефону, школе..." value="<?= htmlspecialchars($searchQuery) ?>">
                    <button type="submit" class="btn btn-sm">Найти</button>
                </form>
            </div>

            <div class="filter-pills" style="margin-bottom: 16px;" role="group" aria-label="Фильтр заявок по статусу">
                <a href="admin.php<?= $searchQuery ? '?q=' . urlencode($searchQuery) : '' ?>" class="btn btn-sm <?= $statusFilter === '' ? '' : 'btn-outline' ?>">Все</a>
                <?php foreach ($allowedFilters as $st): ?>
                    <a href="admin.php?status=<?= urlencode($st) ?><?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>"
                       class="btn btn-sm <?= $statusFilter === $st ? '' : 'btn-outline' ?>">
                        <?= htmlspecialchars($st) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($orders)): ?>
                <p style="color: var(--text-muted); padding: 16px 0;">Заявок не найдено.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Клиент</th>
                                <th>Альбом и комментарий</th>
                                <th>Сумма</th>
                                <th>Дата съёмки</th>
                                <th>Статус</th>
                                <th>Действие</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= $order['id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($order['phone']) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($order['album_title']) ?> (<?= $order['quantity'] ?> шт.)
                                        <?php if (!empty($order['comment'])): ?>
                                            <br><small style="color: var(--primary);">📝 <?= htmlspecialchars($order['comment']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= number_format($order['quantity'] * $order['price'], 0, '', ' ') ?> ₽</strong></td>
                                    <td><?= date('d.m.Y', strtotime($order['shooting_date'])) ?></td>
                                    <td><span class="badge <?= getBadgeClass($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></td>
                                    <td>
                                        <form method="POST" style="display:flex; gap:6px;">
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <select name="status" style="padding: 6px 10px; font-size: 0.85rem;">
                                                <?php foreach ($allowedFilters as $st): ?>
                                                    <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm">ОК</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Навигация по страницам">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="admin.php?page=<?= $p ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?><?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>"
                               class="btn btn-sm <?= $p === $page ? '' : 'btn-outline' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>

    <?php if (isset($_GET['updated'])): ?>
        <div class="toast" id="toastMsg">✅ Статус заказа успешно обновлён!</div>
    <?php endif; ?>

    <script>
        const toast = document.getElementById('toastMsg');
        if (toast) setTimeout(() => toast.remove(), 3500);
    </script>
</body>
</html>