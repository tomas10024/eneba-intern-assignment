# Deployment

Vercel (frontend), Render (Laravel), Neon (Postgres). All free, none asks for a bank card (decision 114).
Sign up to all three with GitHub. Steps marked **you** need your accounts; the rest Claude can do.

```
browser -> Vercel (React files, forwards /api and /sanctum with a secret header) -> Render (Laravel) -> Neon (Postgres)
```

## 1. Push the code (you)

Commit and push `main` to GitHub. Render and Vercel deploy from it, and again after every push.

## 2. Choose the Vercel address (you)

The Vercel project name becomes the address, for example `ameba-shop` -> `ameba-shop.vercel.app`.
Pick a free name now, because Render needs it in step 5.

## 3. Neon (you)

1. New project: name `ameba`, Postgres 17, region **AWS Europe Central 1 (Frankfurt)**, the same as Render.
2. "Connect" -> copy two connection strings:
   - **Pooled** (host contains `-pooler`) -> `DB_URL`
   - **Direct** (connection pooling switched off) -> `DB_DIRECT_URL`

Both start with `postgresql://` and end with `?sslmode=require`. If Laravel cannot connect, remove `&channel_binding=require` from the end.

## 4. Secrets (you)

Run this in PowerShell on your computer. It prints four new random values. Keep them in a password manager, never in the repository.

```powershell
$r = [Security.Cryptography.RandomNumberGenerator]::Create(); function New-Secret { $b = New-Object byte[] 32; $r.GetBytes($b); 'base64:' + [Convert]::ToBase64String($b) }; "APP_KEY=$(New-Secret)"; "GAME_KEY_SECRET=$(New-Secret)"; "SIMULATED_PAYMENT_SECRET=$(New-Secret)"; "ORIGIN_SECRET=$((New-Secret).Substring(7) -replace '[^A-Za-z0-9]', '')"
```

Losing `GAME_KEY_SECRET` makes every stored key unreadable.

## 5. Render (you)

1. New -> **Blueprint** -> choose the repository. Render reads `render.yaml` and creates `ameba-api` on the free plan in Frankfurt.
2. Fill in the values it asks for:

| Value | What |
|---|---|
| `APP_KEY`, `GAME_KEY_SECRET`, `SIMULATED_PAYMENT_SECRET`, `ORIGIN_SECRET` | From step 4 |
| `APP_URL` | `https://<your Vercel name>.vercel.app` |
| `SANCTUM_STATEFUL_DOMAINS` | `<your Vercel name>.vercel.app` (no `https://`) |
| `DB_URL`, `DB_DIRECT_URL` | From step 3 |

3. The first start runs the migrations and fills the empty store (about 15 seconds). Later starts add nothing.
4. Check `https://<render address>/api/health` answers `{"status":"ok"}`, and that `/api/products` answers 403 (only Vercel may call it).
5. Tell Claude the Render address (`https://ameba-api-xxxx.onrender.com`).

## 6. Forwarding address (Claude)

Claude puts the Render address into `frontend/vercel.json` in place of `REPLACE-WITH-RENDER-ADDRESS`. Then you commit and push.

## 7. Vercel (you)

1. Add New -> Project -> import the repository. Project name: the one from step 2.
2. Root Directory: `frontend`. Vercel finds Vite by itself.
3. Environment variable: `ORIGIN_SECRET`, the same value as on Render.
4. Deploy.

## 8. Check (Claude, in a private window)

- The store loads, a cold start shows "The server is waking up" and then the products
- Register, add to cart, pay, reveal a key
- Sign out and in again, the session survives a reload
- `/orders` of a signed-out visitor goes to sign in

## 9. Stripe test mode (you, optional)

Decisions 146 to 149. Until this is done, the checkout offers only the simulated payment. Once both Stripe values are set, buyers can pick "Card, Stripe test mode" next to it. Stripe's test mode needs no bank card and moves no money.

1. Create a Stripe account at https://dashboard.stripe.com/register. Stay in **test mode** (the "Test mode" switch, or a sandbox).
2. **Developers -> API keys:** copy the **Secret key**. It must start with `sk_test_`. Ameba refuses live keys.
3. **Developers -> Webhooks -> Add endpoint** (in newer dashboards: **Add destination**, then **Webhook endpoint**):
   - Address: `https://<your Vercel name>.vercel.app/api/payments/stripe/webhook`. The Vercel address, not Render's: Render answers only requests that came through Vercel (B77).
   - Events: `checkout.session.completed` and `checkout.session.expired`.
   - Then copy the endpoint's **Signing secret** (`whsec_…`).
4. **Settings -> Payments -> Payment methods:** keep only methods where the money arrives at once: cards and wallets (Apple Pay, Google Pay, Link). Switch off bank debits, bank transfers and vouchers. With those the session says "complete" days before the money arrives, and the order would wait with its keys reserved (decision 149).
5. **Render -> ameba-api -> Environment:** add

| Value | What |
|---|---|
| `STRIPE_SECRET_KEY` | From step 2 |
| `STRIPE_WEBHOOK_SECRET` | From step 3 |

   Save. Render starts again with the new values. A `PAYMENT_PROVIDER` value from an earlier version is no longer read and can be deleted.
6. Try it: the checkout now also offers **Card, Stripe test mode**. Pay with `4242 4242 4242 4242`, any future date, any 3 digits, any name. `4000 0000 0000 0002` is a declined card. After paying, Stripe sends you back to the order page, which shows the key.
7. In Stripe, **Developers -> Webhooks -> your endpoint** lists every message and Ameba's answer (204 is right).

To offer only the simulated payment again, delete one of the two values. Orders already started with Stripe then cannot finish, so wait about half an hour after the last one.

## Good to know

- Render sleeps after 15 minutes without visitors and needs about a minute to wake. The page says so.
- Vercel waits up to 120 seconds for Render, so the first request after sleep does not fail.
- Neon sleeps after 5 minutes and wakes in under a second.
- A changed secret takes effect after "Manual Deploy" on Render or "Redeploy" on Vercel.
