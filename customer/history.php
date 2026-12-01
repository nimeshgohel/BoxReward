<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_customer();

$filters = ['all' => 'Everything', 'earn' => 'Points earned', 'redeem' => 'Redemptions'];
$filter = is_string($_GET['filter'] ?? null) && isset($filters[$_GET['filter']]) ? $_GET['filter'] : 'all';
$perPage = 10;

$where = 'pt.user_id = ?';
$params = [$user['id']];
if ($filter !== 'all') {
    $where .= ' AND pt.type = ?';
    $params[] = $filter;
}

$stmt = db()->prepare("SELECT COUNT(*) FROM point_transactions pt WHERE $where");
$stmt->execute($params);
$pages = max(1, (int) ceil((int) $stmt->fetchColumn() / $perPage));
$page = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
$offset = ($page - 1) * $perPage;

// $perPage and $offset are integers computed above, never raw input.
$stmt = db()->prepare(
    "SELECT pt.*, rr.reference, rr.status FROM point_transactions pt
     LEFT JOIN reward_redemptions rr ON rr.id = pt.redemption_id AND rr.user_id = pt.user_id
     WHERE $where ORDER BY pt.created_at DESC, pt.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$title = 'History';
$layout = 'customer';
require BASE_PATH . '/includes/header.php';
?>
<div class="wrap page narrow">
    <h1>Your history</h1>
    <nav class="filters" aria-label="Filter history">
        <?php foreach ($filters as $key => $label): ?>
            <a href="<?= e(url('customer/history.php?filter=' . $key)) ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($transactions): ?>
        <?php require BASE_PATH . '/includes/tx_list.php'; ?>
        <?php if ($pages > 1): ?>
            <nav class="pager" aria-label="Pages">
                <?php if ($page > 1): ?><a class="btn btn-outline" href="<?= e(url("customer/history.php?filter=$filter&page=" . ($page - 1))) ?>">Newer</a><?php else: ?><span></span><?php endif; ?>
                <span>Page <?= $page ?> of <?= $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn btn-outline" href="<?= e(url("customer/history.php?filter=$filter&page=" . ($page + 1))) ?>">Older</a><?php else: ?><span></span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty"><?= icon('clock') ?><h3>No activity to show</h3><p>Collect or redeem points and it will appear here.</p><a class="btn btn-green" href="<?= e(url('customer/scan.php')) ?>">Scan a product</a></div>
    <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php';
