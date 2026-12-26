<?php


/*
|--------------------------------------------------------------------------
| Общие функции проекта Technosfera
|--------------------------------------------------------------------------
| В этом файле собраны функции, которые используются
| на разных страницах интернет-магазина.
|--------------------------------------------------------------------------
*/


// Подключаем конфигурацию.
require_once __DIR__ . '/config.php';

// Подключаем базу данных.
require_once __DIR__ . '/db.php';
/*
|--------------------------------------------------------------------------
| Работа с сессиями
|--------------------------------------------------------------------------
*/

/**
 * Запускает сессию, если она ещё не запущена.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start(['use_strict_mode'=>1, 'cookie_httponly'=>1, 'cookie_samesite'=>'Lax', 'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    }
}


/*
|--------------------------------------------------------------------------
| Формирование URL
|--------------------------------------------------------------------------
*/

/**
 * Формирует URL внутри проекта.
 *
 * Пример:
 * url('catalog.php')
 * Результат: /catalog.php
 *
 * @param string $path Путь внутри сайта.
 * @return string Готовый URL.
 */
function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');

    $path = ltrim($path, '/');

    if ($path === '') {
        return $base . '/';
    }

    return $base . '/' . $path;
}


/*
|--------------------------------------------------------------------------
| Защита HTML от XSS
|--------------------------------------------------------------------------
*/

/**
 * Безопасно преобразует значение в HTML-строку.
 *
 * @param mixed $value Значение для вывода.
 * @return string Экранированная строка.
 */
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| Форматирование денежных значений
|--------------------------------------------------------------------------
*/

/**
 * Форматирует цену в рублях.
 *
 * Пример:
 * 1250000 -> 1 250 000 ₽
 *
 * @param int|float|string $amount Сумма.
 * @return string Форматированная цена.
 */
function format_price(int|float|string $amount): string
{
    return number_format(
        (float) $amount,
        round((float)$amount, 2) == (int)$amount ? 0 : 2,
        ',',
        ' '
    ) . ' ₽';
}


/*
|--------------------------------------------------------------------------
| Перенаправления
|--------------------------------------------------------------------------
*/

/**
 * Выполняет HTTP-перенаправление.
 *
 * @param string $path Адрес назначения.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));

    exit;
}


/*
|--------------------------------------------------------------------------
| CSRF-защита
|--------------------------------------------------------------------------
*/

/**
 * Создаёт или возвращает CSRF-токен сессии.
 *
 * @return string Токен.
 */
function csrf_token(): string
{
    start_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}


/**
 * Возвращает HTML-поле с CSRF-токеном.
 *
 * Используется внутри HTML-форм.
 *
 * @return string HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . e(csrf_token())
        . '">';
}


/**
 * Проверяет CSRF-токен из POST-запроса.
 *
 * @return bool Результат проверки.
 */
function verify_csrf(): bool
{
    start_session();

    $submittedToken = $_POST['csrf_token'] ?? '';

    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($submittedToken)
        || !is_string($sessionToken)
        || $submittedToken === ''
        || $sessionToken === ''
    ) {
        return false;
    }

    return hash_equals(
        $sessionToken,
        $submittedToken
    );
}


/*
|--------------------------------------------------------------------------
| Flash-сообщения
|--------------------------------------------------------------------------
| Используются для вывода уведомлений после действий пользователя.
|--------------------------------------------------------------------------
*/

/**
 * Сохраняет сообщение в сессии.
 *
 * @param string $type Тип сообщения.
 * @param string $message Текст сообщения.
 */
function set_flash(
    string $type,
    string $message
): void {
    start_session();

    $_SESSION['flash'][$type] = $message;
}


/**
 * Получает сообщение и удаляет его из сессии.
 *
 * @param string $type Тип сообщения.
 * @return string|null Текст или null.
 */
function get_flash(string $type): ?string
{
    start_session();

    if (!isset($_SESSION['flash'][$type])) {
        return null;
    }

    $message = $_SESSION['flash'][$type];

    unset($_SESSION['flash'][$type]);

    return $message;
}


/**
 * Проверяет, существует ли flash-сообщение.
 *
 * @param string $type Тип сообщения.
 * @return bool
 */
function has_flash(string $type): bool
{
    start_session();

    return isset($_SESSION['flash'][$type]);
}


/*
|--------------------------------------------------------------------------
| Работа с корзиной
|--------------------------------------------------------------------------
*/

/**
 * Возвращает корзину из сессии.
 *
 * @return array Корзина.
 */
function get_cart(): array
{
    start_session();

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    return $_SESSION['cart'];
}


/**
 * Возвращает количество товаров в корзине.
 *
 * Учитывает количество каждого товара,
 * а не количество товарных позиций.
 *
 * @return int Количество товаров.
 */
function cart_count(): int
{
    $cart = get_cart();

    $total = 0;

    foreach ($cart as $quantity) {
        $total += (int) $quantity;
    }

    return $total;
}


/**
 * Очищает корзину.
 */
function clear_cart(): void
{
    start_session();

    $_SESSION['cart'] = [];
}


/*
|--------------------------------------------------------------------------
| Проверка HTTP-метода
|--------------------------------------------------------------------------
*/

/**
 * Проверяет, является ли запрос POST.
 *
 * @return bool
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '')
        === 'POST';
}


/*
|--------------------------------------------------------------------------
| Валидация данных
|--------------------------------------------------------------------------
*/

/**
 * Проверяет корректность email.
 *
 * @param string $email Email-адрес.
 * @return bool
 */
function valid_email(string $email): bool
{
    return filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    ) !== false;
}


/**
 * Проверяет, что строка не пустая.
 *
 * @param string $value Значение.
 * @return bool
 */
function is_not_empty(string $value): bool
{
    return trim($value) !== '';
}
/*
|--------------------------------------------------------------------------
| Изображения товаров и загрузка файлов
|--------------------------------------------------------------------------
*/

/**
 * Возвращает URL изображения (внешний URL оставляем как есть).
 */
function product_image_src(?string $path): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }

    return url($path);
}

/**
 * Возвращает все изображения товара (галерея + главное как fallback).
 *
 * @return string[] Список путей/URL.
 */
function product_images(int $productId, ?string $mainImage = null): array
{
    $rows = [];

    try {
        $stmt = db()->prepare(
            'SELECT image
             FROM product_images
             WHERE product_id = ?
             ORDER BY sort_order, id'
        );
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $exception) {
        error_log('product_images error: ' . $exception->getMessage());
    }

    $mainImage = trim((string) $mainImage);

    if ($mainImage !== '' && !in_array($mainImage, $rows, true)) {
        array_unshift($rows, $mainImage);
    }

    return array_values(array_filter(
        $rows,
        static fn($v) => trim((string) $v) !== ''
    ));
}

/**
 * Загружает изображение товара в uploads/products/.
 *
 * @return string|null Относительный путь или null при ошибке.
 */
function upload_product_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        return null; // > 8 МБ
    }

    $mimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $mime = (@getimagesize($file['tmp_name'])['mime'] ?? '');

    if (!is_string($mime) || !isset($mimes[$mime])) {
        return null;
    }

    $ext = $mimes[$mime];

    $filename = 'p_' . date('Ymd_His') . '_'
        . bin2hex(random_bytes(4)) . '.' . $ext;

    $dir = __DIR__ . '/uploads/products/';

    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }

    if (!@move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return null;
    }

    return 'uploads/products/' . $filename;
}

/**
 * Удаляет локально загруженный файл (внешние URL не трогает).
 */
function delete_uploaded_file(?string $path): void
{
    $path = trim((string) $path);

    if ($path === '' || preg_match('~^https?://~i', $path)) {
        return;
    }

    $base = realpath(__DIR__ . '/uploads/');
    $real = realpath(__DIR__ . '/' . ltrim($path, '/'));

    if ($base && $real
        && str_starts_with($real, $base . DIRECTORY_SEPARATOR)
        && is_file($real)) {
        @unlink($real);
    }
}


function csrf_check(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Форма устарела. Обновите страницу и повторите действие.');
    }
}

function current_user(): ?array
{
    start_session();
    static $user = null;
    if (isset($_SESSION['user_id']) && $user === null) {
        $stmt = db()->prepare('SELECT id, name, login, role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) unset($_SESSION['user_id']);
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_admin(): void
{
    if (!current_user()) redirect('login.php');
    if (!is_admin()) {
        http_response_code(403);
        exit('Доступ запрещён.');
    }
}
