<?php
require 'db.php';

$errors = [];
$old = ['login' => '', 'full_name' => '', 'phone' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $old = compact('login', 'full_name', 'phone', 'email');

    if (strlen($login) < 3) $errors['login'] = 'Логин должен содержать минимум 3 символа.';
    if (strlen($password) < 6) $errors['password'] = 'Пароль должен содержать минимум 6 символов.';
    if (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s\-]+$/u', $full_name) || mb_strlen($full_name) < 5) {
        $errors['full_name'] = 'Введите корректное ФИО (только буквы и пробелы).';
    }
    if (!preg_match('/^\+?[0-9\-\(\)\s]{10,20}$/', $phone)) {
        $errors['phone'] = 'Введите корректный телефон, например +7 (999) 123-45-67.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный Email.';
    }

    if (empty($errors['login'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $errors['login'] = 'Этот логин уже занят. Выберите другой.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (role_id, login, password, full_name, phone, email) VALUES (1, ?, ?, ?, ?, ?)");
        $stmt->execute([$login, $hash, $full_name, $phone, $email]);
        header("Location: index.php?registered=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — КлассБук</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <a href="index.php" class="brand">📸 КлассБук</a>
        <div class="nav-user">
            <a href="index.php" class="btn btn-outline btn-sm">Войти</a>
        </div>
    </header>

    <main class="container" style="max-width: 520px;">
        <section class="card">
            <h2>Регистрация клиента</h2>
            <p style="color: var(--text-muted); margin-bottom: 18px;">Заполните все поля для оформления заказов на фотоальбомы.</p>

            <form method="POST" id="regForm">
                <div class="form-group">
                    <label for="login">Логин *</label>
                    <input type="text" id="login" name="login" class="<?= isset($errors['login']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['login']) ?>" required>
                    <span class="field-hint <?= isset($errors['login']) ? 'hint-error' : '' ?>" id="loginHint">
                        <?= htmlspecialchars($errors['login'] ?? 'Минимум 3 символа (латиница/цифры)') ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="password">Пароль *</label>
                    <input type="password" id="password" name="password" class="<?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
                    <?php if (isset($errors['password'])): ?>
                        <span class="field-hint hint-error"><?= htmlspecialchars($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="full_name">ФИО *</label>
                    <input type="text" id="full_name" name="full_name" placeholder="Иванов Иван Иванович" class="<?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['full_name']) ?>" required>
                    <?php if (isset($errors['full_name'])): ?>
                        <span class="field-hint hint-error"><?= htmlspecialchars($errors['full_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone">Телефон *</label>
                    <input type="tel" id="phone" name="phone" placeholder="+7 (999) 123-45-67" class="<?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['phone']) ?>" required>
                    <?php if (isset($errors['phone'])): ?>
                        <span class="field-hint hint-error"><?= htmlspecialchars($errors['phone']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" placeholder="name@example.ru" class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['email']) ?>" required>
                    <?php if (isset($errors['email'])): ?>
                        <span class="field-hint hint-error"><?= htmlspecialchars($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn" style="width: 100%;">Создать аккаунт</button>
            </form>

            <p style="margin-top: 16px; text-align: center; font-size: 0.92rem;">
                Уже зарегистрированы? <a href="index.php" style="color: var(--primary); font-weight: 600;">Войти</a>
            </p>
        </section>
    </main>

    <script>
        const loginInput = document.getElementById('login');
        const loginHint = document.getElementById('loginHint');
        let checkTimeout;

        loginInput.addEventListener('input', () => {
            clearTimeout(checkTimeout);
            const val = loginInput.value.trim();
            if (val.length < 3) {
                loginInput.classList.remove('is-valid', 'is-invalid');
                loginHint.className = 'field-hint';
                loginHint.textContent = 'Минимум 3 символа';
                return;
            }
            checkTimeout = setTimeout(async () => {
                const res = await fetch(`check_login.php?login=${encodeURIComponent(val)}`);
                const data = await res.json();
                loginInput.classList.toggle('is-valid', data.available);
                loginInput.classList.toggle('is-invalid', !data.available);
                loginHint.className = 'field-hint ' + (data.available ? 'hint-success' : 'hint-error');
                loginHint.textContent = data.message;
            }, 350);
        });
    </script>
</body>
</html>