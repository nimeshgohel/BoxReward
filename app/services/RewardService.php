<?php
declare(strict_types=1);

final class RewardService
{
    public const TYPES = [
        'voucher'     => 'Product voucher',
        'discount'    => 'Discount coupon',
        'merchandise' => 'Merchandise',
        'offer'       => 'Special offer',
    ];

    public static function active(?string $type = null, int $limit = 50): array
    {
        $sql = 'SELECT * FROM rewards WHERE is_active = 1';
        $params = [];
        if ($type !== null && isset(self::TYPES[$type])) {
            $sql .= ' AND type = ?';
            $params[] = $type;
        }
        $sql .= ' ORDER BY is_featured DESC, points_required ASC LIMIT ' . max(1, min(100, $limit));
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Redeems a reward. $requestToken identifies one button press: sending it
     * twice returns the first result and charges nothing more.
     * @return array{ok:bool,message:string,reference?:string,title?:string}
     */
    public static function redeem(int $userId, int $rewardId, string $requestToken): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $requestToken)) {
            return self::fail('This request is not valid. Refresh the page and try again.');
        }
        if (!rate_limit_hit('redeem:user:' . $userId, 15, 600)) {
            log_fraud($userId, 'rapid_submissions', 'medium', 'Reward redemption limit reached');
            return self::fail('Too many attempts. Wait a few minutes and try again.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Locking the customer first serialises all of their redemptions.
            $stmt = $pdo->prepare('SELECT points_balance FROM users WHERE id = ? AND is_active = 1 FOR UPDATE');
            $stmt->execute([$userId]);
            $balance = $stmt->fetchColumn();
            if ($balance === false) {
                $pdo->rollBack();
                return self::fail('Your account cannot redeem rewards.');
            }

            $stmt = $pdo->prepare(
                'SELECT rr.reference, r.title FROM reward_redemptions rr
                 JOIN rewards r ON r.id = rr.reward_id
                 WHERE rr.user_id = ? AND rr.request_token = ?'
            );
            $stmt->execute([$userId, $requestToken]);
            if ($existing = $stmt->fetch()) {
                $pdo->rollBack();
                log_fraud($userId, 'duplicate_redemption', 'low', 'Same redemption request sent again');
                return ['ok' => true, 'message' => 'This reward was already redeemed.',
                        'reference' => $existing['reference'], 'title' => $existing['title']];
            }

            $stmt = $pdo->prepare('SELECT * FROM rewards WHERE id = ? FOR UPDATE');
            $stmt->execute([$rewardId]);
            $reward = $stmt->fetch();
            if (!$reward || (int) $reward['is_active'] !== 1) {
                $pdo->rollBack();
                return self::fail('This reward is no longer available.');
            }
            if ((int) $reward['stock'] < 1) {
                $pdo->rollBack();
                return self::fail('This reward is out of stock.');
            }
            $cost = (int) $reward['points_required'];
            if ((int) $balance < $cost) {
                $pdo->rollBack();
                return self::fail('You need ' . ($cost - (int) $balance) . ' more points for this reward.');
            }

            $stock = $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = ? AND stock > 0');
            $stock->execute([$rewardId]);
            $debit = $pdo->prepare(
                'UPDATE users SET points_balance = points_balance - ? WHERE id = ? AND points_balance >= ?'
            );
            $debit->execute([$cost, $userId, $cost]);
            if ($stock->rowCount() !== 1 || $debit->rowCount() !== 1) {
                $pdo->rollBack();
                return self::fail('The reward could not be redeemed. Please try again.');
            }

            $reference = 'RDM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare(
                "INSERT INTO reward_redemptions (user_id, reward_id, reference, request_token, points_spent, status, created_at)
                 VALUES (?, ?, ?, ?, ?, 'pending', ?)"
            )->execute([$userId, $rewardId, $reference, $requestToken, $cost, now()]);
            $redemptionId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO point_transactions (user_id, type, points, balance_after, redemption_id, description, created_at)
                 VALUES (?, 'redeem', ?, ?, ?, ?, ?)"
            )->execute([$userId, -$cost, (int) $balance - $cost, $redemptionId, $reward['title'], now()]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'message' => 'Reward redeemed.', 'reference' => $reference, 'title' => $reward['title']];
    }

    private static function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}
