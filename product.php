<?php


require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

start_session();

$pdo = db();

$productId = (int) ($_GET['id'] ?? 0);

$product = null;
$images = [];
$errorMessage = '';

if ($productId <= 0) {
    http_response_code(404);
    $errorMessage = 'Товар не найден.';
} else {
    try {
        $statement = $pdo->prepare(
            'SELECT
                products.id,
                products.name,
                products.description,
                products.short_description,
                products.specs,
                products.price,
                products.image,
                products.stock,
                products.category_id,
                categories.name AS category_name
            FROM products
            LEFT JOIN categories
                ON categories.id = products.category_id
            WHERE products.id = :id
                AND products.active = 1
            LIMIT 1'
        );

        $statement->execute(['id' => $productId]);

        $product = $statement->fetch();

        if (!$product) {
            http_response_code(404);
            $errorMessage = 'Товар не найден или больше недоступен.';
        } else {
            $images = product_images(
                $productId,
                $product['image'] ?? null
            );
        }

    } catch (PDOException $exception) {
        error_log('Product page error: ' . $exception->getMessage());

        http_response_code(500);
        $errorMessage = 'Не удалось загрузить информацию о товаре.';
    }
}

// Обработка добавления товара в корзину.
if ($product && is_post()) {

    csrf_check();

    $quantity = (int) ($_POST['quantity'] ?? 1);

    if ($quantity < 1 || $quantity > 99) {
        set_flash('error', 'Количество должно быть от 1 до 99.');
        redirect('product.php?id=' . $productId);
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $currentQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);
    $newQuantity = min(99, $currentQuantity + $quantity);
    if ($newQuantity > (int)$product['stock']) {
        set_flash('error', 'Недостаточно товара с учётом количества в корзине.');
        redirect('product.php?id=' . $productId);
    }
    $_SESSION['cart'][$productId] = $newQuantity;

    set_flash(
        'success',
        'Товар «' . $product['name'] . '» добавлен в корзину.'
    );

    redirect('product.php?id=' . $productId);
}

$page_title = $product ? $product['name'] : 'Товар не найден';

$page_description = $product
    ? mb_strimwidth(
        (string) (
            ($product['short_description'] ?? '')
                ?: $product['description']
        ),
        0,
        160,
        '...'
    )
    : 'Информация о товаре недоступна.';

require_once __DIR__ . '/includes/header.php';
?>

<section class="product-page">

    <?php if (!$product): ?>

        <div class="empty-state">
            <h1><?= e($errorMessage) ?></h1>
            <p>Возможно, товар был удалён или ссылка неверна.</p>
            <a href="<?= e(url('catalog.php')) ?>" class="button button-primary">
                Вернуться в каталог
            </a>
        </div>

    <?php else: ?>

        <nav class="breadcrumbs" aria-label="Навигация">
            <a href="<?= e(url('index.php')) ?>">Главная</a>
            <span aria-hidden="true">/</span>
            <a href="<?= e(url('catalog.php')) ?>">Каталог</a>
            <span aria-hidden="true">/</span>
            <span><?= e($product['name']) ?></span>
        </nav>

        <?php if (has_flash('success')): ?>
            <div class="alert alert-success"><?= e(get_flash('success')) ?></div>
        <?php endif; ?>

        <?php if (has_flash('error')): ?>
            <div class="alert alert-error"><?= e(get_flash('error')) ?></div>
        <?php endif; ?>

        <div class="product-detail">

            <!-- ГАЛЕРЕЯ -->
            <div class="product-gallery" id="product-gallery">

                <?php if (empty($images)): ?>

                    <div class="product-detail-image">
                        <div class="product-image-placeholder">
                            <span>Изображение отсутствует</span>
                        </div>
                    </div>

                <?php else: ?>

                    <div class="gallery-main">
                        <?php if (count($images) > 1): ?>
                            <button type="button" class="gallery-prev" aria-label="Предыдущее">‹</button>
                            <button type="button" class="gallery-next" aria-label="Следующее">›</button>
                        <?php endif; ?>

                        <img id="gallery-main-img"
                             src="<?= e(product_image_src($images[0])) ?>"
                             alt="<?= e($product['name']) ?>">
                    </div>

                    <?php if (count($images) > 1): ?>
                        <div class="gallery-thumbs">
                            <?php foreach ($images as $i => $img): ?>
                                <button type="button"
                                        class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                                        data-src="<?= e(product_image_src($img)) ?>"
                                        aria-label="Изображение <?= $i + 1 ?>">
                                    <img src="<?= e(product_image_src($img)) ?>" alt="">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>

            <!-- ИНФОРМАЦИЯ -->
            <div class="product-detail-info">

                <?php if (!empty($product['category_name'])): ?>
                    <p class="product-category"><?= e($product['category_name']) ?></p>
                <?php endif; ?>

                <h1 class="product-detail-title"><?= e($product['name']) ?></h1>

                <?php if (trim((string) $product['short_description']) !== ''): ?>
                    <p class="product-short"><?= e($product['short_description']) ?></p>
                <?php endif; ?>

                <div class="product-detail-price">
                    <?= e(format_price($product['price'])) ?>
                </div>

                <div class="product-availability">
                    <span class="availability-indicator"></span>
                    <?= (int) $product['stock'] > 0
                        ? 'В наличии: ' . (int) $product['stock'] . ' шт.'
                        : 'Нет в наличии' ?>
                </div>

                <?php if ($product['stock'] > 0): ?>
                <form action="<?= e(url('product.php?id=' . $productId)) ?>"
                      method="POST"
                      class="add-to-cart-form">

                    <?= csrf_field() ?>

                    <div class="quantity-control">
                        <label for="quantity">Количество</label>
                        <input type="number" id="quantity" name="quantity"
                               value="1" min="1" max="<?= min(99,(int)$product['stock']) ?>" step="1" required>
                    </div>

                    <button type="submit" class="button button-primary add-to-cart-button">
                        Добавить в корзину
                    </button>
                </form>
                <?php endif; ?>

                <a href="<?= e(url('catalog.php')) ?>" class="back-to-catalog">
                    &larr; Вернуться в каталог
                </a>

            </div>

        </div>

        <?php if (trim((string) $product['specs']) !== ''): ?>
            <section class="product-specs-section">
                <h2>Характеристики</h2>

                <?php
                $specLines = preg_split(
                    "/\r?\n/",
                    (string) $product['specs']
                );
                ?>

                <table class="product-specs-table">
                    <tbody>
                        <?php foreach ($specLines as $line):
                            $line = trim($line);
                            if ($line === '') continue;
                            $parts = explode(':', $line, 2);
                            $key = trim($parts[0]);
                            $value = isset($parts[1]) ? trim($parts[1]) : '';
                            ?>
                            <tr>
                                <th><?= e($key) ?></th>
                                <td><?= e($value) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>

        <section class="product-description-block">
            <h2>Подробное описание</h2>
            <?php if (trim((string) $product['description']) !== ''): ?>
                <div class="product-description-body">
                    <?= nl2br(e($product['description'])) ?>
                </div>
            <?php else: ?>
                <p>Подробное описание товара пока отсутствует.</p>
            <?php endif; ?>
        </section>

        <section class="product-benefits">
            <div class="product-benefit">
                <span class="benefit-icon">&#10003;</span>
                <div>
                    <h3>Гарантия качества</h3>
                    <p>Проверенные товары и гарантия производителя.</p>
                </div>
            </div>
            <div class="product-benefit">
                <span class="benefit-icon">&#128666;</span>
                <div>
                    <h3>Доставка</h3>
                    <p>Удобная доставка заказа.</p>
                </div>
            </div>
            <div class="product-benefit">
                <span class="benefit-icon">&#128722;</span>
                <div>
                    <h3>Удобная покупка</h3>
                    <p>Добавляйте товары в корзину и оформляйте заказ.</p>
                </div>
            </div>
        </section>

    <?php endif; ?>

</section>

<?php if ($product && count($images) > 1): ?>
<script>
(function () {
    const main = document.getElementById('gallery-main-img');
    if (!main) return;

    const thumbs = Array.from(document.querySelectorAll('.gallery-thumb'));
    const sources = thumbs.map(t => t.dataset.src);
    let idx = 0;

    function show(i) {
        idx = (i + sources.length) % sources.length;
        main.src = sources[idx];
        thumbs.forEach((t, j) => t.classList.toggle('active', j === idx));
    }

    const prev = document.querySelector('.gallery-prev');
    const next = document.querySelector('.gallery-next');

    if (prev) prev.addEventListener('click', () => show(idx - 1));
    if (next) next.addEventListener('click', () => show(idx + 1));

    thumbs.forEach((t, i) => t.addEventListener('click', () => show(i)));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft')  show(idx - 1);
        if (e.key === 'ArrowRight') show(idx + 1);
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>