<?php

/*
|--------------------------------------------------------------------------
| Главная страница Technosfera
|--------------------------------------------------------------------------
| На главной странице отображаются:
| - приветственный блок;
| - категории товаров;
| - популярные / последние товары;
| - преимущества магазина.
|--------------------------------------------------------------------------
*/


// Подключение необходимых файлов.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';


// Запуск сессии.
start_session();


// Настройки страницы.
$page_title = 'Главная';

$page_description = 'Technosfera — интернет-магазин компьютеров,
ноутбуков, комплектующих и цифровой техники';


// Подключение к базе данных.
$pdo = db();


// Массивы для данных страницы.
$products = [];


// Получение товаров.
try {
    $productQuery = $pdo->query(
        'SELECT
            id,
            name,
            COALESCE(NULLIF(short_description, \'\'), description) AS description,
            price,
            image
        FROM products
        WHERE active = 1
        ORDER BY id DESC
        LIMIT 8'
    );

    $products = $productQuery->fetchAll();

} catch (PDOException $exception) {

    error_log(
        'Ошибка получения товаров: '
        . $exception->getMessage()
    );

    $products = [];
}


// Подключение шапки сайта.
require_once __DIR__ . '/includes/header.php';

?>


<!-- =========================================================================
     Приветственный блок
     ========================================================================= -->

<section class="hero-section">

    <div class="hero-content">

        <h1>
            Добро пожаловать в Technosfera
        </h1>

        <p class="hero-description">
            Мир современных технологий.
            Компьютеры, ноутбуки, комплектующие
            и цифровые устройства для любых задач.
        </p>

        <div class="hero-actions">

            <a
                class="button button-primary button-large"
                href="<?= e(url('catalog.php')) ?>"
            >
                Перейти в каталог
            </a>

        </div>

    </div>

</section>


<!-- =========================================================================
     Товары магазина
     ========================================================================= -->

<section
    class="section products-section"
    aria-labelledby="products-title"
>

    <div class="section-heading">

        <h2
            class="section-title"
            id="products-title"
        >
            Последние товары
        </h2>

        <a
            href="<?= e(url('catalog.php')) ?>"
        >
            Все товары
        </a>

    </div>


    <?php if (!empty($products)): ?>

        <div class="products-grid">

            <?php foreach ($products as $product): ?>

                <?php

                // Подготовка изображения товара.
                $productImage = trim(
                    (string) ($product['image'] ?? '')
                );

                // Проверяем, является ли путь внешним URL.
                $isExternalImage = preg_match(
                    '~^https?://~i',
                    $productImage
                ) === 1;

                // Формируем адрес изображения.
                if ($productImage !== '') {
                    $imageUrl = $isExternalImage
                        ? $productImage
                        : url($productImage);
                }

                ?>


                <article class="product-card">

                    <!-- Изображение -->
                    <div class="product-image">

                        <?php if ($productImage !== ''): ?>

                            <img
                                src="<?= e($imageUrl) ?>"
                                alt="<?= e($product['name']) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="product-image-placeholder">

                                <span aria-hidden="true">
                                    📦
                                </span>

                                <span>
                                    Изображение отсутствует
                                </span>

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- Название товара -->
                    <h3 class="product-card-title">

                        <a
                            href="<?= e(
                                url(
                                    'product.php?id='
                                    . (int) $product['id']
                                )
                            ) ?>"
                        >
                            <?= e($product['name']) ?>
                        </a>

                    </h3>


                    <!-- Описание -->
                    <?php if (!empty($product['description'])): ?>

                        <p class="product-description">

                            <?= e(
                                function_exists('mb_strimwidth')
                                    ? mb_strimwidth(
                                        (string) $product['description'],
                                        0,
                                        120,
                                        '...'
                                    )
                                    : substr(
                                        (string) $product['description'],
                                        0,
                                        120
                                    )
                            ) ?>

                        </p>

                    <?php endif; ?>


                    <!-- Цена -->
                    <p class="product-price">

                        <?= e(
                            format_price($product['price'])
                        ) ?>

                    </p>


                    <!-- Просмотр товара -->
                    <a
                        class="button button-primary"
                        href="<?= e(
                            url(
                                'product.php?id='
                                . (int) $product['id']
                            )
                        ) ?>"
                    >
                        Подробнее
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h3>
                Товары пока отсутствуют
            </h3>

            <p>
                В каталоге ещё нет товаров.
                Загляните позже.
            </p>

            <a
                class="button button-primary"
                href="<?= e(url('catalog.php')) ?>"
            >
                Открыть каталог
            </a>

        </div>

    <?php endif; ?>

</section>


<!-- =========================================================================
     Преимущества магазина
     ========================================================================= -->

<section
    class="section advantages-section"
    aria-labelledby="advantages-title"
>

    <h2
        class="section-title"
        id="advantages-title"
    >
        Почему выбирают Technosfera?
    </h2>


    <div class="advantages-grid">

        <article class="advantage-card">

            <div
                class="advantage-icon"
                aria-hidden="true"
            >
                ✓
            </div>

            <h3>
                Качественная техника
            </h3>

            <p>
                Компьютерная техника и комплектующие
                для различных задач.
            </p>

        </article>


        <article class="advantage-card">

            <div
                class="advantage-icon"
                aria-hidden="true"
            >
                ₽
            </div>

            <h3>
                Доступные цены
            </h3>

            <p>
                Подбирайте устройства в соответствии
                со своими потребностями и бюджетом.
            </p>

        </article>


        <article class="advantage-card">

            <div
                class="advantage-icon"
                aria-hidden="true"
            >
                ♧
            </div>

            <h3>
                Удобный каталог
            </h3>

            <p>
                Находите товары с помощью поиска
                и категорий.
            </p>

        </article>


        <article class="advantage-card">

            <div
                class="advantage-icon"
                aria-hidden="true"
            >
                →
            </div>

            <h3>
                Удобное оформление
            </h3>

            <p>
                Добавляйте товары в корзину
                и оформляйте заказ онлайн.
            </p>

        </article>

    </div>

</section>


<?php

// Подключение подвала.
require_once __DIR__ . '/includes/footer.php';

?>