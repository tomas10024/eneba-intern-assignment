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
| Explain the code and justify the scope | README and this file |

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
1. Sellers and keys come from seed data; no seller dashboard or admin
2. No reviews, wishlists or multiple currencies (euro only)
3. No email, so no password reset or email verification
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

- `users`, `sessions`
- `games`, `genres`, `game_genre`, `game_aliases`
- `platforms`, `regions`, `products`
- `sellers`, `offers` (one per seller and product, price in cents, optional old price for deals)
- `game_keys`: `offer_id`, `encrypted_code`, `code_hash` (unique), `status`, `order_item_id`, `reserved_until`
- `orders`: random public ID, `user_id`, `status`, `idempotency_key`, `total_cents`, `reserved_until`, payment provider, payment session ID and expiry, `close_reason`, refund ID
- `order_items`: `offer_id`, `quantity`, copied title and price
- `payment_events`: unique event ID per provider
- `simulated_payment_sessions`: `open`, `complete` or `expired`, amount, order ID
- `key_reveals`: who revealed which key and when
- `banners`, `home_blocks`, `product_views`

**Database rules**
- A key has at most one order item. A sold key must have one
- At most one open (`pending` or `closing`) order per user, through a partial unique index
- Unique `idempotency_key` per user

## Checkout

1. The cart is in browser storage and holds offer ID and quantity, never prices. Laravel validates it
2. The browser sends one idempotency key per checkout attempt
3. One transaction creates the order and reserves all keys, or nothing. Offers are locked in ID order, and keys use `FOR UPDATE SKIP LOCKED`
4. After the commit, create the payment session (30-minute expiry as a backup) with a provider idempotency key
5. The webhook and the return page call the same function: check with the provider, save `paid`, mark keys `sold`, save `fulfilled`
6. The order page shows "Reveal key". Each reveal is logged
7. The cart is cleared only after payment

**Order statuses**
```
pending -> paid -> fulfilled
pending -> closing -> expired | cancelled | paid
expired | cancelled -> late_payment -> fulfilled | refund_pending
paid -> refund_pending (only if fulfilment is impossible)
refund_pending -> refunded
```

**Key statuses:** `available -> reserved -> sold`, and `reserved -> available`

**Releasing keys**
- Reservation lasts 10 minutes for every product
- Triggered when the countdown ends, the buyer cancels, or another buyer needs the key
- Set `closing`, then ask the provider to expire the session outside any database transaction
- Provider confirms expired: release the keys. Provider says complete: check that it is paid and fulfil
- Provider does not answer: keep the keys reserved and retry on the next trigger
- Simulated provider: nothing expires a session from outside, so the next order page visit or the next buyer also triggers release. An idle key may stay reserved, but is never sold twice
- Stripe, if added: it expires the session after 30 minutes and its webhook releases the keys
- A declined card releases nothing; the buyer can retry
- Crash before the session ID is saved: repeat the call with the same idempotency key and the same expiry

**Other rules**
- Same cart with an open order: resume it. Different cart: close the old order, then create a new one
- Back from the payment page: the reservation stays, with "Continue payment" and "Cancel"
- Price changed or offer sold out: show it, suggest the next offer, require confirmation
- With Stripe: cards only, minimum total 0.50 euro
- At most 5 of one offer and 10 keys per order
- Refunds use an idempotency key; unfinished ones retry on webhooks and order page visits

## Simulated payment

- A session leaves `open` through one atomic update, so it can never be both paid and expired
- Outcome buttons: pay, decline, pay with a delayed webhook, webhook sent twice, provider unavailable. No card fields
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
| Home | `GET /api/home/layout`, `/banners`, `/categories`, `/bestsellers`, `/deals`, `/recently-viewed`, `/recommended` |
| Store | `GET /api/products`, `/api/filters`, `/api/products/{slug}`, `/api/products/{slug}/offers` |
| Search | `GET /api/search/suggestions`; full results use `/api/products?q=` |
| Views | `POST /api/products/{slug}/views` |
| Cart | `POST /api/cart/validate` |
| Login | `POST /api/register`, `/api/login`, `/api/logout`, `GET /api/user` |
| Orders | `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{id}` |
| Order actions | `POST /api/orders/{id}/check-payment`, `/cancel`, `/keys/{key}/reveal` |
| Payment | `POST /api/payments/{provider}/webhook`; `GET /api/simulated-payments/{session}`, `POST /api/simulated-payments/{session}/complete` |
| Health | `GET /api/health` (no database call) |

## Security

- Keys encrypted with their own secret; duplicates found by a keyed hash
- Only the owner can see an order or key; others get "not found"
- Key responses use `no-store`; keys never reach logs
- Sanctum cookies: HTTP-only, secure, `SameSite=Lax`
- Vercel adds a secret header to forwarded requests; Laravel trusts visitor addresses only with it. The webhook uses the provider's signature instead
- Rate limits: login, register, search, checkout, reveal, payment check
- After sign-in, redirect only to internal pages
- Named "Ameba" with its own amoeba SVG logo and a "study project, not affiliated with Eneba" note. Eneba's real name and logo are not used
- The payment page never asks for real card data

## Tests

Real Postgres with separate parallel connections, not SQLite.

1. 50 buyers, one key: exactly one succeeds
2. Two carts with the same offers in opposite order: no deadlock
3. Double click and repeated request: one order
4. Duplicate and out-of-order webhooks: one fulfilment
5. Payment while `closing`
6. Late payment with and without a free key
7. Provider unreachable; crash before the session ID is saved; failed refund
8. Another user's order and key
9. Search query list
10. One browser test: search, cart, sign in, pay, reveal

## Build order

**Thursday**
1. Boilerplate, Docker Compose, design values
2. Database and seed data
3. Login
4. Checkout with the simulated provider and parallel tests

**Friday**
1. Deploy early with the minimal flow
2. Store and product page
3. Search
4. Homepage blocks

**Sunday (reserve)**
1. Visual polish, phone layout, error states
2. README, chat log, final check of the public address
3. Optional: Stripe test mode, then Redis

**During evaluation:** ping the health endpoint every 10 minutes; show a "server is waking up" message as backup

**Cut first if late:** Redis, Stripe, recommended, banner rotation, reveal log page. **Never cut:** checkout tests, deployment, chat log.

## Submission checklist

- [ ] GitHub repository is accessible
- [ ] Public address works in a private window, payment instructions shown on the site
- [ ] `docs/ai-chat-log.md`: full, checked for secrets and personal data
- [ ] README: how to run, decisions, scope reasons, known limits
- [ ] I can explain every important part of the code

## Other decisions made

- Design reference: study eneba.com in the browser, then record colours, fonts, spacing and components
- Chat log: convert the saved Claude Code transcript to Markdown at the end and check it for personal data
- Payment: simulated first, Stripe only if time is left
