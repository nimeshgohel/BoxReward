<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/RewardService.php';
$user = require_customer();

if (is_post()) {
    csrf_verify();
    $result = RewardService::redeem((int) $user['id'], (int) post('reward_id'), post('request_token'));
    if ($result['ok']) {
        $_SESSION['redeemed'] = $result;
    } else {
        flash('error', $result['message']);
    }
    redirect('customer/rewards.php');
}

$done = $_SESSION['redeemed'] ?? null;
unset($_SESSION['redeemed']);
$type = is_string($_GET['type'] ?? null) && isset(RewardService::TYPES[$_GET['type']]) ? $_GET['type'] : null;
$rewards = RewardService::active($type);
$balance = (int) $user['points_balance'];

$title = 'Rewards';
$layout = 'customer';
require BASE_PATH . '/includes/header.php';
?>
<div class="wrap page">
    <h1>Rewards store</h1>
    <p class="muted">You have <strong><?= number_format($balance) ?></strong> points to spend.</p>
    <nav class="filters" aria-label="Reward type">
        <a href="<?= e(url('customer/rewards.php')) ?>" <?= $type === null ? 'aria-current="page"' : '' ?>>All</a>
        <?php foreach (RewardService::TYPES as $key => $label): ?>
            <a href="<?= e(url('customer/rewards.php?type=' . $key)) ?>" <?= $type === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($rewards): ?>
        <div class="ticket-grid"><?php foreach ($rewards as $reward) { require BASE_PATH . '/includes/reward_card.php'; } ?></div>
    <?php else: ?>
        <div class="empty"><?= icon('gift') ?><h3>No rewards of this type right now</h3><p><a class="link" href="<?= e(url('customer/rewards.php')) ?>">Show all rewards</a></p></div>
    <?php endif; ?>
</div>
<?php if ($done): ?>
<dialog data-autoopen class="success-dialog">
    <div class="burst" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><span><?= icon('check') ?></span></div>
    <h3><?= e($done['message']) ?></h3>
    <p><?= e($done['title']) ?></p>
    <p class="reference"><?= e($done['reference']) ?></p>
    <p class="hint">Show this reference when you collect your reward. It is also saved in your history.</p>
    <div class="dialog-actions">
        <button type="button" class="btn btn-plain" data-close>Close</button>
        <a class="btn btn-dark" href="<?= e(url('customer/history.php?filter=redeem')) ?>">View history</a>
    </div>
</dialog>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php';
