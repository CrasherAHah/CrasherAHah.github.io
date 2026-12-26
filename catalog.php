<?php


require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

start_session();

$page_title = 'Каталог товаров';
$page_description = 'Каталог компьютеров, комплектующих и техники Technosfera.';

$pdo = db();

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['category'] ?? 0);
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['page'] ?? 1));

$min = trim((string) ($_GET['min'] ?? ''));
$max = trim((string) ($_GET['max'] ?? ''));
$inStock = !empty($_GET['in_stock']);
$perPage = 12;
$offset = ($page - 1) * $perPage;

$allowedSorts = [
    'newest' => 'products.id DESC',
    'price_asc' => 'products.price ASC',
    'price_desc' => 'products.price DESC',
    'name_asc' => 'products.name ASC',
    'name_desc' => 'products.name DESC',
];

if (!isset($allowedSorts[$sort])) {
    $sort = 'newest';
}

$sortSql = $allowedSorts[$sort];

$products = [];
$categories = [];
$totalProducts = 0;
$totalPages = 1;
$errorMessage = '';

try {
    // Получаем список категорий.
    $categoryQuery = $pdo->query(
        'SELECT id, name
         FROM categories
         ORDER BY name ASC'
    );

    $categories = $categoryQuery->fetchAll();

    // Формируем условия поиска.
    $conditions = [
        'products.active = 1',
    ];

    $params = [];

    if ($search !== '') {
        $conditions[] = '
            (
                products.name LIKE :search_name
                OR products.description LIKE :search_description
                OR products.short_description LIKE :search_short
            )
        ';

        $params['search_name'] = '%' . $search . '%';
        $params['search_description'] = '%' . $search . '%';
        $params['search_short'] = '%' . $search . '%';
    }

    if ($categoryId > 0) {
        $conditions[] = 'products.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    foreach (['min' => $min, 'max' => $max] as $key => $value) {
        if ($value === '') continue;
        if (!preg_match('/^[0-9]{1,8}([.][0-9]{1,2})?$/D', $value)) {
            $errorMessage = 'Укажите корректные границы цены.';
            break;
        }
        $conditions[] = $key === 'min' ? 'products.price >= :min' : 'products.price <= :max';
        $params[$key] = $value;
    }
    if ($min !== '' && $max !== '' && (float)$min > (float)$max) {
        $errorMessage = 'Минимальная цена превышает максимальную.';
    }
    if ($inStock) $conditions[] = 'products.stock > 0';
    $whereSql = implode(' AND ', $conditions);

    // Считаем количество товаров.
    $countSql = "
        SELECT COUNT(*)
        FROM products
        WHERE $whereSql
    ";

    $countStatement = $pdo->prepare($countSql);
    $countStatement->execute($params);

    $totalProducts = (int) $countStatement->fetchColumn();

    $totalPages = max(
        1,
        (int) ceil($totalProducts / $perPage)
    );

    // Если пользователь указал слишком большую страницу.
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Получаем товары для текущей страницы.
    $productsSql = "
        SELECT
            products.id,
            products.name,
            products.description,
            products.short_description,
            products.price,
            products.image,
            products.category_id
        FROM products
        WHERE $whereSql
        ORDER BY $sortSql, products.id DESC
        LIMIT $perPage OFFSET $offset
    ";

    $productsStatement = $pdo->prepare($productsSql);
    $productsStatement->execute($params);

    $products = $productsStatement->fetchAll();

} catch (PDOException $exception) {
    error_log('Catalog error: ' . $exception->getMessage());

    $errorMessage = 'Не удалось загрузить каталог товаров.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="catalog-section">

    <div class="section-heading">
        <div>
            <h1>Каталог товаров</h1>

            <p class="catalog-description">
                Выбирайте технику и комплектующие
                для любых задач.
            </p>
        </div>
    </div>

    <!-- Фильтры каталога -->
    <form
        action="<?= e(url('catalog.php')) ?>"
        method="GET"
        class="catalog-filters"
    >

        <div class="filter-group">

            <label for="catalog-search">
                Поиск товаров
            </label>

            <input
                type="search"
                id="catalog-search"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Например, видеокарта"
            >

        </div>

        <div class="filter-group">

            <label for="catalog-category">
                Категория
            </label>

            <select
                id="catalog-category"
                name="category"
            >

                <option value="0">
                    Все категории
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= $categoryId === (int) $category['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($category['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="filter-group">

            <label for="catalog-sort">
                Сортировка
            </label>

            <select
                id="catalog-sort"
                name="sort"
            >

                <option
                    value="newest"
                    <?= $sort === 'newest' ? 'selected' : '' ?>
                >
                    Сначала новые
                </option>

                <option
                    value="price_asc"
                    <?= $sort === 'price_asc' ? 'selected' : '' ?>
                >
                    Сначала дешевле
                </option>

                <option
                    value="price_desc"
                    <?= $sort === 'price_desc' ? 'selected' : '' ?>
                >
                    Сначала дороже
                </option>

                <option
                    value="name_asc"
                    <?= $sort === 'name_asc' ? 'selected' : '' ?>
                >
                    По названию А–Я
                </option>

                <option
                    value="name_desc"
                    <?= $sort === 'name_desc' ? 'selected' : '' ?>
                >
                    По названию Я–А
                </option>

            </select>

        </div>

        <div class="filter-group" style="grid-column:1">
            <label for="min">Цена от, ₽</label>
            <input id="min" type="number" min="0" max="99999999.99" step="0.01" name="min" value="<?= e($min) ?>">
        </div>
        <div class="filter-group">
            <label for="max">Цена до, ₽</label>
            <input id="max" type="number" min="0" max="99999999.99" step="0.01" name="max" value="<?= e($max) ?>">
        </div>
        <label><input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>> В наличии</label>
        <div class="filter-actions">

            <button
                type="submit"
                class="button button-primary"
            >
                Применить
            </button>

            <a
                href="<?= e(url('catalog.php')) ?>"
                class="button button-secondary"
            >
                Сбросить
            </a>

        </div>

    </form>

    <?php if ($errorMessage !== ''): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <?php else: ?>

        <div class="catalog-results">

            <p class="catalog-count">
                Найдено товаров: <?= $totalProducts ?>
            </p>

            <?php if (empty($products)): ?>

                <div class="empty-state">

                    <h2>Товары не найдены</h2>

                    <p>
                        Попробуйте изменить поисковый запрос
                        или выбрать другую категорию.
                    </p>

                    <a
                        href="<?= e(url('catalog.php')) ?>"
                        class="button button-primary"
                    >
                        Показать все товары
                    </a>

                </div>

            <?php else: ?>

                <div class="product-grid">

                    <?php foreach ($products as $product): ?>

                        <?php
                        // Берем короткое описание, если его нет — обрезаем полное
                        $cardDescription = trim((string) ($product['short_description'] ?? ''));
                        if ($cardDescription === '') {
                            $cardDescription = trim((string) ($product['description'] ?? ''));
                        }
                        ?>

                        <article class="product-card">

                            <a
                                href="<?= e(
                                    url(
                                        'product.php?id='
                                        . (int) $product['id']
                                    )
                                ) ?>"
                                class="product-image"
                            >

                                <?php if (!empty($product['image'])): ?>

                                    <img
                                        src="<?= e(product_image_src($product['image'])) ?>"
                                        alt="<?= e($product['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="product-image-placeholder">
                                        <span>Нет изображения</span>
                                    </div>

                                <?php endif; ?>

                            </a>

                            <div class="product-card-content">

                                <h2 class="product-card-title">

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

                                </h2>

                                <?php if ($cardDescription !== ''): ?>
                                    <p class="product-card-description">
                                        <?= e(
                                            mb_strimwidth(
                                                $cardDescription,
                                                0,
                                                120,
                                                '...'
                                            )
                                        ) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="product-card-bottom">

                                    <span class="product-price">
                                        <?= e(
                                            format_price(
                                                $product['price']
                                            )
                                        ) ?>
                                    </span>

                                    <a
                                        href="<?= e(
                                            url(
                                                'product.php?id='
                                                . (int) $product['id']
                                            )
                                        ) ?>"
                                        class="button button-primary"
                                    >
                                        Подробнее
                                    </a>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <!-- Пагинация -->
                <?php if ($totalPages > 1): ?>

                    <nav
                        class="pagination"
                        aria-label="Страницы каталога"
                    >

                        <?php if ($page > 1): ?>

                            <?php
                            $previousParams = [
                                'q' => $search,
                                'category' => $categoryId,
                                'sort' => $sort, 'min' => $min, 'max' => $max, 'in_stock' => (int)$inStock,
                                'page' => $page - 1,
                            ];
                            ?>

                            <a
                                href="<?= e(
                                    url(
                                        'catalog.php?'
                                        . http_build_query($previousParams)
                                    )
                                ) ?>"
                                class="pagination-link"
                            >
                                &laquo; Назад
                            </a>

                        <?php endif; ?>

                        <?php for (
                            $pageNumber = 1;
                            $pageNumber <= $totalPages;
                            $pageNumber++
                        ): ?>

                            <?php
                            $pageParams = [
                                'q' => $search,
                                'category' => $categoryId,
                                'sort' => $sort, 'min' => $min, 'max' => $max, 'in_stock' => (int)$inStock,
                                'page' => $pageNumber,
                            ];
                            ?>

                            <a
                                href="<?= e(
                                    url(
                                        'catalog.php?'
                                        . http_build_query($pageParams)
                                    )
                                ) ?>"
                                class="pagination-link
                                    <?= $pageNumber === $page
                                        ? 'active'
                                        : '' ?>"
                                <?= $pageNumber === $page
                                    ? 'aria-current="page"'
                                    : '' ?>
                            >
                                <?= $pageNumber ?>
                            </a>

                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>

                            <?php
                            $nextParams = [
                                'q' => $search,
                                'category' => $categoryId,
                                'sort' => $sort, 'min' => $min, 'max' => $max, 'in_stock' => (int)$inStock,
                                'page' => $page + 1,
                            ];
                            ?>

                            <a
                                href="<?= e(
                                    url(
                                        'catalog.php?'
                                        . http_build_query($nextParams)
                                    )
                                ) ?>"
                                class="pagination-link"
                            >
                                Далее &raquo;
                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>