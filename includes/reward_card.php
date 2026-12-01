<?php
/**
 * One reward drawn as a tear-off ticket.
 * Expects $reward; optional $balance (null for signed-out visitors).
 */
$balance = $balance ?? null;
$cost    = (int) $reward['points_required'];
$stock   = (int) $reward['stock'];
$short   = $balance === null ? 0 : max(0, $cost - $balance);
$image   = basename($reward['image']);
?>
<article class="ticket<?= $stock < 1 ? ' is-out' : '' ?>">
    <div class="ticket-body">
        <img src="<?= e(asset('images/rewards/' . $image)) ?>" alt="" width="320" height="200" loading="lazy">
        <div class="ticket-text">
            <h3><?= e($reward['title']) ?></h3>
            <p><?= e($reward['description']) ?></p>
            <div class="ticket-meta">
                <span class="tag"><?= e(RewardService::TYPES[$reward['type']] ?? 'Reward') ?></span>
                <span class="<?= $stock < 1 ? 'stock-out' : 'stock-in' ?>"><?= $stock < 1 ? 'Out of stock' : $stock . ' left' ?></span>
            </div>
        </div>
    </div>
    <div class="ticket-stub">
        <div class="cost"><b><?= number_format($cost) ?></b> points</div>
        <?php if ($balance === null): ?>
            <a class="btn btn-dark" href="<?= e(url('auth/register.php')) ?>">Join to redeem</a>
        <?php elseif ($stock < 1): ?>
            <button class="btn btn-muted" disabled>Unavailable</button>
        <?php elseif ($short > 0): ?>
            <button class="btn btn-muted" disabled><?= number_format($short) ?> to go</button>
        <?php else: ?>
            <form method="post" action="<?= e(url('customer/rewards.php')) ?>"
                  data-confirm="Redeem <?= e($reward['title']) ?> for <?= number_format($cost) ?> points?" data-confirm-label="Redeem reward">
                <?= csrf_field() ?>
                <input type="hidden" name="reward_id" value="<?= (int) $reward['id'] ?>">
                <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <button class="btn btn-green">Redeem</button>
            </form>
        <?php endif; ?>
        <?php if ($balance !== null && $stock > 0 && $short > 0): ?>
            <progress max="<?= $cost ?>" value="<?= min($balance, $cost) ?>" aria-label="Progress to this reward"></progress>
        <?php endif; ?>
    </div>
</article>
