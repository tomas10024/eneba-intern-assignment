# Ameba

A study project: the buyer side of a digital game key marketplace in Eneba's style.
Not affiliated with Eneba. No real payments. The plan is in [PLAN.md](PLAN.md), the reasons in [docs/decisions.md](docs/decisions.md), the tables in [docs/database.md](docs/database.md).

**Status:** database, seed data, login, checkout with key delivery, the store page with filters, counts, sorting and pages, the product page, search with typos, suggestions and limits, and the homepage with recently viewed and recommended products.

## Parts

| Folder | Content |
|---|---|
| `frontend/` | Vite, React, TypeScript, React Router, TanStack Query, Tailwind CSS |
| `backend/` | Laravel 13 REST API, Sanctum cookie login, checkout |
| `docker/` | Creates the test databases on first start |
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
3. **Payment:** a simulated provider with its own sessions. No real money, no card fields. Buttons also show what can go wrong.
4. **Webhook or return page:** both run `CheckPayment`, which asks the provider. `RecordPayment` saves the payment, `DeliverOrder` sells the keys or `RefundOrder` gives the money back.
5. **Order page:** "Reveal key" decrypts one key and records it.

The code is in `backend/app/Checkout` (one class per action) and `backend/app/Payments`.

To see a purchase: register with any made-up email, add a product, continue, press a button on the payment page.

## Deployment values

Not deployed yet. Step by step: [docs/deployment.md](docs/deployment.md). Set these in the hosting dashboards, never in the repository.

| Where | Value |
|---|---|
| Vercel | Root folder `frontend`, `ORIGIN_SECRET` |
| `frontend/vercel.json` | Replace `REPLACE-WITH-RENDER-ADDRESS` |
| Render | `APP_KEY`, `APP_URL`, `DB_URL` (pooled), `DB_DIRECT_URL` (direct), `SANCTUM_STATEFUL_DOMAINS` (Vercel address without `https://`), `ORIGIN_SECRET` (same as Vercel), `GAME_KEY_SECRET` (`base64:` and 32 random bytes; losing it makes all keys unreadable), `SIMULATED_PAYMENT_SECRET` (the same form) |
