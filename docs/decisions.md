# Decisions

Every decision of this project and why it was made. [PLAN.md](../PLAN.md) says **what** we build, this file says **why**.

**How this file is kept**
- Each decision has a number that never changes and is never reused
- A changed decision stays here, marked "Replaced by" with the new number, so the history is visible
- Something is listed as decided only after the project owner decided it. Everything else is under "Not decided yet"
- "Instead of" lists the options that were rejected

## Scope and work

| # | Decision | Why | Instead of |
|---|---|---|---|
| 1 | Two deep features: checkout with key delivery, and search | The assignment says a few features done extensively beat many. These two hold the most risk and the most visible value | Many shallow features |
| 2 | No seller dashboard, admin, reviews, wishlist, several currencies or email | Not part of the buyer's main path. Time goes to the deep features | Building them simply |
| 3 | Own deadline of 2 days with Sunday as reserve | Leaves the rest of the official 7 days as safety | Using all 7 days |
| 4 | Riskiest parts first: checkout before store, deployment before polish | Late surprises in checkout or hosting are the most expensive | Page by page |
| 5 | Name "Ameba", own amoeba logo, note "study project, not affiliated with Eneba" | A public copy with the real name and a sign in form could be reported as phishing | Real name and logo |
| 6 | The database was drafted by the project owner and reviewed by AI against numbered rules | The owner must be able to explain every part | AI writes the database |

## Stack and hosting

| # | Decision | Why | Instead of |
|---|---|---|---|
| 7 | Plain Vite, React, TypeScript | Less complexity and fewer bugs in 2 days, low risk of caching private data, the layout shows at once while the server wakes up. The assignment does not ask for server rendering. Cost: weaker link previews | Next.js (first plan), Vite with React Router framework, Inertia |
| 8 | Laravel with a REST API | The assignment asks for a PHP backend and allows REST | |
| 9 | Postgres for data, sessions and search | One transaction can cover orders and keys, so "no key sold twice" is provable. Full text and trigram search are built in | Separate search service |
| 10 | Redis only after everything else works | Not required. It adds no safety, one more service and fallback code | Redis for reservations, bestsellers and recently viewed (first plan) |
| 11 | Vercel, Render and Neon free tiers | The assignment requires a free tier | Paid Render instance |
| 12 | No background workers | Free tiers have none, and a polling queue keeps the database awake. Safety must not depend on cleanup | Queue worker |
| 13 | Health address is pinged every 10 minutes during evaluation, plus a "server is waking up" message | Reviewers should not wait a minute. The address makes no database query, so the database can sleep | Message only |
| 14 | Tailwind CSS with shared design values | Fastest way to match a custom look | CSS Modules, component library |
| 15 | TanStack Query for loading data | Loading, error and repeat states for every home block without own code | Own code |
| 16 | Generated covers (title, colour, pattern) | No rights problem and works for any number of products. Cost: looks less real | Game data service, mixed |
| 17 | Local Postgres on port 5434, PHP 8.4 with FrankenPHP | 5432 and 5433 are used by other projects. The web server is in the same image, so Render needs one container | Separate web server |
| 18 | Laravel skeleton files `AGENTS.md` and `CLAUDE.md` removed | They told AI agents to run remote install scripts | Keeping them |

## Login and security

| # | Decision | Why | Instead of |
|---|---|---|---|
| 19 | Vercel forwards `/api` and `/sanctum`; Sanctum cookies | The browser sees one domain, so cookies work and no token is readable by scripts. Free | Token in browser storage, own domain |
| 20 | Secret header between Vercel and Laravel | Anyone could call Render directly and fake a visitor address, which would break rate limits | Trusting every header |
| 21 | `SameSite=Lax` cookies | `Strict` can drop the login when returning from a payment page | `Strict` |
| 22 | Sessions in Postgres | Durable, no extra service | Redis |
| 23 | Email and password only | No email is sent, so magic links and codes cannot work. Buttons that do nothing look broken | Social sign in, magic link |
| 24 | Keys encrypted, with a keyed hash for duplicates | Encryption gives a different result each time, so it cannot find duplicates | Plain text |
| 25 | Click to reveal a key, and log it | Safer on shared screens and gives a record | Show at once |

## Checkout and payment

| # | Decision | Why | Instead of |
|---|---|---|---|
| 26 | Postgres decides who owns a key | Owner's rule: "there must be no weaknesses". One transaction, easiest to prove | Redis, or both |
| 27 | Reservation lasts 10 minutes for every product | One rule, easiest to test. Stock returns quickly | 35 minutes, 5 minutes for popular offers, based on stock |
| 28 | Keys are released only after the provider confirms the session expired (`closing` status) | Otherwise a buyer could still pay for a released key | Treating an ended reservation as free |
| 29 | A declined card releases nothing | The buyer may have typed something wrong and can retry | Release on failure |
| 30 | `late_payment` status: give a free key, otherwise refund | Money must never arrive without a key or a refund | Ignoring it |
| 31 | No refund button, automatic refunds only | There is no admin | Refund feature |
| 32 | Payment is simulated first behind an interface, Stripe only if time is left | The assignment allows it. Checkout can be finished without an outside account, and failures can be shown on demand | Stripe only, or one "pay" button that tests nothing |
| 33 | The simulation has sessions, signed webhooks and outcome buttons | Without them late payment, `closing` and duplicate webhooks would be untested | Setting the order to paid |
| 34 | The webhook handler is called directly with a signed payload | Laravel calling its own address on a small server can wait on itself | Web request to itself |
| 35 | One method, "Simulated payment", no card fields or bank logos | Nobody should enter real card data | Copying Eneba's list |
| 36 | Keys are reserved on "Continue" in the payment step | People who only look do not block keys | On "Proceed to checkout" |
| 37 | One open order per user. Same cart resumes it, a different cart closes it and starts a new one | Smooth, and one person cannot hold everything | Always resume, always replace |
| 38 | Back from payment keeps the reservation | Accidental clicks are not punished, and opening a page never changes an order | Cancel at once |
| 39 | At most 5 of one offer and 10 keys per order | Limits holding keys for free | No limit |
| 40 | Locking order: order, offers, keys, products, each by ID. No provider call while holding a lock | Prevents deadlocks | |

## Store, cart and home page

| # | Decision | Why | Instead of |
|---|---|---|---|
| 41 | Game, product, offer, key | Same structure as Eneba, exact filters | Product, offer, key |
| 42 | One card per product | Price, platform and region are exact | One card per game |
| 43 | Cart in browser storage, validated by the server | Survives sign in without merging, least code. The server never trusts its prices | Cart in Postgres, signed-in only |
| 44 | The cart stores a specific offer | The buyer gets the chosen seller and price | Product, cheapest chosen later |
| 45 | "Add to cart" on a card adds the cheapest offer in stock | Matches the price on the card, needs no extra data | Featured offer |
| 46 | Quantity changes only in the cart | The order is final when keys are reserved, so fewer cases to test | Also in the payment step |
| 47 | Each home block loads from its own address, and the backend returns their order, titles and addresses | Strongest answer to "nothing hardcoded" | Order fixed in the frontend |
| 48 | Buyer's country is fixed to Lithuania | Real region check without a setting on every page | Country choice, warning on everything not Global |
| 49 | Region contains countries only | Eneba's lists per product have no clear pattern | Exceptions per product, rule per platform and region |
| 50 | Global has a row for every country | One check for all regions, no special case | "Contains everything" column |
| 51 | Recommended uses recently viewed, bestsellers as fallback | Simple and explainable | Own model |

## Search

| # | Decision | Why | Instead of |
|---|---|---|---|
| 52 | Full text, prefix, trigram and aliases in one score | Typos work even when full text finds a few poor results. Trigrams cannot connect "gta" to "Grand Theft Auto", so aliases are needed | Trigram only as fallback, Meilisearch |
| 53 | `simple` text configuration, accents removed, numbers normalized | Title words must not be shortened or dropped. "gta 5" finds "GTA V" | English configuration |
| 54 | `SET LOCAL`, never plain `SET` | Neon's pooler shares connections between visitors | `SET` |

## Database

Decided on 3 December 2026 after the draft was reviewed and tried on Postgres.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 55 | Cheapest price and stock are calculated when reading | Always correct. 1,000 products, 6,000 offers and 60,000 keys took about 12 ms locally | Stored: two buyers taking the last keys of two offers at once left "1 offer" when there were 0 |
| 56 | `sold_count` is stored on products | Only a `+ 1`, so it cannot be calculated wrongly, and seeds need starting values | Counting orders each time |
| 57 | Every game, DLC and gift card is a row in `games` with its `type` | Several DLCs work, and the type is in one place. The draft refused a second DLC of the same game | Type on products, games only |
| 58 | Search text in two places: `products.search_text` for full text, `normalized` titles and aliases for exact, prefix and typo matches | "elden ring steam" needs all words, but typo matching on all words makes "steem" match every Steam product | Only one of them |
| 59 | Banner stores an internal address that starts with one `/` | Can point to a filtered store page and never to another site | Product, or both, which can disagree |
| 60 | Date sorting uses `games.released_on` | Means something to a buyer | Date added to the store |
| 61 | "A sold key never changes" is kept by code and a test | Fewer hidden parts to explain | Database trigger |
| 62 | Statuses are text with a check | Easy to change | Postgres list type |
| 63 | Keys have a random public ID | A counting ID shows how many keys the store has | Counting ID with owner check |
| 64 | Reservation end only on the order | Two copies can disagree | Also on each key |
| 65 | Old price on the offer | The discount belongs to the same offer as the price | On the product |
| 66 | Editions are a table, with "Standard" instead of empty | Postgres treats two empty values as different, so the same product could be added twice | Text, part of the title |
| 67 | No operating system | Platform already tells the buyer where the key works | Filter for it |
| 68 | `cart_hash` on the order | Needed to refuse a repeated request with a different cart | Comparing items |
| 69 | A key and its order item are connected by item **and** offer | The database itself refuses a key from another offer. The draft accepted one | Code |
| 73 | No `users.country_code` | Country is fixed, and guests need it too, so it is a setting | Column on users |
| 74 | No `email_verified_at`, `password_reset_tokens` or job tables | No email, no workers | Laravel's defaults |
| 75 | No `is_active` on games and platforms | Product, offer and seller switches are enough to decide what can be bought | Five switches |
| 76 | No product description or image addresses for games, products and banners. Games and banners have a cover colour and pattern | Repeated text, and covers are generated (16) | Stored image addresses |
| 77 | No `discount_percent`, `min_price_cents`, `buyable_offer_count`, `view_count` | Calculated (55) or unused | Stored copies that can be wrong |
| 78 | No edition slug and order, `order_items.created_at`, `home_blocks.genre_id`, banner start and end, `key_reveals.ip_address` | Nothing uses them, and the last one is personal data | Keeping them |
| 79 | No "Remember me", so no `remember_token` | Simpler sign in and no long-lived logins to protect. Cost: buyers sign in again after 2 hours without activity | "Remember me" box |
| 80 | Seed data: about 300 products from about 80 real game titles, about 1,200 offers, 10,000 random keys that are clearly fake | Paging, filters, filter counts, typos and prefixes can be tested properly. Real titles make typo search convincing, and it fills Neon quickly | About 1,000 products with invented titles, about 60 written by hand |
| 81 | No `unaccent` extension | Accents are removed in PHP (B3), so nothing uses it. One less thing to explain | Normalizing inside Postgres |
| 82 | No `platforms.icon_url`; the frontend draws own icons by platform | No image files and no logo rights to care about | Filling the column |

## Login

Decided on 3 December 2026. The traps were tried on the real framework first.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 83 | Own small controllers for register, sign in and sign out | About three, easy to explain | Laravel Fortify |
| 84 | Routes are checked with `auth:web`, using Sanctum's cookie and request forgery parts | No token lookup, so an unknown bearer token cannot cause an error. Sign out works behind it | `auth:sanctum` |
| 85 | Request forgery: accept `Sec-Fetch-Site: same-origin`, otherwise require the token | Laravel 13's default. Browsers set the header themselves, the token covers old browsers | Only token, only origin |
| 86 | Catalogue and search have no session, personal addresses have one | One first visit with 7 requests made 7 session rows | Session everywhere |
| 87 | New session ID on sign in and register. Sign out deletes the session and works even if it already ended | An old session ID is useless to someone who knew it | Only removing the user |
| 88 | Registering signs in at once | There is no email confirmation | Going to sign in |
| 89 | Email and password only, no name | Matches Eneba and stores less | Name column |
| 90 | Password: 8 characters to 72 bytes, not the email, not on a small list of common passwords | No outside service. Bcrypt ignores everything after 72 bytes | Online check of leaked passwords, forced symbols |
| 91 | Password is typed twice when registering | Owner's reason: no email, so there is no way to reset a mistyped password | One field with "Show" |
| 92 | Bcrypt cost 10 | About 0.5 s on a tenth of a processor. Cost 12 took 1.9 s there | Cost 12, Argon2 |
| 93 | Registering says "already registered"; sign in always says the same and takes similar time | Clear for buyers. Hiding it needs email confirmation | Unclear message |
| 94 | The cart stays the same after sign in, is cleared on sign out, and is kept if the session only expires | No merging, safe on shared computers | Never cleared, or a cart per user |
| 95 | Return address is in `?next=` | Survives reload, passes between sign in and register | Router memory |
| 96 | One `['user']` cache entry, set from the sign in answer. Personal data under `['me', ...]`, removed when the user changes | The catalogue stays cached and nobody sees another user's data. Clearing everything left old data on an open page | Clear everything, user ID in every key |
| 97 | `/api/user` returns only the email | The counting ID is not needed and shows how many users exist | ID, name and email |
| 98 | Limits: sign in 5 failed per minute per email and address, 20 per minute per address, 30 failed per hour per email. Register 10 per hour per address | By email alone a stranger can lock the owner out, by address alone attackers change addresses | One limit |

## Documents

| # | Decision | Why | Instead of |
|---|---|---|---|
| 70 | Chat log is converted from the saved transcript at the end and checked for personal data | Complete, and the assignment requires it | Export after each session, summary by hand |
| 71 | eneba.com was studied in the browser, plus the owner's screenshots | Closest to the brief | Design from memory |
| 72 | Every decision and its reason is written in this file | The project must be explained and justified | |

## Made while building

Small choices made by AI during a build step. The project owner can change any of them.

| # | Choice | Why | Instead of |
|---|---|---|---|
| B1 | Migrations are plain SQL, the same text as [database.md](database.md) | Most rules are checks and partial indexes that Laravel's builder cannot write, and one text is easier to explain | Laravel's builder with extra SQL |
| B2 | One `GAME_KEY_SECRET`, from which the encryption and the hash secret are derived | One value to keep safe, separate from `APP_KEY` | Two secrets, or `APP_KEY` |
| B3 | Text is normalized in PHP, not in Postgres | Titles and typed searches go through exactly the same steps, including Roman numbers | `unaccent` in Postgres |
| B4 | The store is the same on every seed run, only key texts are truly random and start with `FAKE-` | Tests and search queries are repeatable, and nobody can work out the keys from the public code | All random, or all the same |
| B5 | Seeding a filled database adds nothing, and a failed run adds nothing | Cannot double or half fill the public store | |
| B6 | Awkward cases are seeded on purpose: at least 8 sold out products, about 90 sold out offers, 80 offers with one key, hidden products, hidden offers, one closed seller | The store meets them during normal testing | Only perfect data |
| B7 | No ready-made buyer account | A known password on a public address is a risk, and registering is quick | Demo account |
| B8 | Popularity is lower in regions outside Europe | Bestsellers should be usable by a Lithuanian buyer | Same everywhere |
| B9 | Sign in attempts are counted before the password is checked, a correct one is taken back | 20 wrong passwords sent at once: 5 were checked, 15 refused. Counting afterwards lets all 20 through | Laravel's own limit on failures |
| B10 | An IPv6 `/64` counts as one address, and limit keys are hashed | One home has a whole `/64`. Emails are not readable in the cache table | Whole IPv6 address, plain keys |
| B11 | Personal addresses are in a `visitor` middleware group, and register, sign in and sign out answer 403 without a session | Requests from an unknown origin caused error 500 | `statefulApi()` on every address |
| B12 | Signing in or out is told to other tabs with BroadcastChannel | A signed-out tab must not keep showing personal data | Only refetching on focus |
| B13 | An answer to an earlier request is cancelled before sign in and sign out | It carries the old session cookie and would sign the visitor out again | |
| B14 | `RequireUser` keeps the page when a background refresh fails | A short network problem must not hide the orders page | Error page |
| B15 | The common password list is a small file in the repository | No outside service, enough with the limits | Full leaked password list |
| B16 | Sign in pages say "Hello, player!" and "Please do not use a password from another site" | Eneba's layout with own text, and honest about being a study project | Eneba's text |

## Not decided yet

| # | Question |
|---|---|
| Q2 | Without a worker, what sends the webhook after "pay with a delayed webhook"? The owner decided this can wait until checkout |
