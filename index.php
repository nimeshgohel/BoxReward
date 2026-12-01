<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/RewardService.php';

$rewards = RewardService::active(null, 3);
$title = 'Scan. Collect. Redeem.';
require BASE_PATH . '/includes/header.php';
?>
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1>There is a reward inside your box</h1>
            <p class="lead">Find the code slip in the box, scan it, and the points are yours. Trade them for vouchers, coupons and merchandise.</p>
            <div class="hero-actions">
                <a class="btn btn-green btn-lg" href="<?= e(url('customer/scan.php')) ?>"><?= icon('scan') ?> Scan a code</a>
                <a class="btn btn-outline btn-lg" href="#rewards">See rewards</a>
            </div>
            <p class="assure"><?= icon('shield') ?> Every code works once, for one account.</p>
        </div>
        <div class="unbox" aria-hidden="true">
            <svg viewBox="0 0 480 440" role="presentation">
                <ellipse cx="240" cy="404" rx="190" ry="22" fill="#171717" opacity=".08"/>
                <!-- back flaps and inside -->
                <path d="M80 222L40 176l160-56 40 46z" fill="#E4C29A"/>
                <path d="M400 222l40-46-160-56-40 46z" fill="#D9B083"/>
                <path d="M80 222l160-56 160 56-160 62z" fill="#8F6136"/>
                <g class="slip">
                    <rect x="158" y="38" width="164" height="226" rx="14" fill="#fff" stroke="#171717" stroke-width="3"/>
                    <g transform="translate(192 62)" fill="#171717">
                        <path d="M0 0h30v30H0zm8 8v14h14V8zM66 0h30v30H66zm8 8v14h14V8zM0 66h30v30H0zm8 8v14h14V74z" fill-rule="evenodd"/>
                        <path d="M40 0h8v16h-8zM52 8h8v8h-8zM40 24h18v8H40zM0 40h16v8H0zM24 40h8v18h-8zM40 40h16v16H40zM64 40h8v8h-8zM80 40h16v8H80zM72 52h12v14H72zM8 54h8v6H8zM40 64h8v20h-8zM54 60h12v8H54zM54 76h20v8H54zM82 72h14v8H82zM66 88h12v8H66zM86 88h10v8H86zM40 90h16v6H40z"/>
                    </g>
                    <text x="240" y="199" text-anchor="middle" class="slip-points">+50</text>
                    <text x="240" y="219" text-anchor="middle" class="slip-note">sample slip</text>
                </g>
                <!-- front of box -->
                <path d="M80 222l160 62v120L80 338z" fill="#C8955A"/>
                <path d="M400 222l-160 62v120l160-66z" fill="#B27F47"/>
                <path d="M80 222l160 62-44 50-162-64z" fill="#E0B988"/>
                <path d="M400 222l-160 62 44 50 162-64z" fill="#D2A570"/>
                <path d="M126 322l62 25v26l-62-25z" fill="#F4F5F7" opacity=".9"/>
            </svg>
        </div>
    </div>
</section>

<section class="band">
    <div class="wrap">
        <h2>From box to reward in three steps</h2>
        <ol class="belt">
            <li><span class="step">1</span><h3>Open the box</h3><p>Look for the printed slip with a QR code and a code starting with BXR.</p></li>
            <li><span class="step">2</span><h3>Scan or type it</h3><p>Sign in, point your camera at the QR, or enter the code by hand.</p></li>
            <li><span class="step">3</span><h3>Spend your points</h3><p>Pick a reward, confirm, and keep the reference number for collection.</p></li>
        </ol>
    </div>
</section>

<section class="section" id="rewards">
    <div class="wrap">
        <h2>Rewards you can collect</h2>
        <?php if ($rewards): ?>
            <div class="ticket-grid">
                <?php $balance = null; foreach ($rewards as $reward) { require BASE_PATH . '/includes/reward_card.php'; } ?>
            </div>
        <?php else: ?>
            <div class="empty"><?= icon('gift') ?><h3>New rewards are on the way</h3><p>Check back soon. Points you collect now stay in your account.</p></div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="wrap cta">
        <div><h2>Keep the slip from your next box</h2><p>Creating an account takes about a minute.</p></div>
        <a class="btn btn-dark btn-lg" href="<?= e(url('auth/register.php')) ?>">Create account</a>
    </div>
</section>
<?php require BASE_PATH . '/includes/footer.php';
