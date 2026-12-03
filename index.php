<?php
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login) || empty($password)) {
        $error = 'Заполните логин и пароль.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['full_name'] = $user['full_name'];

            header("Location: " . ($user['role_id'] == 2 ? "admin.php" : "dashboard.php"));
            exit;
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — КлассБук</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <a href="index.php" class="brand">📸 КлассБук</a>
        <div class="nav-user">
            <a href="register.php" class="btn btn-sm">Регистрация</a>
        </div>
    </header>

    <main class="auth-wrapper">
        <!-- Слайдер: 4 одинаковых по размеру изображения, автопрокрутка 3 с, кнопки вперёд/назад -->
        <section aria-label="Примеры выпускных альбомов">
            <div class="slider" id="albumSlider">
                <div class="slides" id="slidesTrack">
                    <div class="slide">
                        <img src="img/slide1.jpg" onerror="this.src='https://placehold.co/800x500/4F46E5/FFFFFF?text=Альбом+Классик'" alt="Выпускной альбом Классик">
                        <div class="slide-caption">
                            <h3>Серия «Классик»</h3>
                            <p>Твёрдая обложка, 10 плотных разворотов с портретами</p>
                        </div>
                    </div>
                    <div class="slide">
                        <img src="img/slide2.jpg" onerror="this.src='https://placehold.co/800x500/0EA5E9/FFFFFF?text=Альбом+Премиум'" alt="Выпускной альбом Премиум">
                        <div class="slide-caption">
                            <h3>Серия «Премиум»</h3>
                            <p>20 страниц, персональная фотосессия в студии и школе</p>
                        </div>
                    </div>
                    <div class="slide">
                        <img src="img/slide3.jpg" onerror="this.src='https://placehold.co/800x500/10B981/FFFFFF?text=Трюмо+3+разворота'" alt="Выпускное трюмо">
                        <div class="slide-caption">
                            <h3>Формат «Трюмо»</h3>
                            <p>Лаконичный планшет на 3 разворота с общей виньеткой</p>
                        </div>
                    </div>
                    <div class="slide">
                        <img src="img/slide4.jpg" onerror="this.src='https://placehold.co/800x500/6366F1/FFFFFF?text=Мини-бук+Детский+сад'" alt="Мини-бук для детского сада">
                        <div class="slide-caption">
                            <h3>«Мини-бук» для садика</h3>
                            <p>Яркий дизайн и защитная ламинация страниц</p>
                        </div>
                    </div>
                </div>
                <button type="button" class="slider-btn slider-prev" id="prevSlide" aria-label="Предыдущий слайд">‹</button>
                <button type="button" class="slider-btn slider-next" id="nextSlide" aria-label="Следующий слайд">›</button>
            </div>
        </section>

        <!-- Форма авторизации -->
        <section class="card">
            <h2>Вход в систему</h2>
            <p style="color: var(--text-muted); margin-bottom: 18px;">Управляйте заказом выпускных альбомов для класса или группы.</p>

            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">Регистрация завершена! Войдите с вашим логином и паролем.</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" id="login" name="login" placeholder="Введите логин" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" placeholder="Введите пароль" required>
                </div>
                <button type="submit" class="btn" style="width: 100%;">Войти в кабинет</button>
            </form>

            <p style="margin-top: 16px; text-align: center; font-size: 0.92rem;">
                Ещё нет аккаунта? <a href="register.php" style="color: var(--primary); font-weight: 600;">Зарегистрироваться</a>
            </p>
        </section>
    </main>

    <script>
        const track = document.getElementById('slidesTrack');
        const totalSlides = 4;
        let currentIndex = 0;

        function goToSlide(index) {
            currentIndex = (index + totalSlides) % totalSlides;
            track.style.transform = `translateX(-${currentIndex * 25}%)`;
        }

        document.getElementById('nextSlide').addEventListener('click', () => {
            goToSlide(currentIndex + 1);
            resetTimer();
        });

        document.getElementById('prevSlide').addEventListener('click', () => {
            goToSlide(currentIndex - 1);
            resetTimer();
        });

        // Автопрокрутка каждые 3 секунды
        let slideTimer = setInterval(() => goToSlide(currentIndex + 1), 3000);

        function resetTimer() {
            clearInterval(slideTimer);
            slideTimer = setInterval(() => goToSlide(currentIndex + 1), 3000);
        }
    </script>
</body>
</html>