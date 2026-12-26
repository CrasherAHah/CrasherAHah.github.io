<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

start_session();

$page_title = 'Оформление заказа';

$cart = get_cart();

if (empty($cart)) {
    set_flash('error', 'Корзина пуста. Добавьте товары перед оформлением заказа.');
    redirect(url('cart.php'));
}

// Получаем товары из базы данных.
$productIds = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));

$stmt = db()->prepare(
    "SELECT id, name, price, image
     FROM products
     WHERE id IN ($placeholders) AND active = 1"
);

$stmt->execute($productIds);
$products = $stmt->fetchAll();

if (empty($products)) {
    clear_cart();
    set_flash('error', 'Товары в корзине больше недоступны.');
    redirect(url('cart.php'));
}

// Формируем список товаров и считаем сумму.
$orderItems = [];
$total = 0;

foreach ($products as $product) {
    $productId = (int) $product['id'];
    $quantity = max(1, min(99, (int) ($cart[$productId] ?? 1)));
    $price = (float) $product['price'];
    $subtotal = $price * $quantity;

    $orderItems[] = [
        'product_id' => $productId,
        'name' => $product['name'],
        'price' => $price,
        'quantity' => $quantity,
        'subtotal' => $subtotal,
    ];

    $total += $subtotal;
}

$errors = [];

$name = current_user()['name'] ?? '';
$phone = '';
$email = '';
$address = '';
$comment = '';

if (is_post()) {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if ($name === '') {
        $errors[] = 'Введите ваше имя.';
    }

    if ($phone === '') {
        $errors[] = 'Введите номер телефона.';
    }

    if ($email !== '' && !valid_email($email)) {
        $errors[] = 'Введите корректный адрес электронной почты.';
    }

    if ($address === '') {
        $errors[] = 'Введите адрес доставки.';
    }

    if (empty($errors)) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            if (count($products) !== count($cart)) {
                throw new DomainException('Состав корзины изменился. Вернитесь в корзину.');
            }
            $reserve = $pdo->prepare('UPDATE products SET stock = stock - ?
                WHERE id = ? AND active = 1 AND stock >= ? AND price = ?');
            foreach ($orderItems as $item) {
                $reserve->execute([$item['quantity'], $item['product_id'], $item['quantity'], $item['price']]);
                if ($reserve->rowCount() !== 1) {
                    throw new DomainException('Проверьте цену и доступное количество товара «' . $item['name'] . '» в корзине.');
                }
            }
            // Создаём заказ.
            $orderStmt = $pdo->prepare(
                "INSERT INTO orders
                    (user_id, customer_name, phone, email, address, comment, total, status, created_at)
                 VALUES
                    (:user_id, :customer_name, :phone, :email, :address, :comment, :total, :status, NOW())"
            );

            $orderStmt->execute([
                ':user_id' => current_user()['id'] ?? null,
                ':customer_name' => $name,
                ':phone' => $phone,
                ':email' => $email,
                ':address' => $address,
                ':comment' => $comment,
                ':total' => $total,
                ':status' => 'new',
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // Добавляем товары в заказ.
            $itemStmt = $pdo->prepare(
                "INSERT INTO order_items
                    (order_id, product_id, product_name, price, quantity, subtotal)
                 VALUES
                    (:order_id, :product_id, :product_name, :price, :quantity, :subtotal)"
            );

            foreach ($orderItems as $item) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['product_id'],
                    ':product_name' => $item['name'],
                    ':price' => $item['price'],
                    ':quantity' => $item['quantity'],
                    ':subtotal' => $item['subtotal'],
                ]);
            }

            $pdo->commit();

            clear_cart();

            $_SESSION['last_order_id'] = $orderId;

            redirect(url('order-success.php'));

        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Ошибка оформления заказа: ' . $exception->getMessage());

            $errors[] = $exception instanceof DomainException ? $exception->getMessage() : 'Не удалось оформить заказ. Попробуйте ещё раз.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<section class="page-section">
    <div class="page-heading">
        <span class="eyebrow">Technosfera</span>
        <h1>Оформление заказа</h1>
        <p>Заполните контактные данные, чтобы мы могли связаться с вами.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">

        <div class="checkout-form-wrapper">
            <h2>Данные покупателя</h2>

            <form action="" method="POST" class="checkout-form">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="name">Ваше имя *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e($name) ?>"
                        placeholder="Введите имя"
                        required
                        maxlength="150"
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Телефон *</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= e($phone) ?>"
                        placeholder="+7 (___) ___-__-__"
                        required
                        maxlength="30"
                    >
                </div>

                <div class="form-group">
                    <label for="email">Электронная почта</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        placeholder="example@mail.ru"
                        maxlength="190"
                    >
                </div>

                <div class="form-group">
                    <label for="address">Адрес доставки *</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        placeholder="Город, улица, дом, квартира"
                        required
                        maxlength="1000"
                    ><?= e($address) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="comment">Комментарий к заказу</label>
                    <textarea
                        id="comment"
                        name="comment"
                        rows="3"
                        placeholder="Дополнительная информация"
                        maxlength="2000"
                    ><?= e($comment) ?></textarea>
                </div>

                <button type="submit" class="button button-primary">
                    Подтвердить заказ
                </button>

                <a href="<?= e(url('cart.php')) ?>" class="back-to-cart">
                    Вернуться в корзину
                </a>
            </form>
        </div>

        <aside class="checkout-summary">
            <h2>Ваш заказ</h2>

            <div class="checkout-items">
                <?php foreach ($orderItems as $item): ?>
                    <div class="checkout-item">
                        <div class="checkout-item-info">
                            <strong><?= e($item['name']) ?></strong>
                            <span>
                                <?= $item['quantity'] ?> ×
                                <?= format_price($item['price']) ?>
                            </span>
                        </div>

                        <strong>
                            <?= format_price($item['subtotal']) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="checkout-total">
                <span>Итого к оплате:</span>
                <strong><?= format_price($total) ?></strong>
            </div>

            <p class="checkout-note">
                После оформления заказа наш менеджер свяжется с вами
                для подтверждения деталей.
            </p>
        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
