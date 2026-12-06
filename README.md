# Ameba

A study project: the buyer side of a digital game key marketplace in Eneba's style.
Not affiliated with Eneba. No real payments. The plan is in [PLAN.md](PLAN.md), the reasons in [docs/decisions.md](docs/decisions.md), the tables in [docs/database.md](docs/database.md), the checkout in [docs/checkout-flow.md](docs/checkout-flow.md).

## Try it

**https://eneba-intern-assignment-seven.vercel.app**

**Demo account:** on the sign-in page press **Sign in as demo buyer**, or type `demo@example.com` and `ameba-demo-2026`. It already has one finished order with a revealed key. Everyone shares it, so an open checkout of yours can be replaced by another reviewer's. To be sure, create your own account.

1. Search for a game, even with a typo ("eldn ring"), or browse the store. Down, Up and Enter work in the suggestions.
2. Open a product, press **Buy now**, then **Proceed to checkout**.
3. Create an account with any made-up email. No email is ever sent.
4. On the simulated payment page press **Pay**. No card is asked for and no money moves. The other buttons show what can go wrong: a declined card, a webhook that comes late or twice. If the checkout also offers **Card, Stripe test mode** and you pick it, you pay on Stripe's page with the test card `4242 4242 4242 4242`, any future date and any 3 digits. No money moves there either.
5. On the order page press **Reveal key**. The key is fake.

The server sleeps on the free plan. If it was not used for 15 minutes, the first request takes about a minute and the page says "The server is waking up".

**Status:** everything in the plan is built: login, store with filters, counts, sorting and pages, product page with several sellers, search with typos, suggestions and limits, homepage blocks with recently viewed and recommended products, checkout with reserved keys, simulated payment and Stripe test mode, delivery and refunds, order history. Tests: [docs/tests.md](docs/tests.md).

## Parts

| Folder | Content |
|---|---|
| `frontend/` | Vite, React, TypeScript, React Router, TanStack Query, Tailwind CSS |
| `backend/` | Laravel 13 REST API, Sanctum cookie login, checkout |
| `docker/` | Creates the test databases on first start |
| `scripts/chat_log.py` | Makes `docs/ai-chat-log.md` from the saved AI transcript |
| `compose.yaml` | Laravel and Postgres 17 for local work |
| `render.yaml`, `frontend/vercel.json` | Deployment settings |

## Run it

Needs Docker and Node 24. PHP is not needed on your computer.

```
docker compose up -d --build
npm ci --prefix frontend
npm run dev --prefix frontend
```

Open http://localhost:5173. The first start also installs PHP packages, creates `backend/.env` with its secrets and runs migrations.

Fill the store (80 games, 300 products, 1,200 offers, 10,000 fake keys):

```
docker compose exec api php artisan db:seed
```

Start over with an empty and refilled database: `docker compose exec api php artisan migrate:fresh --seed`
Postgres is on port 5434 (database, user and password: `ameba`, local only).

## Check it

```
docker compose exec api php artisan test --coverage
docker compose exec api vendor/bin/pint --test
npm run lint --prefix frontend
npm run coverage --prefix frontend
npm run build --prefix frontend
npm run e2e:local --prefix frontend
```

Backend tests use real Postgres (`ameba_test`) and refuse to run on any other database. `e2e:local` runs the browser journeys against a second Laravel with its own database (`ameba_e2e`). What is tested and what is not: [docs/tests.md](docs/tests.md).

## How a request travels

1. The browser calls `/api/...` on the same address as the page.
2. Vite (locally) or Vercel (production) forwards it to Laravel. Because the browser sees one address, login cookies work.
3. In production Vercel adds a secret header. Laravel refuses requests without it and trusts the visitor's address only with it.
4. The health address and payment webhooks are exempt. Webhooks check their own signature.

## How a purchase travels

1. **Cart:** only offer IDs and quantities in the browser. Prices and stock always come from Laravel.
2. **Continue:** `StartOrder` locks the user and the offers, checks the shown total, creates the order and reserves all keys, or does nothing.
3. **Payment:** a simulated provider with its own sessions (no real money, no card fields; buttons also show what can go wrong), or Stripe's hosted Checkout page in test mode. The buyer picks one at checkout; Stripe is offered once its keys are set (decisions 146 and 148).
4. **Webhook or return page:** both run `CheckPayment`, which asks the provider. `RecordPayment` saves the payment, `DeliverOrder` sells the keys or `RefundOrder` gives the money back.
5. **Order page:** "Reveal key" decrypts one key and records it.

Every status an order can have, and what moves it:

```mermaid
stateDiagram-v2
    direction LR
    [*] --> pending: Continue, keys reserved
    pending --> paid: paid in time
    pending --> closing: time ran out, cart replaced or Cancel
    closing --> paid: paid at the last second
    closing --> expired: keys released
    closing --> cancelled: keys released
    expired --> late_payment: money came late
    cancelled --> late_payment: money came late
    paid --> fulfilled: keys sold
    paid --> refund_pending: wrong amount or no keys
    late_payment --> fulfilled: free keys found
    late_payment --> refund_pending: no free keys
    refund_pending --> refunded
    fulfilled --> [*]
    refunded --> [*]
```

The whole flow in diagrams, with the step-by-step start of an order, how unfinished orders get finished without a background worker, and the locking order: [docs/checkout-flow.md](docs/checkout-flow.md). The code is in `backend/app/Checkout` (one class per action) and `backend/app/Payments`.

## Scope

Two parts are deep, the rest is normal or simple, because two days allow one or two things done really well (decision 1 and [PLAN.md](PLAN.md#scope)):

- **Deep: checkout.** No key is ever sold twice, a repeated click makes one order, a payment that arrives late or twice is handled, a paid order that cannot be delivered is refunded. Proven with parallel tests in real processes.
- **Deep: search.** Typos, short names, prefixes and suggestions, checked against 66 texts people type.
- **Normal:** store, product page, homepage blocks, login, order history.
- **Simple or left out:** sellers, offers and keys are seed data, no seller dashboard or admin, no reviews or wishlist, euro only, no email.

## Known limits

- **No real money.** Payments are simulated, or go through Stripe in test mode, which takes only test cards. Live Stripe keys are refused (B76).
- **The server sleeps** on Render's free plan, so the first request after 15 minutes takes about a minute.
- **No email:** no password reset and no email check. A forgotten password cannot be recovered (the sign-up page says so).
- **One country:** the buyer is always in Lithuania, so "works in your country" means Lithuania (decision 48).
- **Made-up data:** games are real titles, but sellers, prices, keys, system requirements and languages are invented (decision 127). Covers are drawn symbols and scenes, not game art (decisions 16 and 152).
- **Browser tests** run in Chromium only, at desktop and phone size (B63).

## Deployment

Frontend on Vercel (https://eneba-intern-assignment-seven.vercel.app), Laravel on Render (`ameba-api.onrender.com`, Frankfurt), Postgres on Neon (Frankfurt). Every push to `main` deploys both. Step by step: [docs/deployment.md](docs/deployment.md). Set these in the hosting dashboards, never in the repository.

| Where | Value |
|---|---|
| Vercel | Root folder `frontend`, `ORIGIN_SECRET` |
| `frontend/vercel.json` | Replace `REPLACE-WITH-RENDER-ADDRESS` |
| Render | `APP_KEY`, `APP_URL`, `DB_URL` (pooled), `DB_DIRECT_URL` (direct), `SANCTUM_STATEFUL_DOMAINS` (Vercel address without `https://`), `ORIGIN_SECRET` (same as Vercel), `GAME_KEY_SECRET` (`base64:` and 32 random bytes; losing it makes all keys unreadable), `SIMULATED_PAYMENT_SECRET` (the same form). For Stripe: `STRIPE_SECRET_KEY` (`sk_test_…`), `STRIPE_WEBHOOK_SECRET` (`whsec_…`) |
