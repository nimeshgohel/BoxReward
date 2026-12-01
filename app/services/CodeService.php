<?php
declare(strict_types=1);

/** Generates, normalises and claims product codes. */
final class CodeService
{
    /** No 0, O, 1, I or L, so printed codes are easy to type. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        $body = '';
        for ($i = 0; $i < 12; $i++) {
            $body .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return 'BXR-' . implode('-', str_split($body, 4));
    }

    /** Accepts any spacing or letter case. Returns null if the shape is wrong. */
    public static function normalise(string $input): ?string
    {
        if (strlen($input) > 64) {
            return null;
        }
        $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($input));
        if (!preg_match('/^BXR([' . self::ALPHABET . ']{12})$/', $clean, $m)) {
            return null;
        }
        return 'BXR-' . implode('-', str_split($m[1], 4));
    }

    /**
     * Verifies a code and awards its points exactly once.
     * @return array{ok:bool,message:string,points?:int,product?:string,balance?:int}
     */
    public static function claim(int $userId, string $input): array
    {
        $window = setting('claim_window_minutes', 10) * 60;
        $userOk = rate_limit_hit('claim:user:' . $userId, setting('claim_limit_user', 10), $window);
        $ipOk   = rate_limit_hit('claim:ip:' . client_ip(), setting('claim_limit_ip', 30), $window);
        if (!$userOk || !$ipOk) {
            log_fraud($userId, 'rapid_submissions', 'high', 'Code submission limit reached');
            return self::fail('Too many attempts. Wait a few minutes and try again.');
        }

        $code = self::normalise($input);
        if ($code === null) {
            log_fraud($userId, 'invalid_code', 'low', 'Code format not recognised', substr($input, 0, 20));
            return self::fail('That code is not valid. Check the slip inside your box and try again.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Row lock: a second request for this code waits until we finish.
            $stmt = $pdo->prepare('SELECT * FROM product_codes WHERE code = ? FOR UPDATE');
            $stmt->execute([$code]);
            $row = $stmt->fetch();

            if (!$row) {
                $pdo->rollBack();
                log_fraud($userId, 'invalid_code', 'low', 'Unknown code', $code);
                return self::fail('That code is not valid. Check the slip inside your box and try again.');
            }
            if ($row['status'] === 'redeemed') {
                $pdo->rollBack();
                $own = (int) $row['redeemed_by'] === $userId;
                log_fraud(
                    $userId,
                    'duplicate_code',
                    $own ? 'low' : 'high',
                    $own ? 'Customer re-entered their own used code' : 'Code already used by another account',
                    $code
                );
                return self::fail($own ? 'You have already collected the points for this code.' : 'This code has already been used.');
            }

            $stmt = $pdo->prepare('SELECT name, points, is_active FROM products WHERE id = ?');
            $stmt->execute([$row['product_id']]);
            $product = $stmt->fetch();

            if ($row['status'] !== 'unused' || !$product || (int) $product['is_active'] !== 1) {
                $pdo->rollBack();
                log_fraud($userId, 'disabled_code', 'medium', 'Disabled code or inactive product', $code);
                return self::fail('This code cannot be used. Contact support if your box is new.');
            }

            $points = (int) $product['points'];

            $update = $pdo->prepare(
                "UPDATE product_codes SET status = 'redeemed', redeemed_by = ?, redeemed_at = ?, points_awarded = ?
                 WHERE id = ? AND status = 'unused'"
            );
            $update->execute([$userId, now(), $points, $row['id']]);
            if ($update->rowCount() !== 1) {
                $pdo->rollBack();
                return self::fail('This code has already been used.');
            }

            $update = $pdo->prepare('UPDATE users SET points_balance = points_balance + ? WHERE id = ? AND is_active = 1');
            $update->execute([$points, $userId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Account is not able to receive points');
            }

            $stmt = $pdo->prepare('SELECT points_balance FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $balance = (int) $stmt->fetchColumn();

            $pdo->prepare(
                "INSERT INTO point_transactions (user_id, type, points, balance_after, product_code_id, description, created_at)
                 VALUES (?, 'earn', ?, ?, ?, ?, ?)"
            )->execute([$userId, $points, $balance, $row['id'], $product['name'], now()]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'ok'      => true,
            'message' => $points . ' points added for ' . $product['name'] . '.',
            'points'  => $points,
            'product' => $product['name'],
            'balance' => $balance,
        ];
    }

    private static function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}
