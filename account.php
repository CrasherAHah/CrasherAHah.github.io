<?php
require_once __DIR__ . '/functions.php';
$user = current_user();
if (!$user) redirect('login.php');
$page_title = 'Личный кабинет';
$stmt = db()->prepare('SELECT o.id, o.created_at, o.status, o.total, i.product_name, i.quantity
    FROM orders o JOIN order_items i ON i.order_id = o.id
    WHERE o.user_id = ? ORDER BY o.id DESC, i.id');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll(PDO::FETCH_GROUP);
$statuses = ['new'=>'Новый','processing'=>'В обработке','paid'=>'Оплачен','completed'=>'Завершён','cancelled'=>'Отменён'];
require __DIR__ . '/includes/header.php';
?>
<section class="catalog-section">
    <div class="section-heading">
        <div>
            <h1>Личный кабинет</h1>
            <p><?= e($user['name']) ?> · <?= e($user['login']) ?> · ID <?= (int)$user['id'] ?></p>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="button button-secondary">Выйти</button>
        </form>
    </div>
    <?php if (is_admin()): ?>
        <a class="button button-primary" href="<?= e(url('admin/dashboard.php')) ?>">Админ-панель</a>
    <?php endif; ?>
    <h2>Мои заказы</h2>
    <?php if (!$orders): ?>
        <p>У вас пока нет заказов.</p>
        <a class="button button-primary" href="<?= e(url('catalog.php')) ?>">Перейти в каталог</a>
    <?php else: ?>
        <div class="table-responsive">
            <table class="cart-table">
                <thead><tr><th>Заказ</th><th>Товары</th><th>Сумма</th><th>Статус</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $id => $items): $order = $items[0]; ?>
                    <tr>
                        <td>№ <?= (int)$id ?><br><?= e(date('d.m.Y', strtotime($order['created_at']))) ?></td>
                        <td><?php foreach ($items as $item): ?>
                            <?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?><br>
                        <?php endforeach; ?></td>
                        <td><?= format_price($order['total']) ?></td>
                        <td><?= e($statuses[$order['status']] ?? $order['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
