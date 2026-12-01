</main>
<footer class="footer">
    <div class="wrap">
        <strong><?= e(APP_NAME) ?></strong>
        <span><?= e(APP_TAGLINE) ?></span>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
