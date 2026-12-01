<?php
/**
 * Command line only. Creates a batch of codes until the admin panel is built.
 * Usage: php database/generate_codes.php SKU QUANTITY
 * Example: php database/generate_codes.php BULB-9W 20
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/CodeService.php';

$sku = $argv[1] ?? '';
$quantity = (int) ($argv[2] ?? 0);

$stmt = db()->prepare('SELECT id, name FROM products WHERE sku = ?');
$stmt->execute([$sku]);
$product = $stmt->fetch();
if (!$product || $quantity < 1 || $quantity > 5000) {
    fwrite(STDERR, "Usage: php database/generate_codes.php SKU QUANTITY(1-5000)\n");
    exit(1);
}

db()->beginTransaction();
$batch = 'B' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
db()->prepare('INSERT INTO product_batches (product_id, batch_code, quantity, created_at) VALUES (?, ?, ?, ?)')
    ->execute([$product['id'], $batch, $quantity, now()]);
$batchId = (int) db()->lastInsertId();
$insert = db()->prepare('INSERT INTO product_codes (product_id, batch_id, code, created_at) VALUES (?, ?, ?, ?)');
$codes = [];
for ($i = 0; $i < $quantity; $i++) {
    $code = CodeService::generate();   // the UNIQUE index rejects the (very unlikely) repeat
    $insert->execute([$product['id'], $batchId, $code, now()]);
    $codes[] = $code;
}
db()->commit();

$base = rtrim(env('APP_URL', 'http://localhost/BoxReward'), '/');
echo "Batch {$batch} for {$product['name']}\ncode,verification_url\n";
foreach ($codes as $code) {
    echo $code . ',' . $base . '/verify.php?t=' . $code . "\n";
}
