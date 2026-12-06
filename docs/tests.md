# Tests

Decisions 137 to 140. Every kind of test runs locally and in the GitHub check on every push.

| Kind | Tool | Where | How many |
|---|---|---|---|
| Backend | PHPUnit on real Postgres (`ameba_test`) | `backend/tests` | 421 |
| Frontend | Vitest with jsdom, a fake server that refuses unknown requests | `frontend/src/**/*.test.ts(x)` | 203 |
| Journeys in a browser | Playwright with Chromium | `frontend/e2e` | 4 journeys, the main one also at phone size |

## Run them

```
docker compose exec api php artisan test --coverage
npm run coverage --prefix frontend
npm run e2e:local --prefix frontend
```

`e2e:local` starts `e2e-api`: a second Laravel in Docker on port 8001 with its own database, `ameba_e2e`, emptied and seeded every time. Then Playwright builds the frontend, serves it on port 4173 and runs the journeys. Development data is never touched. The first time, Playwright needs its browser: `npx playwright install chromium` in `frontend`.

A Docker database volume made before 4 December has no `ameba_e2e` yet. Create it once:

```
docker compose exec db psql -U ameba -c "CREATE DATABASE ameba_e2e"
```

The frontend's HTML coverage report is in `frontend/coverage/index.html`.

## Coverage

No minimum is enforced (decision 137). Every line that no test ran got a test, or a reason below.

| Side | Lines | Branches |
|---|---|---|
| Backend | 99.9 % | not measured by pcov |
| Frontend | 100 % | 95.5 % |

**Not tested, on purpose:**

| Line | Why |
|---|---|
| `TextNormalizer.php`, "the intl extension could not create the transliterator" | It happens only if PHP runs without a working intl extension, which the Docker image always installs. Testing it would mean breaking PHP itself |

**Branches:** the frontend report lists 37 branches no test takes. They are the other side of a condition whose line runs, for example "Please wait…" on a button that answered too fast to see it. They are in the report, not handled one by one (B67).

## What measuring found

- **A session test passed by accident.** Laravel's test client sends cookies with JSON requests only when asked (`withCredentials`). The test "a later visit with only the session cookie knows the user" never sent the cookie; the user was known because the session stayed in memory between requests. Now the cookie is sent and the memory is emptied first.
- **A test passed without clicking.** "Try payment again" disappeared when the first payment check answered, so the click hit nothing. The test now waits for that check.
- **A flaky store test.** After going to page 2, the Steam box could still show the previous page's state, so the click switched Steam off. The test now waits for the new state.
- **Three methods nobody called** were removed instead of tested (B66).
- **Stripe** (decision 146) is tested against a small fake Stripe that keeps its sessions in memory (`StripeTest`, B73): opening the page, the same session for a repeated call, signed messages, cancelling, a payment in the last second, refunds, Stripe being down, refused live keys, and the buyer switching between the two methods. No keys or network are needed. The browser journeys pick the simulated payment, because the GitHub check has no Stripe account. The fake accepted a parameter real Stripe refuses (decision 147), so a real test payment is still needed after setup.
- **Rare races** (another tab finishing the same checkout, keys taken between the check and the reservation, two requests closing one order, a payment recorded twice) are tested in one process: the test changes the database just before a chosen query runs (B65). The parallel tests run the same situations in real processes, but coverage cannot see inside them.

## Journeys

| Journey | Desktop | Phone |
|---|---|---|
| Search "eldn ring", open Elden Ring, Buy now, cart, checkout, create an account, pay, reveal the key, find it in Orders as "Complete", cart empty | yes | yes |
| Create an account, sign out, sign in again, Orders is empty | yes | |
| Sign in as the demo buyer with one click, find its finished order; Down and Enter in search suggestions | yes | |
| Home page blocks have content; an opened product appears in "Recently viewed" | yes | |

Each journey makes new accounts, so runs never depend on each other or on order. A failed run in the GitHub check uploads the Playwright report, screenshots, traces and the Laravel log.
