<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/RewardService.php';
$user = require_customer();
$balance = (int) $user['points_balance'];

$count = db()->prepare('SELECT COUNT(*) FROM product_codes WHERE redeemed_by = ?');
$count->execute([$user['id']]);
$scanned = (int) $count->fetchColumn();

$count = db()->prepare("SELECT COUNT(*) FROM reward_redemptions WHERE user_id = ? AND status <> 'cancelled'");
$count->execute([$user['id']]);
$redeemed = (int) $count->fetchColumn();

$stmt = db()->prepare('SELECT * FROM point_transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5');
$stmt->execute([$user['id']]);
$transactions = $stmt->fetchAll();

// The cheapest in-stock reward the customer cannot yet afford.
$stmt = db()->prepare('SELECT title, points_required FROM rewards WHERE is_active = 1 AND stock > 0 AND points_required > ? ORDER BY points_required LIMIT 1');
$stmt->execute([$balance]);
$next = $stmt->fetch();

$featured = array_slice(RewardService::active(), 0, 3);

$title = 'Home';
$layout = 'customer';
require BASE_PATH . '/includes/header.php';
?>
<div class="wrap page">
    <h1>Welcome, <?= e(explode(' ', $user['name'])[0]) ?></h1>

    <div class="overview">
        <section class="balance-box" aria-label="Your points">
            <p>Available points</p>
            <div class="balance"><?= number_format($balance) ?></div>
            <?php if ($next): ?>
                <progress max="<?= (int) $next['points_required'] ?>" value="<?= $balance ?>" aria-label="Progress to next reward"></progress>
                <p><?= number_format($next['points_required'] - $balance) ?> more points for <strong><?= e($next['title']) ?></strong></p>
            <?php else: ?>
                <p>You have enough points for every reward in stock.</p>
            <?php endif; ?>
        </section>
        <a class="scan-cta" href="<?= e(url('customer/scan.php')) ?>">
            <?= icon('scan') ?><strong>Scan a product</strong><span>Collect points from a new box</span>
        </a>
        <div class="stats">
            <div class="stat"><span><?= icon('box') ?> Products scanned</span><b><?= number_format($scanned) ?></b></div>
            <div class="stat"><span><?= icon('gift') ?> Rewards redeemed</span><b><?= number_format($redeemed) ?></b></div>
        </div>
    </div>

    <div class="section-head"><h2>Featured rewards</h2><a class="link" href="<?= e(url('customer/rewards.php')) ?>">All rewards</a></div>
    <?php if ($featured): ?>
        <div class="ticket-grid"><?php foreach ($featured as $reward) { require BASE_PATH . '/includes/reward_card.php'; } ?></div>
    <?php else: ?>
        <div class="empty"><?= icon('gift') ?><h3>No rewards yet</h3><p>Your points are saved for when they arrive.</p></div>
    <?php endif; ?>

    <div class="section-head"><h2>Recent activity</h2><a class="link" href="<?= e(url('customer/history.php')) ?>">Full history</a></div>
    <?php if ($transactions): ?>
        <?php require BASE_PATH . '/includes/tx_list.php'; ?>
    <?php else: ?>
        <div class="empty"><?= icon('box') ?><h3>Nothing here yet</h3><p>Scan the code inside your first box to start.</p><a class="btn btn-green" href="<?= e(url('customer/scan.php')) ?>">Scan a product</a></div>
    <?php endif; ?>
</div>
<?php require BASE_PATH . '/includes/footer.php';
