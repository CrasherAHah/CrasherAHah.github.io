<?php
require_once __DIR__ . '/functions.php';
if (current_user()) redirect('account.php');
$register = $register ?? false;
$page_title = $register ? 'Создать аккаунт' : 'Вход в личный кабинет';
$errors = [];
if (is_post()) {
    csrf_check();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($register) {
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Введите имя до 100 символов.';
        if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ0-9._-]{3,50}$/uD', $login)) {
            $errors[] = 'Логин должен содержать от 3 до 50 букв, цифр, точек, дефисов или подчёркиваний.';
        }
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0))) {
            $errors[] = 'Пароль должен содержать не менее 8 символов и занимать до 72 байт.';
        }
        if (!$errors) {
            try {
                $stmt = db()->prepare('INSERT INTO users (name, login, password_hash) VALUES (?, ?, ?)');
                $stmt->execute([$name, $login, password_hash($password, PASSWORD_DEFAULT)]);
                $id = (int) db()->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) != 1062) throw $e;
                $errors[] = 'Этот логин уже занят.';
            }
        }
    } else {
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $row = $stmt->fetch();
        if ($row && strlen($password) <= 72 && password_verify($password, $row['password_hash'])) {
            $id = (int) $row['id'];
        } else {
            $errors[] = 'Неверный логин или пароль.';
        }
    }
    if (!$errors) {
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $id, 'cart' => get_cart()];
        redirect('account.php');
    }
}
// Подключение шапки сайта.
require_once __DIR__ . '/includes/header.php';

?>

<!-- =========================================================================
     Блок авторизации
     ========================================================================= -->

<div class="admin-login-page" style="min-height: auto; padding: 40px 0;">

    <div class="admin-login-container">

        <div class="admin-login-card">

            <h1 class="admin-login-title"><?= e($page_title) ?></h1>
            
            <p class="admin-login-description">
                <?= $register ? 'Укажите имя, придумайте логин и пароль.' : 'Введите логин и пароль для доступа к профилю и истории заказов.' ?>
            </p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" style="margin-top: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <div><?= e($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="admin-login-form">
                <?= csrf_field() ?>
                <?php if ($register): ?>
                    <div class="form-group">
                        <label for="name">Имя</label>
                        <input id="name" name="name" required maxlength="100" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>">
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="login">Логин</label>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        required 
                        autocomplete="username"
                        placeholder="Введите ваш логин"
                        value="<?= e($_POST['login'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                        placeholder="Введите ваш пароль"
                    >
                </div>

                <button type="submit" class="button button-primary button-large" style="width: 100%;">
                    <?= $register ? 'Создать аккаунт' : 'Войти' ?>
                </button>

            </form>

            <div class="login-links" style="margin-top: 24px; text-align: center;">
                <p>
                    <?php if ($register): ?>
                        <a href="<?= e(url('login.php')) ?>">Уже есть аккаунт? Войти</a>
                    <?php else: ?>
                        <a href="<?= e(url('register.php')) ?>">Зарегистрироваться</a>
                    <?php endif; ?>
                </p>
            </div>

        </div>

    </div>

</div>

<?php

// Подключение подвала.
require_once __DIR__ . '/includes/footer.php';

?>