# BoxReward

**Scan. Collect. Redeem.** A loyalty rewards system for a factory that sells boxed products. Customers collect points from a code inside each box and spend them on rewards.

## Status
| Part | State |
|---|---|
| Front page, customer account, scanning, points, rewards, history | Built |
| Database schema (all tables) and security core | Built |
| Admin panel, QR image generation, analytics, fraud screens, product/reward management | **Not built yet** (next phase) |

## Features
- Register, sign in, sign out, password reset (link written to a local file), profile and password change
- Camera QR scanning, QR photo upload, manual code entry, QR links (`verify.php?t=CODE`)
- One-time codes, transaction-locked point awards and reward redemption
- Redemption references and a filterable history
- CSRF protection, rate limiting, fraud logging

## Tech stack
PHP 8+, MySQL/MariaDB with PDO, HTML, CSS, vanilla JavaScript, html5-qrcode 2.3.8 (CDN), Apache (XAMPP). Custom CSS and inline icons are used, so Bootstrap is not needed.

## Install on Windows with XAMPP
1. Install XAMPP with PHP 8 or later.
2. Copy the `BoxReward` folder to `C:\xampp\htdocs\`.
3. In the XAMPP Control Panel start **Apache** and **MySQL**.
4. Open http://localhost/phpmyadmin, choose **Import**, and import `database/schema.sql`, then `database/seed.sql`.
   - Re-importing `schema.sql` deletes all BoxReward data.
5. Default XAMPP database settings (user `root`, empty password) work without more setup. For other settings, copy `.env.example` to `.env` and edit it. Set `APP_URL` if your folder or port differs.
6. Open http://localhost/BoxReward/

## Demo account (local use only)
| Role | Email | Password |
|---|---|---|
| Customer | demo@boxreward.test | Demo@12345 |

No admin account is seeded because the admin panel does not exist yet.

### Demo codes (each works once)
- `BXR-DEMA-BUBS-2345`, `-6789`, `-ABCD` (50 points)
- `BXR-DEMA-BTTE-2345`, `-6789`, `-ABCD` (120 points)
- `BXR-DEMA-STRE-2345`, `-6789`, `-ABCD` (200 points)
- `BXR-DEMA-PWRS-2345`, `-6789` (80 points)
- `BXR-DEMA-BUBS-XXXX` (disabled, for testing)

To test scanning, make a QR image containing one of these codes with any QR generator, then scan it or upload it.

### Create new codes
```
C:\xampp\php\php.exe database\generate_codes.php BULB-9W 20
```

## Notes
- The camera works on `http://localhost` or HTTPS. A phone opening your PC by IP address over plain HTTP cannot use the camera; use **Upload QR photo** or HTTPS.
- The scanner library and fonts load from the internet. Typing a code works offline.
- Password reset links appear in `storage/mail.log`.

## Screenshots
See `docs/screenshots/`.

## Deployment
Use HTTPS; create a MySQL user limited to this database; set it in `.env` with `APP_DEBUG=false` and the real `APP_URL`; do not import `seed.sql` (add your own products and rewards); keep `AllowOverride All` so the `.htaccess` rules apply (check that `/database/schema.sql` and `/.env` return 403); replace the file-based reset mail with real email.

## Admin panel

The project includes an administrator area at `/BoxReward/admin/login.php` (adjust the folder name if yours differs). After importing the database schema and starting Apache/MySQL, open `/BoxReward/admin/setup.php` once to create the first admin account. Use a unique password of at least 12 characters. Setup locks automatically as soon as an admin account exists. Then sign in at `/BoxReward/admin/login.php`.

The admin dashboard includes customer activation/blocking, reward creation and editing, redemption status management, box-code monitoring, and business overview statistics. Admin access is restricted to accounts whose database role is `admin`.
