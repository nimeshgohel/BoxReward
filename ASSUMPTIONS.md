# Assumptions
**Points per product**: set on the product (whole number). The value at the moment of claiming is stored on the code, so later price changes do not rewrite history. Points do not expire.

**Redemption rules**: one unit per request; needs an active reward, stock above zero and enough points. Redemptions start as `pending` until the factory hands over the reward. There is no customer cancellation. The reference proves the redemption.

**Product verification**: a code looks like `BXR-XXXX-XXXX-XXXX` using 31 characters (no 0, O, 1, I, L). Disabled codes and codes of inactive products are refused.

**QR security**: the QR holds a URL with the random code only (about 59 bits), no database IDs. Opening it never awards points; the customer must sign in and press the button. Anyone who sees an unused slip can claim it, so slips must be sealed inside the box.

**Customer accounts**: one account per email; passwords 8 to 72 characters with upper case, lower case and a number. Email ownership is not verified. Sessions end after 30 idle minutes. Registration tells the user when an email is already registered (usability chosen over hiding it; sign-up is rate limited).

**Reward stock**: reduced at redemption time, never below zero.

**Fraud prevention (defaults, in `settings`)**: 10 code attempts per user and 30 per IP in 10 minutes. Fixed in code: 5 sign-ins per email+IP and 30 per IP in 15 minutes; 15 redemptions per user in 10 minutes. Logs are for review; accounts are not blocked automatically.

**Admin permissions**: the `role` column and tables exist; admin screens and their rules come in the next phase. Customer sign-in refuses admin accounts.

**Demo data**: products, prices in rupees, rewards and the demo codes are invented examples.
