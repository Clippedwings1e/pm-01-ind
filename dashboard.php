<?php
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: index.php");
    exit;
}

$toast = '';

// Создание новой заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {
    $album_type_id = (int)($_POST['album_type_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $shooting_date = $_POST['shooting_date'] ?? '';
    $payment_method = trim($_POST['payment_method'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if ($album_type_id > 0 && $quantity > 0 && !empty($shooting_date) && !empty($payment_method)) {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, album_type_id, quantity, shooting_date, payment_method, comment) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $album_type_id, $quantity, $shooting_date, $payment_method, $comment]);
        $toast = 'Заявка успешно оформлена!';
    }
}

// Отмена заявки пользователем (только если статус "Новая")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id'])) {
    $cancel_id = (int)$_POST['cancel_order_id'];
    $stmt = $pdo->prepare("UPDATE orders SET status = 'Отменена' WHERE id = ? AND user_id = ? AND status = 'Новая'");
    $stmt->execute([$cancel_id, $_SESSION['user_id']]);
    if ($stmt->rowCount() > 0) {
        $toast = 'Заявка #' . $cancel_id . ' отменена.';
    }
}

$albums = $pdo->query("SELECT * FROM album_types")->fetchAll();

$stmt = $pdo->prepare("
    SELECT o.*, a.title AS album_title, a.price 
    FROM orders o 
    JOIN album_types a ON o.album_type_id = a.id 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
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
    <title>Личный кабинет — КлассБук</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <a href="dashboard.php" class="brand">📸 КлассБук</a>
        <div class="nav-user">
            <span>👤 <?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Выйти</a>
        </div>
    </header>

    <main class="container dashboard-grid">
        <section class="card">
            <h3>Новая заявка на альбом</h3>
            <form method="POST">
                <input type="hidden" name="create_order" value="1">
                <div class="form-group">
                    <label for="album_type_id">Формат фотоальбома</label>
                    <select id="album_type_id" name="album_type_id" required>
                        <?php foreach ($albums as $album): ?>
                            <option value="<?= $album['id'] ?>" data-price="<?= $album['price'] ?>">
                                <?= htmlspecialchars($album['title']) ?> — <?= number_format($album['price'], 0, '', ' ') ?> ₽
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Количество экземпляров</label>
                    <input type="number" id="quantity" name="quantity" min="1" max="200" value="25" required>
                </div>

                <div class="form-group">
                    <label for="shooting_date">Желаемая дата съёмки</label>
                    <input type="date" id="shooting_date" name="shooting_date" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="payment_method">Способ оплаты</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="Банковская карта">Банковская карта</option>
                        <option value="Перевод по СБП">Перевод по СБП</option>
                        <option value="Наличные при встрече">Наличные при встрече</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="comment">Школа / Класс / Пожелания</label>
                    <input type="text" id="comment" name="comment" maxlength="255" placeholder="Например: Школа №12, 11 «А» класс">
                </div>

                <p style="margin-bottom: 14px; font-weight: 700; color: var(--primary);">
                    Предварительный расчёт: <span id="totalCalc">45 000</span> ₽
                </p>

                <button type="submit" class="btn" style="width: 100%;">Отправить заявку</button>
            </form>
        </section>

        <section class="card">
            <h3>Мои заказы (<?= count($orders) ?>)</h3>
            <?php if (empty($orders)): ?>
                <p style="color: var(--text-muted);">У вас пока нет оформленных заявок.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>№</th>
                                <th>Альбом и детали</th>
                                <th>Сумма</th>
                                <th>Дата съёмки</th>
                                <th>Статус</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= $order['id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['album_title']) ?></strong> (<?= $order['quantity'] ?> шт.)
                                        <?php if (!empty($order['comment'])): ?>
                                            <br><small style="color: var(--text-muted);">📝 <?= htmlspecialchars($order['comment']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= number_format($order['quantity'] * $order['price'], 0, '', ' ') ?> ₽</strong></td>
                                    <td><?= date('d.m.Y', strtotime($order['shooting_date'])) ?></td>
                                    <td><span class="badge <?= getBadgeClass($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></td>
                                    <td>
                                        <?php if ($order['status'] === 'Новая'): ?>
                                            <form method="POST" onsubmit="return confirm('Отменить заявку #<?= $order['id'] ?>?');">
                                                <input type="hidden" name="cancel_order_id" value="<?= $order['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger-outline">Отменить</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php if ($toast): ?>
        <div class="toast" id="toastMsg">✅ <?= htmlspecialchars($toast) ?></div>
    <?php endif; ?>

    <script>
        const selectEl = document.getElementById('album_type_id');
        const qtyEl = document.getElementById('quantity');
        const totalEl = document.getElementById('totalCalc');

        function updateTotal() {
            const price = parseFloat(selectEl.options[selectEl.selectedIndex].dataset.price || 0);
            const qty = parseInt(qtyEl.value || 0, 10);
            totalEl.textContent = (price * qty).toLocaleString('ru-RU');
        }
        selectEl.addEventListener('change', updateTotal);
        qtyEl.addEventListener('input', updateTotal);
        updateTotal();

        const toast = document.getElementById('toastMsg');
        if (toast) setTimeout(() => toast.remove(), 3500);
    </script>
</body>
</html>