# Tests

## Environment
Run on PHP 8.3 with the built-in web server and a **temporary SQLite copy** of the database, because MySQL and Apache were not available. `FOR UPDATE` was removed in that copy. The shipped code uses MySQL.

**So these are not yet verified:** importing the SQL files into MySQL/MariaDB, row locking under simultaneous requests, `.htaccess` rules under Apache, the camera and QR photo scanning (the CDN library could not load), and password reset on Windows. Run the manual checks below on XAMPP.

## Automated HTTP tests: 48 of 48 passed
Expected result is the scenario name.

| # | Scenario | Actual |
|---|---|---|
| 1 | signed-out dashboard redirects to login | Pass |
| 2 | signed-out scan redirects to login | Pass |
| 3 | signed-out rewards redirects to login | Pass |
| 4 | signed-out history redirects to login | Pass |
| 5 | signed-out profile redirects to login | Pass |
| 6 | weak password rejected | Pass |
| 7 | registration signs in | Pass |
| 8 | session id changes at sign-in | Pass |
| 9 | role and points cannot be injected | Pass |
| 10 | password is hashed | Pass |
| 11 | duplicate email rejected | Pass |
| 12 | logout ends access | Pass |
| 13 | wrong password rejected | Pass |
| 14 | SQL injection login rejected | Pass |
| 15 | login works | Pass |
| 16 | manual code, loose formatting, awards 50 | Pass |
| 17 | own duplicate rejected | Pass |
| 18 | other account cannot reuse | Pass |
| 19 | unknown code rejected | Pass |
| 20 | SQL injection code rejected | Pass |
| 21 | disabled code rejected | Pass |
| 22 | balance unchanged by failures | Pass |
| 23 | fraud log: invalid_code | Pass |
| 24 | fraud log: duplicate_code | Pass |
| 25 | fraud log: disabled_code | Pass |
| 26 | fraud log masks codes | Pass |
| 27 | claim without CSRF token blocked | Pass |
| 28 | redeem with wrong CSRF token blocked | Pass |
| 29 | 11th code attempt rate limited | Pass |
| 30 | valid code also blocked while limited | Pass |
| 31 | fraud log: rapid_submissions | Pass |
| 32 | QR link does not claim by GET | Pass |
| 33 | QR link survives sign-in and prefills | Pass |
| 34 | insufficient points refused | Pass |
| 35 | out of stock refused | Pass |
| 36 | redemption deducts points and stock once | Pass |
| 37 | repeat request returns same result | Pass |
| 38 | fraud log: duplicate_redemption | Pass |
| 39 | ledger matches balances | Pass |
| 40 | history shows reference | Pass |
| 41 | history tolerates bad parameters | Pass |
| 42 | name is escaped (XSS) | Pass |
| 43 | password change keeps this session | Pass |
| 44 | password change ends other sessions | Pass |
| 45 | password reset works | Pass |
| 46 | reset link single use | Pass |
| 47 | deactivated account loses access at once | Pass |
| 48 | login rate limited after 5 | Pass |

## Browser checks (Chromium, 1280px and 390px)
| Check | Result |
|---|---|
| No horizontal overflow on front, auth and customer pages | Pass |
| Manual claim shows success dialog and updates balance | Pass |
| Invalid code shows an inline error | Pass |
| Redeem asks for confirmation, then shows a reference | Pass |
| Scanner library unavailable shows a message | Pass |
| Script errors (apart from the expected 422 for an invalid code) | None |

## Manual checks on XAMPP
| Check | Expected | Actual |
|---|---|---|
| Import schema.sql then seed.sql | No errors | |
| Sign in with the demo account | Dashboard shows 300 points | |
| Start camera and scan a QR holding a demo code | Points added | |
| Upload a QR photo | Points added | |
| Same code submitted from two browsers at once | One success only | |
| Redeem the last item of a reward from two accounts at once | One success only | |
| Open /BoxReward/database/schema.sql and /BoxReward/.env | 403 | |
| Run generate_codes.php and claim a new code | Points added | |
| Forgot password using storage/mail.log | Password changes | |
| Admin login and admin pages | Not built yet | Not applicable |
