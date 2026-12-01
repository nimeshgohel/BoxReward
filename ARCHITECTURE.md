# Architecture
## Technology choices
Plain PHP 8 and PDO as required. Server-rendered pages; JavaScript only for scanning, dialogs and toasts. MVC-inspired: page scripts act as controllers and views, business rules live in `app/services`, shared concerns in `includes`.

## System
```mermaid
flowchart LR
  B[Browser] -->|HTTPS / localhost| A[Apache + PHP pages]
  A --> I[includes: session, auth, CSRF, helpers]
  A --> S[services: CodeService, RewardService]
  I --> D[(MySQL)]
  S --> D
  B -.QR library.-> C[cdnjs]
```

## Database
```mermaid
erDiagram
  users ||--o{ product_codes : redeems
  users ||--o{ point_transactions : has
  users ||--o{ reward_redemptions : makes
  users ||--o{ fraud_logs : triggers
  users ||--o{ admin_activity_logs : performs
  users ||--o{ password_resets : requests
  products ||--o{ product_batches : has
  products ||--o{ product_codes : identifies
  product_batches ||--o{ product_codes : contains
  rewards ||--o{ reward_redemptions : chosen_in
  product_codes ||--o| point_transactions : earns
  reward_redemptions ||--o| point_transactions : spends
```
`settings` and `rate_limits` stand alone. `users.points_balance` is a stored total updated in the same transaction as the `point_transactions` ledger.

## Claiming a code
```mermaid
sequenceDiagram
  Customer->>PHP: POST code + CSRF token
  PHP->>MySQL: rate limit check
  PHP->>MySQL: BEGIN, SELECT code FOR UPDATE
  PHP->>MySQL: mark redeemed, add points, add ledger row
  PHP->>MySQL: COMMIT
  PHP-->>Customer: points and new balance
```
A failure rolls everything back. Unique keys on `point_transactions.product_code_id` and `(user_id, request_token)` are a second guard against double awards and double redemptions.

## Security
Native prepared statements; output escaping; CSRF token on every POST; `password_hash`/`password_verify`; session ID regeneration, HttpOnly and SameSite cookies; password change ends other sessions; user status checked on each request; Content Security Policy and related headers; `.htaccess` blocks private folders and files; codes are masked in fraud logs.

Known limits: no email verification or two-factor sign-in; rate limits by IP can affect customers sharing one network; the CDN script has no integrity hash.
