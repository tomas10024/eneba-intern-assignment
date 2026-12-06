# Ameba: plan (Eneba buyer side clone)

Buyer side only: find game keys, sign in, buy them, see them.

## Goal

A working marketplace in Eneba's style. The buying flow is smooth, correct and safe (no key sold twice), and search handles typos and partial names.

**Time:** Thursday 3 and Friday 4 December 2026, with Sunday 6 as a reserve.

## Assignment requirements

| Requirement | How it is covered |
|---|---|
| Store with filters, sorting and name search | Store page, state kept in the URL |
| Homepage blocks from the backend, nothing hardcoded | One endpoint per block, plus a layout endpoint that returns block order, titles and addresses |
| Search from anywhere, typos and partial names | Search box in the header, deep feature 2 |
| Product page with offers from several sellers | Sorted offer list |
| Cart, payment, digital key | Deep feature 1 |
| Register, sign in, protected parts | Sanctum cookies |
| Eneba look and feel | Colours, typography, spacing and components as shared design values |
| React, PHP backend, REST, any database | React + TypeScript, Laravel, Postgres |
| GitHub link, public address on a free tier | Vercel, Render, Neon |
| Full AI chat log | `docs/ai-chat-log.md` |
| Explain the code and justify the scope | README, this file and `docs/decisions.md` |

## Scope

**Deep**
1. Checkout and key delivery: reservation, idempotency, payment provider (simulated first)
2. Search: full text, prefix, trigram and aliases

**Normal**
1. Store: filters (platform, region, price, genre), pagination, sorting, all in the URL
2. Product page: several seller offers, sorted, with a region warning
3. Homepage: banner, categories, bestsellers, deals, recently viewed, recommended. Each has its own endpoint, loads separately, and has loading and error states
4. Register, sign in, order history. Checkout and orders only for signed-in users

**Simple or left out**
1. Sellers and keys come from seed data (about 300 products, 80 game titles, 1,200 offers, 10,000 fake keys); no seller dashboard or admin
2. No reviews, wishlists or multiple currencies (euro only)
3. No email, so no password reset or email verification. No "Remember me"
4. Recommended is based on recently viewed, with bestsellers as a fallback
5. No refund button. Refunds happen automatically only when a paid order cannot be fulfilled

## Stack

| Part | Choice |
|---|---|
| Frontend | Vite, React, TypeScript, React Router; Tailwind CSS with shared design values; TanStack Query |
| Backend | Laravel 13, PHP 8.3 or newer, REST |
| Login | Sanctum cookies. Vercel forwards `/api` and `/sanctum` to Laravel, so the browser sees one domain |
| Database | Postgres: data, sessions, search |
| Redis | Left out until everything else works; optional last step |
| Payment | Behind an interface (create, check, expire, refund). Simulated provider first; Stripe Checkout test mode only if time is left |
| Images | Generated covers (title, colour, pattern) |
| Hosting | Vercel (frontend), Render free tier with Docker (Laravel), Neon (Postgres), same region |
| Local | Docker Compose; no local PHP needed |
| Repository | One repository: `frontend/`, `backend/`, `docs/` |

No background workers.

## Data

Game -> Product (platform, region, edition) -> Offer (seller, price) -> Key

The exact tables, and where each rule below is kept, are in [docs/database.md](docs/database.md).

- `users`, `sessions`
- `games` (game, DLC or gift card), `genres`, `game_genre`, `game_aliases`
- `platforms`, `regions`, `countries`, `country_region`, `editions`, `products`
- `sellers`, `offers`
- `orders`, `order_items`, `game_keys`, `key_reveals`
- `payment_events`, `simulated_payment_sessions`
- `home_blocks`, `banners`, `product_views`
- From Laravel: `cache`, `cache_locks` (rate limits)

Cheapest price and stock are calculated when reading. Only `sold_count` is stored.

### Database rules

How to read: **Database** means a constraint or index makes breaking the rule impossible. **Code** means Laravel keeps it inside a transaction and a test proves it.

**General**

| # | Rule | Kept by |
|---|---|---|
| G1 | Money is a whole number of cents, never a decimal. Prices are above 0 | Database |
| G2 | Times are stored with time zone | Database |
| G3 | Every connection between tables is a foreign key | Database |
| G4 | Statuses accept only listed values | Database |
| G5 | Nothing used by an order can be deleted. Hide it instead | Database |
| G6 | Public addresses use a unique text (`slug`) for products and a random ID for orders, keys and payment sessions, never a counting number | Database |

**Catalogue**

| # | Rule | Kept by |
|---|---|---|
| C1 | A product belongs to exactly one game, platform and region | Database |
| C2 | The same game, edition, platform and region cannot appear twice. The edition is never empty, it is "Standard" | Database |
| C3 | One offer per seller and product | Database |
| C4 | A game alias is unique within its game | Database |
| C5 | The old price is empty or above the price. A deal needs an old price | Database or code |
| C6 | Only active offers with an available key can be bought | Code |
| C7 | A region contains each country at most once. A product can be used in a country only if its region contains it | Database and code |
| C8 | The price on a card is the cheapest offer that can be bought | Code |

**Keys**

| # | Rule | Kept by |
|---|---|---|
| K1 | A key belongs to exactly one offer | Database |
| K2 | The same key text cannot exist twice (keyed hash) | Database |
| K3 | A key has at most one order item. There is one place for it, so it cannot be sold twice | Database |
| K4 | `available`: no order item. `reserved`: has an order item. `sold`: has an order item and a sold time | Database |
| K5 | The key and its order item have the same offer | Database |
| K6 | A sold key never changes and is never deleted | Database |
| K7 | Key text is stored only encrypted | Code |
| K8 | Every reveal is recorded with user, key and time | Code |

**Orders**

| # | Rule | Kept by |
|---|---|---|
| O1 | An order belongs to one user | Database |
| O2 | At most one `pending` or `closing` order per user | Database |
| O3 | The idempotency key is unique per user. The same key with a different cart is refused | Database and code |
| O4 | Title, seller name and price are copied into the order item and never change | Code |
| O5 | One item per offer in an order. Quantity is 1 to 5 | Database |
| O6 | At most 10 keys per order | Code |
| O7 | Total equals the sum of its items | Code |
| O8 | Reserved or sold keys of an item equal its quantity while the order is `pending`, `closing`, `paid` or `fulfilled` | Code |
| O9 | Status changes only along the arrows in "Order statuses", and only if the old status is still the expected one | Code |
| O10 | `fulfilled` is saved together with its sold keys, or not at all | Code |
| O11 | `close_reason` is saved when entering `closing`, and decides between `expired` and `cancelled` | Database and code |

**Payment**

| # | Rule | Kept by |
|---|---|---|
| P1 | A payment event is handled once (provider and event ID) | Database |
| P2 | A payment session belongs to one order (provider and session ID) | Database |
| P3 | Repeating "create session" for an order returns the same session | Database and code |
| P4 | A simulated session leaves `open` once, so it is never both complete and expired | Code, one conditional update |
| P5 | An order has at most one refund | Database |
| P6 | The paid amount must equal the order total, otherwise the order is refunded | Database and code |

**Users and home page**

| # | Rule | Kept by |
|---|---|---|
| U1 | Email is unique, ignoring capital letters | Database |
| U2 | Recently viewed has one row per visitor and product; a new view updates its time | Database |
| U3 | A view belongs to a signed-in user or to a guest ID, never both or neither | Database |
| U4 | Home blocks have a unique position | Database |
| U5 | Each home block type appears once | Database |

**Locking order** (prevents deadlocks): user, then order, then offers by ID, then keys by ID, then products by ID (for `sold_count`). Never call the payment provider while holding a lock. Waiting for a lock ends after 5 seconds with "busy".

### Questions the design must answer fast

Each needs an index or a stored value:

1. Available keys of one offer
2. Cheapest offer of a product that can be bought
3. Store page with filters, count per filter option, sorting and pagination
4. Search by title, alias, prefix and similarity
5. Offers of one product, cheapest first
6. Orders of one user, newest first
7. Unfinished orders: reservations that ran out, unfinished payments and refunds
8. Bestsellers, deals, recently viewed, recommended

## Checkout

1. The cart is in browser storage and holds offer ID and quantity, never prices. Laravel validates it. The browser also sends the total it showed; if it differs, nothing is reserved. "Add to cart" on a card adds the cheapest offer in stock. Quantity changes only in the cart
2. The browser sends one idempotency key per checkout attempt, kept in the tab's storage until the order ends
3. "Continue" in the payment step starts the order; "Proceed to checkout" reserves nothing. One transaction locks the user, then the offers in ID order, creates the order and reserves all keys, or nothing. Keys are taken without `SKIP LOCKED`, because their offer is already locked
4. After the commit, create the payment session (30-minute expiry as a backup) with a provider idempotency key
5. The webhook and the return page call the same function: check with the provider and save `paid` in one transaction, then mark keys `sold` and save `fulfilled` in a second one
6. The order page shows "Reveal key". Each reveal is logged
7. After payment the cart loses only what this order bought, once

**Order statuses**
```
pending -> paid -> fulfilled
pending -> closing -> expired | cancelled | paid
expired | cancelled -> late_payment -> fulfilled | refund_pending
paid -> refund_pending (only if fulfilment is impossible or the amount is wrong)
refund_pending -> refunded
```

**Key statuses:** `available -> reserved -> sold`, and `reserved -> available`

**Releasing keys**
- Reservation lasts 10 minutes for every product
- Triggered when the countdown ends, the buyer cancels, or another buyer needs the key. Also up to 3 overdue or stuck orders are continued after a store, cart or order answer was sent
- Set `closing`, then ask the provider to expire the session outside any database transaction
- Provider confirms expired: release the keys. Provider says complete: check that it is paid and fulfil
- Provider does not answer: keep the keys reserved and retry on the next trigger
- Simulated provider: nothing expires a session from outside, so any visitor's request triggers release. An idle key may stay reserved, but is never sold twice
- Stripe, if added: it expires the session after 30 minutes and its webhook releases the keys
- A declined card releases nothing; the buyer can retry
- Crash before the session ID is saved: repeat the call with the same idempotency key and the same expiry

**Other rules**
- Same cart with an open order: resume it. Different cart: close the old order, then create a new one. If the old order turns out paid or the provider does not answer, stop and show the old order
- Back from the payment page: the reservation stays, with "Continue payment" and "Cancel"
- Price changed or offer sold out: show it, suggest the next offer, require confirmation
- With Stripe: payment methods are chosen in Stripe's dashboard (decision 147), minimum total 0.50 euro
- At most 5 of one offer and 10 keys per order
- Refunds use an idempotency key; unfinished ones retry on webhooks, order page visits and after other visitors' requests
- A late payment first reserves free keys, then sells them in the same transaction. The old keys may belong to someone else

**Region check:** the buyer's country is fixed to Lithuania. Usable is shown in green, not usable in pink with a warning. It depends only on the region: each region contains a list of countries, and Global contains all. Eneba's own lists differ per product without a clear pattern, so we deliberately keep it simpler

## Simulated payment

- A session leaves `open` through one atomic update, so it can never be both paid and expired
- Outcome buttons: pay, decline, pay with a delayed webhook, webhook sent twice, provider unavailable (1 minute). No card fields
- After "Pay, webhook later" the page stays open with "Send webhook" and "Return to order"
- Only the order's owner can complete its session; the order becomes paid only through the payment check
- The signed webhook payload is passed directly to the webhook handler, because Laravel calling its own address on a small instance can block. The web address is tested separately
- `late_payment` is reached only through a deliberate test

## Search

- Normalize: lower case, remove accents, Roman and Arabic numbers ("gta 5" and "GTA V")
- `simple` text configuration
- One score from exact or alias match, prefix, full text and trigram similarity; popularity breaks ties
- One and two letter queries use only exact, alias and prefix matches
- Suggestions in the header: delayed while typing, old requests cancelled
- Same filters, sorting and pagination as the store
- Neon's pooler shares connections: use `SET LOCAL`, never plain `SET`
- Test list of about 50 queries with expected top results

## API

| Area | Endpoints |
|---|---|
| Home | `GET /api/home/layout`, `/banners`, `/shortcuts`, `/recently-viewed`, `/recommended`, `/bestsellers`, `/deals`, `/gift-cards`, `/categories` |
| Store | `GET /api/products`, `/api/filters`, `/api/products/{slug}`, `/api/products/{slug}/offers` |
| Search | `GET /api/search/suggestions`; full results use `/api/products?q=` |
| Views | `POST /api/products/{slug}/views` |
| Cart | `POST /api/cart/validate` |
| Login | `POST /api/register`, `/api/login`, `/api/logout`, `GET /api/user` (email only) |
| Orders | `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{id}` |
| Order actions | `POST /api/orders/{id}/check-payment`, `/open-payment`, `/cancel`, `/keys/{key}/reveal` |
| Payment | `POST /api/payments/{provider}/webhook`; `GET /api/simulated-payments/{session}`, `POST /api/simulated-payments/{session}/complete`, `/webhook` |
| Health | `GET /api/health` (no database call) |

## Security

- Keys encrypted with their own secret (`GAME_KEY_SECRET`); duplicates found by a keyed hash
- Only the owner can see an order or key; others get "not found"
- Key responses use `no-store`; keys never reach logs
- Sanctum cookies: HTTP-only, secure, `SameSite=Lax`
- Vercel adds a secret header to forwarded requests; Laravel trusts visitor addresses only with it. The webhook uses the provider's signature instead
- Every personal address is in the `visitor` group with a session and the request forgery check. Catalogue, search and the cart check have none
- The session ID changes on sign in and register. Sign out deletes the session
- Passwords: bcrypt cost 10, 8 characters to 72 bytes, not the email, not common
- Sign in gives the same answer and takes similar time for a known and an unknown email
- Sign in limits: 5 failed per minute per email and address, 20 per minute per address, 30 failed per hour per email. Register: 10 per hour per address. Attempts are counted before the password is checked, so many at once cannot get through
- Checkout limits: create order 10 per minute and 30 per hour per user; check payment 30, reveal 30 and simulated payment 20 per minute per user; cart check 60 per minute per address. Recording a product view: 60 per minute per address. The webhook has none, its signature is checked first
- Search limits per address: suggestions 30 per 10 seconds and 300 per 10 minutes; full results with a text the same, counted apart. The store without a text is not counted. Found products are kept 10 minutes on the server, searches 5 minutes in the browser
- Webhook signature: time and message hashed with `SIMULATED_PAYMENT_SECRET`, valid for 5 minutes. The message is only a hint, the provider is always asked
- After sign in, redirect only to internal pages
- Browser data: one `['user']` entry, personal data under `['me', ...]`, removed when the user changes, also in other tabs
- Named "Ameba" with its own amoeba SVG logo and a "study project, not affiliated with Eneba" note. Eneba's real name and logo are not used
- The payment page never asks for real card data

## Tests

Done: one test for every database rule, seed data, key encryption, text normalizing, login (sessions, request forgery, limits, return address, browser cache), and 1 to 10 below. Coverage reports on both sides, every untested line has a test or a reason: see [docs/tests.md](docs/tests.md).

Real Postgres, not SQLite. Parallel tests use separate processes with their own connections, all released at the same moment.

1. 50 buyers, one key: exactly one succeeds
2. Two carts with the same offers in opposite order: no deadlock
3. Double click and repeated request: one order
4. Duplicate and out-of-order webhooks: one fulfilment
5. Payment while `closing`
6. Late payment with and without a free key
7. Provider unreachable; crash before the session ID is saved; failed refund
8. Another user's order and key
9. Search query list (66 typed texts)
10. Browser journeys with Playwright (decisions 138 to 140): search with a typo, cart, create an account, pay, reveal, order list, also at phone size; sign out and in; home page blocks and Recently viewed

## Build order

**Thursday**
1. Boilerplate, Docker Compose, design values (done)
2. Database and seed data (done)
3. Login (done)
4. Checkout with the simulated provider and parallel tests, with a small store page (done)

**Friday**
1. Deploy early with the minimal flow
2. Full store page (filters, counts, sorting, pages) and product page (done)
3. Search (done)
4. Homepage blocks (done)

**Sunday (reserve)**
0. Tests first: coverage reports and browser journeys (done)
1. Visual polish, phone layout, error states (done, decision 141)
2. README, chat log, final check of the public address
3. Optional: Stripe test mode last (decision 142), built as Stripe's hosted Checkout next to the simulated provider (done, decision 146); no Redis (decision 143)

**During evaluation:** ping the health endpoint every 10 minutes; show a "server is waking up" message as backup

**Cut first if late:** Redis, Stripe, recommended, banner rotation, reveal log page. **Never cut:** checkout tests, deployment, chat log.

## Submission checklist

- [ ] GitHub repository is accessible
- [ ] Public address works in a private window, payment instructions shown on the site
- [ ] `docs/ai-chat-log.md`: full, checked for secrets and personal data
- [ ] README: how to run, decisions, scope reasons, known limits
- [ ] I can explain every important part of the code

## Other decisions made

- Design reference: eneba.com was studied on 3 December, see `docs/design-reference.md`
- Every decision with its reason is in `docs/decisions.md`. New ones are added in the same step they are made
- Chat log: convert the saved Claude Code transcript to Markdown at the end and check it for personal data
- Payment: simulated first, Stripe only if time is left
