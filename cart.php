<?php


require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

start_session();

$pdo = db();

$page_title = 'Корзина';
$page_description = 'Корзина покупок Technosfera';

$errorMessage = '';
$products = [];
$totalPrice = 0.0;

// ========================================
// Обработка действий с корзиной
// ========================================

if (is_post()) {

    csrf_check();

    $action = (string) ($_POST['action'] ?? '');

    // Очистка всей корзины.
    if ($action === 'clear') {

        clear_cart();

        set_flash(
            'success',
            'Корзина успешно очищена.'
        );

        redirect('cart.php');
    }

    // Удаление отдельного товара.
    if ($action === 'remove') {

        $productId = (int) ($_POST['product_id'] ?? 0);

        if (
            $productId > 0
            && isset($_SESSION['cart'][$productId])
        ) {

            unset($_SESSION['cart'][$productId]);

            set_flash(
                'success',
                'Товар удалён из корзины.'
            );
        }

        redirect('cart.php');
    }

    // Обновление количества товаров.
    if ($action === 'update') {

        $quantities = $_POST['quantities'] ?? [];

        if (!is_array($quantities)) {
            $quantities = [];
        }

        foreach ($quantities as $id => $quantity) {

            $productId = (int) $id;
            $quantity = (int) $quantity;

            // Проверяем существование товара в корзине.
            if (
                $productId <= 0
                || !isset($_SESSION['cart'][$productId])
            ) {
                continue;
            }

            // Количество 0 удаляет товар.
            if ($quantity <= 0) {

                unset($_SESSION['cart'][$productId]);

                continue;
            }

            // Максимум 99 единиц товара.
            $_SESSION['cart'][$productId] = min(
                99,
                $quantity
            );
        }

        set_flash(
            'success',
            'Корзина обновлена.'
        );

        redirect('cart.php');
    }
}

// ========================================
// Получение товаров из базы данных
// ========================================

$cart = get_cart();

if (!empty($cart)) {

    try {

        // ID товаров из корзины.
        $productIds = array_map(
            'intval',
            array_keys($cart)
        );

        // Создаём placeholders для SQL-запроса.
        $placeholders = implode(
            ',',
            array_fill(0, count($productIds), '?')
        );

        // Получаем актуальные данные товаров.
        $sql = "
            SELECT
                id,
                name,
                description,
                price,
                image
            FROM products
            WHERE id IN ($placeholders)
                AND active = 1
        ";

        $statement = $pdo->prepare($sql);

        $statement->execute($productIds);

        $products = $statement->fetchAll();

        // Список доступных товаров.
        $availableIds = [];

        foreach ($products as $product) {

            $availableIds[] = (int) $product['id'];
        }

        // Удаляем из корзины товары,
        // которых больше нет или которые отключены.
        foreach ($cart as $id => $quantity) {

            if (
                !in_array(
                    (int) $id,
                    $availableIds,
                    true
                )
            ) {

                unset($_SESSION['cart'][$id]);
            }
        }

        // Пересчитываем сумму.
        foreach ($products as $product) {

            $productId = (int) $product['id'];

            $quantity = (int) (
                $_SESSION['cart'][$productId] ?? 0
            );

            if ($quantity <= 0) {
                continue;
            }

            $totalPrice +=
                (float) $product['price'] * $quantity;
        }

        // Обновляем корзину после удаления недоступных товаров.
        $cart = get_cart();

    } catch (PDOException $exception) {

        error_log(
            'Cart database error: '
            . $exception->getMessage()
        );

        $errorMessage = 'Не удалось загрузить корзину.';

        $products = [];

        $totalPrice = 0;
    }
}

// ========================================
// Подключение шапки
// ========================================

require_once __DIR__ . '/includes/header.php';
?>

<section class="cart-section">

    <div class="section-heading">

        <div>

            <h1>Корзина</h1>

            <p class="cart-description">
                Ваши выбранные товары.
            </p>

        </div>

    </div>

    <!-- Уведомления -->
    <?php if (has_flash('success')): ?>

        <div class="alert alert-success">
            <?= e(get_flash('success')) ?>
        </div>

    <?php endif; ?>

    <?php if (has_flash('error')): ?>

        <div class="alert alert-error">
            <?= e(get_flash('error')) ?>
        </div>

    <?php endif; ?>

    <!-- Ошибка загрузки -->
    <?php if ($errorMessage !== ''): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <!-- Пустая корзина -->
    <?php elseif (empty($cart) || empty($products)): ?>

        <div class="empty-state">

            <div class="empty-cart-icon">
                &#128722;
            </div>

            <h2>Корзина пока пуста</h2>

            <p>
                Добавьте товары из каталога,
                чтобы оформить заказ.
            </p>

            <a
                href="<?= e(url('catalog.php')) ?>"
                class="button button-primary"
            >
                Перейти в каталог
            </a>

        </div>

    <?php else: ?>

        <div class="cart-layout">

            <!-- ==================================
                 Список товаров
            ================================== -->

            <div class="cart-products">

                <!-- Отдельная форма обновления -->
                <form
                    id="cart-update-form"
                    action="<?= e(url('cart.php')) ?>"
                    method="POST"
                >

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="action"
                        value="update"
                    >

                </form>

                <!-- Таблица товаров -->
                <div class="cart-table-wrapper">

                    <table class="cart-table">

                        <thead>

                            <tr>

                                <th>Товар</th>

                                <th>Цена</th>

                                <th>Количество</th>

                                <th>Сумма</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($products as $product): ?>

                                <?php

                                $productId = (int) $product['id'];

                                $quantity = (int) (
                                    $cart[$productId] ?? 0
                                );

                                if ($quantity <= 0) {
                                    continue;
                                }

                                $price = (float) $product['price'];

                                $subtotal = $price * $quantity;

                                $image = trim(
                                    (string) ($product['image'] ?? '')
                                );

                                ?>

                                <tr>

                                    <!-- Информация о товаре -->
                                    <td class="cart-product-cell">

                                        <div class="cart-product-info">

                                            <a
                                                href="<?= e(
                                                    url(
                                                        'product.php?id='
                                                        . $productId
                                                    )
                                                ) ?>"
                                                class="cart-product-image"
                                            >

                                                <?php if ($image !== ''): ?>

                                                    <img
                                                        src="<?= e(
                                                            str_starts_with(
                                                                $image,
                                                                'http://'
                                                            )
                                                            || str_starts_with(
                                                                $image,
                                                                'https://'
                                                            )
                                                                ? $image
                                                                : url($image)
                                                        ) ?>"
                                                        alt="<?= e(
                                                            $product['name']
                                                        ) ?>"
                                                        loading="lazy"
                                                    >

                                                <?php else: ?>

                                                    <div class="product-image-placeholder">
                                                        <span>
                                                            Нет фото
                                                        </span>
                                                    </div>

                                                <?php endif; ?>

                                            </a>

                                            <div class="cart-product-details">

                                                <a
                                                    href="<?= e(
                                                        url(
                                                            'product.php?id='
                                                            . $productId
                                                        )
                                                    ) ?>"
                                                    class="cart-product-name"
                                                >
                                                    <?= e(
                                                        $product['name']
                                                    ) ?>
                                                </a>

                                                <!--
                                                    Отдельная форма удаления.
                                                    Она не вложена в форму обновления.
                                                -->
                                                <form
                                                    action="<?= e(
                                                        url('cart.php')
                                                    ) ?>"
                                                    method="POST"
                                                    class="cart-remove-form"
                                                >

                                                    <?= csrf_field() ?>

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="remove"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="product_id"
                                                        value="<?= $productId ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="cart-remove-button"
                                                    >
                                                        Удалить
                                                    </button>

                                                </form>

                                            </div>

                                        </div>

                                    </td>

                                    <!-- Цена за единицу -->
                                    <td class="cart-price-cell">

                                        <?= e(
                                            format_price($price)
                                        ) ?>

                                    </td>

                                    <!-- Количество -->
                                    <td>

                                        <input
                                            type="number"
                                            name="quantities[<?= $productId ?>]"
                                            value="<?= $quantity ?>"
                                            min="0"
                                            max="99"
                                            step="1"
                                            form="cart-update-form"
                                            class="cart-quantity-input"
                                            aria-label="Количество товара <?= e(
                                                $product['name']
                                            ) ?>"
                                        >

                                    </td>

                                    <!-- Стоимость позиции -->
                                    <td class="cart-subtotal">

                                        <?= e(
                                            format_price($subtotal)
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- Кнопка обновления -->
                <div class="cart-actions">

                    <button
                        type="submit"
                        form="cart-update-form"
                        class="button button-secondary"
                    >
                        Обновить корзину
                    </button>

                </div>

                <!-- Форма очистки корзины -->
                <form
                    action="<?= e(url('cart.php')) ?>"
                    method="POST"
                    class="cart-clear-form"
                >

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="action"
                        value="clear"
                    >

                    <button
                        type="submit"
                        class="cart-clear-button"
                    >
                        Очистить корзину
                    </button>

                </form>

            </div>

            <!-- ==================================
                 Итоговая стоимость
            ================================== -->

            <aside class="cart-summary">

                <h2>Ваш заказ</h2>

                <div class="cart-summary-row">

                    <span>Количество товаров</span>

                    <span>
                        <?= cart_count() ?>
                    </span>

                </div>

                <div class="cart-summary-row">

                    <span>Стоимость товаров</span>

                    <span>
                        <?= e(
                            format_price($totalPrice)
                        ) ?>
                    </span>

                </div>

                <div class="cart-summary-total">

                    <span>Итого</span>

                    <strong>
                        <?= e(
                            format_price($totalPrice)
                        ) ?>
                    </strong>

                </div>

                <!-- Переход к оформлению -->
                <a
                    href="<?= e(url('checkout.php')) ?>"
                    class="button button-primary checkout-button"
                >
                    Оформить заказ
                </a>

                <!-- Возврат к покупкам -->
                <a
                    href="<?= e(url('catalog.php')) ?>"
                    class="continue-shopping"
                >
                    Продолжить покупки
                </a>

            </aside>

        </div>

    <?php endif; ?>

</section>

<?php

require_once __DIR__ . '/includes/footer.php';

?>
