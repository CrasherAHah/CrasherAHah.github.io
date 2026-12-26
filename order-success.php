<?php


require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

start_session();

$page_title = 'Заказ успешно оформлен';

$orderId = (int) ($_SESSION['last_order_id'] ?? 0);

if ($orderId <= 0) {
    redirect(url('index.php'));
}

// Получаем информацию о заказе.
$stmt = db()->prepare(
    "SELECT id, customer_name, total, status, created_at
     FROM orders
     WHERE id = :id
     LIMIT 1"
);

$stmt->execute([
    ':id' => $orderId,
]);

$order = $stmt->fetch();

if (!$order) {
    unset($_SESSION['last_order_id']);
    redirect(url('index.php'));
}

// После отображения страницы номер заказа больше не храним в сессии.
unset($_SESSION['last_order_id']);

require_once __DIR__ . '/includes/header.php';

?>

<section class="page-section order-success-section">

    <div class="order-success-card">

        <div class="success-icon">
            <span>✓</span>
        </div>

        <span class="eyebrow">Technosfera</span>

        <h1>Спасибо за заказ!</h1>

        <p class="success-description">
            Ваш заказ успешно оформлен. Наш менеджер свяжется с вами
            для подтверждения деталей.
        </p>

        <div class="order-success-details">

            <div class="order-detail-row">
                <span>Номер заказа:</span>
                <strong>#<?= (int) $order['id'] ?></strong>
            </div>

            <div class="order-detail-row">
                <span>Покупатель:</span>
                <strong><?= e($order['customer_name']) ?></strong>
            </div>

            <div class="order-detail-row">
                <span>Сумма заказа:</span>
                <strong><?= format_price($order['total']) ?></strong>
            </div>

            <div class="order-detail-row">
                <span>Статус:</span>
                <strong>Принят</strong>
            </div>

        </div>

        <div class="order-success-actions">
            <a href="<?= e(url('index.php')) ?>" class="button button-primary">
                Вернуться на главную
            </a>

            <a href="<?= e(url('catalog.php')) ?>" class="button button-secondary">
                Продолжить покупки
            </a>
        </div>

    </div>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
