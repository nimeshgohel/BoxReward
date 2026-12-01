# AI log
This records the real session. Add your later prompts so it reaches the 5 to 10 your brief asks for.

## Prompts
1. The full project brief (stack, features, security, phases).
2. "give me code in php and attractive design ui and ux light background and unique front and customer attractive theme"

## AI decisions
- Built the front page and customer side first; admin later.
- Light theme with a carton and tear-off ticket identity, using the brief's colours plus a cardboard brown.
- Custom CSS instead of Bootstrap; inline icons.
- Added `password_resets` and `rate_limits` tables to the required ten.

## Mistakes, discovery and correction
| Mistake | Found by | Fix |
|---|---|---|
| Demo codes contained the letter L, which the code format excludes | Reviewing seed data against the alphabet | Renamed the codes |
| Placeholder password hash used for unknown emails at sign-in | Code review | Do real hashing work instead |
| Hidden "Stop camera" button was visible because button CSS overrode `hidden` | Browser screenshot | Added a `[hidden]` rule |
| File upload control gave no visible keyboard focus | Code review | Input moved inside its label |

## Testing interactions
See TESTS.md.
