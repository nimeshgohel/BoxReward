<?php /** Expects $transactions. */ ?>
<ul class="tx-list">
    <?php foreach ($transactions as $tx): $points = (int) $tx['points']; ?>
        <li>
            <span class="tx-icon <?= $points >= 0 ? 'plus' : 'minus' ?>"><?= icon($points >= 0 ? 'box' : 'gift') ?></span>
            <span class="tx-main">
                <strong><?= e($tx['description']) ?></strong>
                <small><?= $tx['type'] === 'earn' ? 'Code collected' : ($tx['type'] === 'redeem' ? 'Reward redeemed' : 'Adjustment') ?>, <?= e(format_date($tx['created_at'])) ?></small>
                <?php if (!empty($tx['reference'])): ?><small>Reference <?= e($tx['reference']) ?> (<?= e($tx['status']) ?>)</small><?php endif; ?>
            </span>
            <span class="tx-points <?= $points >= 0 ? 'plus' : 'minus' ?>">
                <?= ($points > 0 ? '+' : '') . number_format($points) ?>
                <small>Balance <?= number_format((int) $tx['balance_after']) ?></small>
            </span>
        </li>
    <?php endforeach; ?>
</ul>
