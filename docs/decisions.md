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
| 40 | Locking order: order, offers, keys, products, each by ID. No provider call while holding a lock. Extended by 99 and 101 | Prevents deadlocks | |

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

## Checkout

Decided before building it. The owner took the first option for each.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 99 | Offers are locked in ID order, then keys are taken without `SKIP LOCKED` | Exact, and the price cannot change meanwhile. With `SKIP LOCKED` alone a buyer saw 0 keys while another purchase was being undone. Offers sorted by ID: 0 deadlocks, opposite order: 24 | Only `SKIP LOCKED`, or both |
| 100 | Up to 3 overdue or stuck orders are continued after a store, cart or order answer is sent | A last key with an ended reservation looked sold out, so nobody tried to buy it and it was never released. Also repairs stuck payments and refunds | Outside timer, counting overdue keys as free |
| 101 | The user's row is locked first when an order starts | Two checkouts of one person run one after another. The unique index stays as a backup | Only the unique index |
| 102 | Two transactions: first "paid", then keys and "fulfilled" | The payment stays recorded even if delivery fails | One transaction |
| 103 | The browser sends the total it showed. If it differs, nothing is reserved and the buyer confirms the new one | The cart holds no prices, so the server could not notice a change | Price per line, or only showing it |
| 104 | "Pay, webhook later" keeps the payment page open with "Send webhook" and "Return to order" | Shows both paths, repeatable, no timer. Answers Q2 | Sent after 30 seconds, or Laravel waiting 10 seconds |
| 105 | If the old order turns out paid, or the provider does not answer, the new checkout stops and shows the old order | Nobody pays twice by mistake | Continuing with the new order |
| 106 | One small class per action and one list of allowed status changes | Easy to explain and test | State package, triggers for every change |
| 107 | The order page checks on return, a few more times with growing pauses, then shows "Check again" | Does not waste the free server | Constant polling, live connection |
| 108 | After payment the cart loses only what this order bought, once | Clearing everything deletes games added meanwhile | Clearing everything |
| 109 | The idempotency key stays in the tab's storage until the order ends | Survives reload and a lost answer | Only in memory |
| 110 | A revealed key is kept only on the open page, never in the shared cache | Gone after leaving or signing out | Cached |
| 111 | A database trigger: a sold key can never change | Even a mistake in the code cannot sell it again | Code and tests only |
| 112 | The first store page is small but real: cheapest offers and "Add to cart", no filters | Deploys early and grows into the full page | Backend only, temporary test page |
| 113 | Limits: create order 10 per minute and 30 per hour per user, check payment 30, reveal 30 and simulated payment 20 per minute per user, cart check 60 per minute per address. Webhook has none, its signature is checked first | Against holding keys for free and guessing | |

## Deployment

| # | Decision | Why | Instead of |
|---|---|---|---|
| 114 | Vercel, Render and Neon stay (decision 11 checked again on 4 December 2026) | Settings are already written, the page from Vercel can say "server is waking up" while Render starts, and none of them asks for a bank card | Render only (blank page for a minute), Render static site (no secret header), Koyeb, Fly.io and Northflank (card), Supabase (paused after a week), Render Postgres (deleted after 30 days) |

## Store page

Decided on 4 December 2026. The owner took the first option for each.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 115 | Filter groups: platform, region, genre, type (game, add-on, gift card) and price | Eneba has a type filter, and the type is already stored on every game | Also "Works in Lithuania" (the region filter covers most of it), only the first four |
| 116 | Each filter group is counted with every other filter except its own | Like Eneba: with Steam chosen, GOG still shows what a click adds, and no choice leads to 0 results | Counting with all filters (other platforms show 0), no counts |
| 117 | Numbered pages and the number of results, page in the address | Like Eneba, and a link can be shared | Previous and next, "Load more" |
| 118 | Sorting: most popular, price low to high and high to low, newest and oldest release, name A to Z and Z to A | Eneba's seven | Popularity and price only |
| 119 | Price filter: "From" and "To" in euros, applied with Enter or when leaving the field | Works for any price, like Eneba | Fixed ranges with counts |
| 120 | Store address `/store?platform=steam&platform=gog&genre=rpg&price_from=5&sort=price_asc&page=2`. Options of one group are joined with "or", groups with "and" | Readable and shareable | |
| 121 | Product address `/products/{slug}` | Eneba's `/{slug}` could clash with `/cart` and `/orders` | Eneba's address |
| 122 | Sold out products are hidden from the store. Their product page still opens and says "Sold out" | The store shows only what can be bought, old links still work | Shown at the end |
| 123 | On an offer row "Add to cart" adds that seller's offer, "Buy now" adds it and opens the cart | The buyer gets the seller they chose | |
| 124 | On a phone filters and sorting are in a "Sort and filter" drawer | Eneba's phone layout | |
| 125 | Search text `q` joins the store in the search step | Search is its own deep feature | Now |
| 126 | Offers as on Eneba: the featured offer is the cheapest one of a verified seller ("Verified by Ameba"), the second recommended one is from the best rated seller, then "N other offers" cheapest first, 3 shown and "Load more offers". Seller ratings go from 0 to 10 with two decimals, like "9.87 Superb". The card keeps the cheapest price | The same logic and look as Eneba. "Verified" is invented seed data | Ratings 0 to 5 shown as stars, cheapest offer first without recommended ones (Q4) |
| 127 | The product page has every part of Eneba's page, in its order. Missing details (system requirements, languages, publisher, game rating) are invented in the seed data and do not have to be correct | As close to Eneba's look as possible. Wishlist, reviews, Trustpilot and cashback stay out (decision 2) | Only the parts our data could fill, the same without "Gamers also viewed" (Q5) |

## Search page

Decided on 4 December 2026.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 128 | Suggestions as on Eneba: a dark layer with up to 5 text suggestions (game titles, so typos come back corrected), then up to **6** products with cover, title and price, then "Show all N results". Sent 250 ms after typing stops, older requests cancelled | Eneba's look. The owner chose 6 products instead of 4 | Only products, no suggestions |
| 129 | A "Relevance" sort, the default while there is search text. The other seven stay | The best match first, not the most popular weak match | Most popular |
| 130 | Nothing found: "Nothing was found for 'x'" and a button that shows the most popular products | The visitor has a way on, and the extra query runs only when asked | Popular products at once, only the message |
| 131 | Suggestions start at 2 letters. On a phone an icon opens the search box. The results page says "Results for 'x'" and the box keeps the text. The box is in the header on every page | Eneba's behaviour | |
| 132 | Search limits and caching in layers. Browser: suggestions and results are kept for 5 minutes. Server: the matching products of each search text are kept for 10 minutes in files on the server, not in Postgres; prices and stock are still read live. Limit per address, suggestions and results counted apart: 30 per 10 seconds and 300 per 10 minutes. When the suggestion limit is hit, the box says "Press Enter to see results" | 60 a minute was too easy to hit, above all for several people behind one address. Two built-in windows behave almost like a sliding window. A server cache does not stop a script with new texts, the limit does | A true sliding window of our own (120 a minute), one limit of 300 a minute (Q6) |

## Home page

Decided on 4 December 2026, after looking at eneba.com.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 133 | Blocks in Eneba's order: banner strip, shortcut icons (product types and platforms), Recently viewed (5 cards, only when there are views), Recommended for you, Top games, Best deals, Best selling gift cards, then Categories (genre tiles with product counts and "Load more"). Rows hold up to 15 cards in a slider: 5 show, side arrows appear on hover, then "Show all" | Eneba's order and look, with every block of the plan. The owner saw Recently viewed above Recommended and 15 cards per row on Eneba | Only the 6 planned blocks, Eneba's blocks including "Upcoming games" (needs pre-orders) |
| 134 | A guest is a random ID made by the browser, kept in its storage and sent in a header. Views are saved on the server. Signing in moves the guest's views to the account, keeping the newer time when both exist | Fits the `product_views` table and the rule in database.md. Guests still get no session or cookie | One list per browser never linked to the account, views kept only in the browser |
| 135 | Banners in a strip like Eneba: one large with the next ones peeking in, arrows and swipe, no automatic movement | Eneba's look, and nothing moves on its own | Turning every 5 seconds with a pause button, one banner at a time with dots |
| 136 | A store sort "Biggest discount". "Show all" under Best deals opens the store with it | The link shows exactly the deals | An "On sale" filter, no "Show all" for deals |

## Tests

Decided on 4 December 2026. The owner: "tests first, they are the most important".

| # | Decision | Why | Instead of |
|---|---|---|---|
| 137 | Coverage reports on both sides, without a minimum: pcov for the backend, Vitest's v8 coverage for the frontend. Every line no test runs gets a test, or a written reason why not | Shows exactly what is untested. A minimum percentage invites tests written for the number | A minimum the GitHub check enforces, no reports and a review by hand |
| 138 | Browser tests with Playwright | Runs Chromium, Firefox and WebKit and phone sizes, waits on its own, and is fast in the GitHub check | Cypress, Laravel Dusk |
| 139 | Browser tests run locally against Docker Compose and in the GitHub check on every push. The check starts Postgres, Laravel and the built frontend with a small seeded store | A broken journey is caught before it reaches the public site | Only locally, against the public site |
| 140 | Journeys: the main journey (search with a typo, open the product, add to the cart, register, pay, reveal the key, see it in order history), short ones (sign out and back in, the home page blocks load), and the main journey again at phone size | Covers what a buyer does most, on both screen sizes. Pages and rules are already tested one by one | Only the main journey, every page |

## Sunday reserve

Decided on 4 December 2026, after a walk through every page on desktop and phone, also with the server stopped.

| # | Decision | Why | Instead of |
|---|---|---|---|
| 141 | Three polish fixes: not-found pages say what happened and link to the store and home page; an old price is shown only with a discount of at least 1%, never "-0%"; the store shows one error box for products and filters | Each was a dead end or looked broken | Also a fixed price and "Buy now" bar at the bottom of the phone product page, like Eneba |
| 142 | Stripe test mode is kept for last, and decided then | Everything else is finished first | Now, or never |
| 143 | No Redis. The cache and limits stay in the database and files | Nothing new to run or pay for, and fast enough for this traffic | Redis on Render and in Docker Compose |
| 144 | The chat log holds every message from the owner and from the AI in full, and each tool call as one line. Tool outputs are left out | The whole conversation at a readable size | Messages only, everything with outputs (tens of MB) |
| 145 | Removed from the chat log: the owner's email, the Windows user name in paths, and pictures (marked "[image]"). Secrets are removed and a scan checks for them | Personal data does not belong in a public repository | |
| 146 | Stripe hosted Checkout in test mode, next to the simulated provider, chosen by a setting. The buyer pays on Stripe's own page with Stripe's test cards. The owner creates the Stripe account and puts its test keys into Render | A real payment provider with little frontend work; the provider interface already fits | Skipping Stripe, Stripe's card form inside our checkout page |
| 147 | Payment methods for Stripe are chosen in Stripe's dashboard, not in the code (`payment_method_types` removed) | Real Stripe refused the parameter (`invalid_request_error`), found by the owner in the first real test. The fake Stripe in the tests accepted it | Keeping a card-only list in the code |
| 148 | The buyer picks the payment method at checkout: "Simulated payment" always, "Card, Stripe test mode" only when both Stripe keys are set. The `PAYMENT_PROVIDER` setting is removed (replaces that part of 146) | Reviewers can try both, the simulated page keeps its buttons that fail on demand, and nothing needs switching in Render | The setting choosing what is ticked first |
| 149 | In Stripe's dashboard only instant methods are switched on (cards and wallets). Methods where the money comes days later are off | Such a session says "complete" before the money arrives; the code keeps the keys reserved until Stripe says paid, so the order would wait for days | Handling "money arrived later" and "failed later" messages with new order states |
| 150 | A shared demo buyer: a "Sign in as demo buyer" button on the sign-in page, and its email and password in the README. The seeders give it one finished order with a revealed key. Replaces B7 | Reviewers get in with one click and see order history at once. The account holds only fake keys | A fresh throwaway account per click, only the password written down |
| 151 | Search suggestions work with the keyboard: Down and Up move a highlight through the text suggestions and the products while the cursor stays in the search box, Enter opens the highlighted one or searches the typed text, Escape closes. The screen reader pattern for this (combobox). Replaces B49 | The owner found arrows and Enter not working. It is how Eneba and most search boxes behave | Arrows moving the real focus into the list |
| 152 | Covers are drawn in SVG: each game gets a motif chosen by hand from a set of drawn symbols, on its colour, with a background that fits its genre. Replaces B23, keeps decision 16 (no publishers' artwork) | The cover now says something about the game, without rights problems or image files | Genre scenes only, one drawing per game |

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
| B7 | **Replaced by 150.** No ready-made buyer account | A known password on a public address is a risk, and registering is quick | Demo account |
| B8 | Popularity is lower in regions outside Europe | Bestsellers should be usable by a Lithuanian buyer | Same everywhere |
| B9 | Sign in attempts are counted before the password is checked, a correct one is taken back | 20 wrong passwords sent at once: 5 were checked, 15 refused. Counting afterwards lets all 20 through | Laravel's own limit on failures |
| B10 | An IPv6 `/64` counts as one address, and limit keys are hashed | One home has a whole `/64`. Emails are not readable in the cache table | Whole IPv6 address, plain keys |
| B11 | Personal addresses are in a `visitor` middleware group, and register, sign in and sign out answer 403 without a session | Requests from an unknown origin caused error 500 | `statefulApi()` on every address |
| B12 | Signing in or out is told to other tabs with BroadcastChannel | A signed-out tab must not keep showing personal data | Only refetching on focus |
| B13 | An answer to an earlier request is cancelled before sign in and sign out | It carries the old session cookie and would sign the visitor out again | |
| B14 | `RequireUser` keeps the page when a background refresh fails | A short network problem must not hide the orders page | Error page |
| B15 | The common password list is a small file in the repository | No outside service, enough with the limits | Full leaked password list |
| B16 | Sign in pages say "Hello, player!" and "Please do not use a password from another site" | Eneba's layout with own text, and honest about being a study project | Eneba's text |
| B17 | `POST /orders/{id}/open-payment` | If the provider was silent at "Continue", the order has no payment page yet. "Continue payment" asks again | Starting a new order |
| B18 | Waiting for a lock ends after 5 seconds with "busy" | One stuck request must not block the few threads of the free server | Waiting without end |
| B19 | The cart check needs no session and no token | It changes nothing. Asking for a token would create a guest session for every visitor | Same as the other POST requests |
| B20 | The webhook message is only a hint, the provider is always asked | A wrong or old message can never mark an order paid | Trusting the message |
| B21 | Waiting orders are remembered in the browser's storage, and each is taken out of the cart once | The cart is right also after closing the tab or paying in another one | Only on the order page |
| B22 | An idempotency key whose order ended elsewhere is replaced once | Otherwise the next purchase would open the old order | Error message |
| B23 | **Replaced by 152.** Covers are drawn with CSS. Small ones have no title | No publishers' artwork, nothing to load. The title is next to it | Image files |
| B24 | The only payment method is chosen already | One click less. Before, "Continue" was grey without saying why | Buyer chooses from a list of one |
| B25 | The index on `reserved_until` became one on `updated_at` of all unfinished orders | Continuing orders also needs stuck payments and refunds, in the order they were last tried | Two indexes |
| B26 | An order that was just worked on is left alone for 30 seconds | A silent provider is not asked by every visitor | Trying every time |
| B27 | Parallel tests start separate processes, which wait for one lock and then run together | Inside one test transaction nothing is really parallel | Running one after another |
| B28 | "This was not found." for every missing address | Laravel's own text names the class | Laravel's text |
| B29 | Checkout code was broken on purpose in 36 ways, one at a time | Shows that the tests really check it. 33 are noticed. The other 3 are second safeguards behind another check: the count when reserving, the status when releasing, the order status when revealing. Four gaps were found and got a test, one of them: a key asked for through another paid order | Trusting green tests |
| B30 | Render fills an empty database when it starts | Render's free plan has no console, and seeding from another computer would need the production key secret there. A filled database adds nothing (B5) and costs one query | Seeding from the own computer |
| B31 | `package.json` asks for Node 24 | Vercel then builds with the same Node as locally | Vercel's default |
| B32 | Invented product details come from one class, `ProductDetails`, used by the seeders and by the migration that added the columns. The values follow from the game's name, so every run gives the same ones | The public store already had data, and an empty database must get the same details | A separate command to run on Render, which has no console |
| B33 | Languages, "works on" and activation steps are text lists on their row. System requirements are one JSON value per game | They are only shown, never filtered | Separate tables |
| B34 | Repeated names like `platform=steam&platform=gog` are read from the raw address | PHP keeps only the last one | `platform[]=steam`, commas |
| B35 | Filter groups in Eneba's order and names: Price range (EUR), Product type, Platforms, Genres, Regions. 8 options, then "N more". Options with 0 products are hidden unless chosen | Same look as Eneba, and no click leads to nothing | Our order |
| B36 | Rating words: from 9.7 "Superb", from 9 "Excellent", from 8 "Very good", from 7 "Good", below "Fair" | Matches Eneba's examples (9.60 Excellent, 9.76 Superb) | Numbers only |
| B37 | Without a verified seller in stock, the cheapest offer is featured. Equal ratings go to more reviews, then the cheaper offer | The box at the top always has an offer when one can be bought | Empty box |
| B38 | "Gamers also viewed" shows popular products of other games with a shared genre, gift cards show other gift cards | Real view history comes with the home page | Empty until then |
| B39 | The fourth fact says "Refund if not delivered", not Eneba's "Instant refunds" | We refund only when a key cannot be delivered (scope 5), so Eneba's promise would be untrue | Copying it |
| B40 | Search score: whole title 1000, whole alias 900, title or alias starts with the text 300, every word in the product's search text 200 (plus up to 100 for a closer match), a typo or the title inside a longer text up to 150, how much of the title the text covers up to 100. Typos count from 3 letters at similarity 0.5 | Tuned against a list of 66 typed texts (`TypedTextsTest`): "elden" puts Elden Ring above its DLC, "elden ring steam" puts the Steam key first, "cyberpnk" and "hollow knigth" find the game | Postgres' own ranking only |
| B41 | The genre "Role-playing" is called "RPG", also in the search text | Eneba's name, and people type "rpg" | Adding "rpg" as an alias of every game |
| B42 | Text suggestions are the titles of games that can be bought, in the order of their best product | Every suggestion leads to results, and typos come back corrected | Product titles |
| B43 | The search text is not a filter group: every filter count follows it. "Clear all" keeps the text | The counts say what can be found for that text | Clearing the text too |
| B44 | While searching, "Most popular" stays in the address as `sort=popular` | Without it the store would fall back to "Relevance" | |
| B45 | Suggestions are asked for in lower case with single spaces, so "Elden  Ring" and "elden ring" share one request and one browser cache entry | Fewer requests counted against the limit | One request per spelling |
| B46 | A search text over 100 characters is refused, and the box takes at most 100 | Longer texts are not titles, and they cost more to compare | Cutting it silently |
| B47 | Our own text when the search limit is reached: "Too many searches. Please wait a few seconds and try again." | Laravel's text "Too Many Attempts." does not say what to do | Laravel's text |
| B48 | "Show popular products" shows the 8 most popular products | Enough to give a way on without a second page | A full page of 24 |
| B49 | **Replaced by 151.** Escape, Tab out of the box, or a click on the dark layer closes the suggestions. The arrow keys do not move through them; Tab does | Simple and works with every screen reader | A full list box with arrow keys |
| B50 | Home rows show one product per game: its most sold one, and in Best deals its biggest discount | Otherwise one game fills a row with its regions and platforms | Every product |
| B51 | Best deals shows only keys that work in the buyer's country | The deepest discounts were mostly Turkey and Latin America keys a Lithuanian buyer cannot use | Every region |
| B52 | Recommended: games sharing the most genres with the last 10 viewed games, the most sold first, viewed games left out, then Top games to fill the row | Explainable, and the row is never empty (decision 51) | Same platform, or bestsellers only |
| B53 | Each visitor keeps their newest 20 views. Products that cannot be bought now are left out of Recently viewed | The row shows 5 and recommendations use 10, so the table cannot grow without end | Keeping every view |
| B54 | Recording a view needs no forgery token, and is limited to 60 per minute per address | A guest has no session to get a token from. Signed-in visitors' cookies are not sent from other sites (SameSite=Lax), and a forged view changes nothing of value | A token, which would create a session for every guest |
| B55 | The guest ID is sent with every request in one header | Simplest, and it carries nothing personal | Only on the requests that need it |
| B56 | Every home block has its own row with an optional "Show all" address that must stay inside Ameba. Each type appears once (rule U5). A switched off block answers "not found" | The links come from the database like the titles, and an old page cannot show a switched off block | Links in the frontend |
| B57 | Own icons: a gamepad for games and consoles, a puzzle piece for DLC, a gift for gift cards, a screen for computer stores, one tag for every genre | No store logos (decision 82) | Logos |
| B58 | On a phone, rows show their first 5 cards one under another; banners and shortcuts swipe | Eneba's phone layout (design reference) | 15 cards one under another |
| B59 | Product card titles are a lower heading inside titled sections, also in "Gamers also viewed" | A correct outline for screen readers. Before, card titles had the same level as the section title | |
| B60 | A migration replaced the home blocks of the public database. An empty database gets them from the seeders, both from the same list | The public store already had the old 6 blocks | Changing them by hand on Neon |
| B61 | Browser tests use the normal seed: 300 products and 10,000 keys, ready in about 2 seconds | It is already small, and the journeys see the same store as a visitor | A second, smaller seed to keep up to date |
| B62 | Locally, browser tests use their own Laravel in Docker (`e2e-api`, port 8001) and database (`ameba_e2e`), recreated and seeded at every run. In the GitHub check Laravel runs with `php artisan serve` | Runs never change development data, and limits such as 10 new accounts per hour per address start empty | The development database |
| B63 | Browser tests run in Chromium only, at desktop size and at a Pixel 7 phone size | One browser download (about 125 MB); the layout differences that matter are between screen sizes | Also Firefox and WebKit |
| B64 | Browser tests are never retried | A journey that fails once is a bug or a flaky test, both worth seeing | One retry in the GitHub check |
| B65 | Rare races are tested in one process by changing the database just before a chosen query runs | Coverage cannot see inside the parallel tests' processes, and this makes each race happen every time | Only the parallel tests |
| B66 | Three methods nobody called were removed: `Cart::totalQuantity`, `OrderStatus::isOpen` and `OrderStatus::isUnfinished` | Unused code is not worth a test | Tests for them |
| B67 | Every untested line gets a test or a reason. Untested branches are shown in the report but not handled one by one | Lines are what decision 137 asked for. Most open branches are a short "Please wait…" state | A test for every branch |
| B68 | Fixed three tests found while measuring: a session cookie that was never sent, a click on a button that had already gone, and a flaky wait in the store | Each could pass while the code was broken | |
| B69 | The store's one error box tries again only what failed, and the results line stays empty instead of "Loading…" | A stopped server showed two equal boxes and a "Loading…" that never ended | |
| B70 | Not-found pages: "The link may be old, or the address may have a typo.", then "Go to the store" as the main button and "Go to the home page" | The store is where most visitors want to go | Only the home page |
| B71 | The chat log is made by `scripts/chat_log.py` from the saved transcript. The email and user name to remove are given when it runs, so the script holds no personal data. Answers to multiple-choice questions show only the chosen options | It can be run again at the very end, and anyone can see how the log was made | Converting by hand |
| B72 | The "RPG" rename (B41) moved into its own migration, `2026_12_04_000003_rename_role_playing_to_rpg`, and out of `2026_12_04_000001`. Found in the final check of the public address: "rpg" found 0 products there and 87 locally | The rename had been added to a migration the public database had already run, so it never ran there. A migration that has run is never edited again; a change goes into a new one. The old one now matches what the public database ran. Only this migration was edited after it ran | Leaving the old migration as it was too (then a new database renames twice) |
| B73 | Stripe is called through Laravel's own web client, not Stripe's PHP library | Four calls are all we need; no new package; tests use a small fake Stripe that keeps its sessions in memory, so they need no keys and no network | Stripe's PHP library |
| B74 | A Stripe session lasts at least 31 minutes, rounded up to 5 minutes. The idempotency key holds the order and that time. The keys are still released after 10 minutes: closing the order ends the session first | Stripe refuses less than 30 minutes. Rounding makes calls a few minutes apart send the same values, so Stripe answers with the same session (P3) | A key with the order only (Stripe refuses a key reused with other values) |
| B75 | Each order stores where the buyer pays (`payment_url`): `/pay/…` for the simulated page, Stripe's page otherwise. Only addresses of those two forms are allowed. An order keeps its provider when the setting changes. The cart check tells the checkout page which method to show | Stripe's page address cannot be worked out from the session ID. Open orders still finish after a switch | Asking Stripe for the address on every page load |
| B76 | Only Stripe test keys (`sk_test_`, `rk_test_`) and test session IDs (`cs_test_`) are accepted. A refund first looks for an earlier refund of the same payment. Stripe events other than Checkout sessions are ignored | A live key can never take real money by mistake. A refund stays single after Stripe forgets the idempotency key (24 hours) | |
| B77 | Stripe's webhook goes to the Vercel address, which adds the origin secret, like every other request | Render refuses requests without that secret | An exception for the Stripe route |
| B78 | The demo button calls its own address, `POST /api/login/demo`, which sends no password and is limited to 20 presses a minute per address. The demo buyer's order is made by the real checkout (start, simulated pay, payment check, reveal), in the seeder that runs on every start, so the public database gets it on the next deploy. The seed tests now commit to the database, because the checkout refuses to run inside a transaction | Someone typing wrong passwords for the written-down email cannot lock the button out. The order looks exactly like a buyer's own | Signing in with the written password from the button; inserting the order rows by hand |
| B79 | Each game's symbol and colour are kept in `backend/database/seeders/data/covers.php` and stored in a new column `games.cover_motif`. For drawn games `cover_pattern` holds the scene. The scene comes from the first genre, except a few games that name their own (Cyberpunk: neon, Subnautica and Sea of Thieves: sea, No Man's Sky, Dead Space and Split Fiction: space, Flight Simulator: sky). Downloadable content keeps its game's symbol in another colour. On light colours like Cyberpunk's yellow the drawing is almost black | One list to read and change. A neon city over fantasy mountains did not fit. White on yellow was hard to see | A table of symbols; drawing the scene from all genres together |
| B80 | In search suggestions Down past the last one, or Up past the first, takes the highlight back to the typed text. Up with nothing highlighted goes to "Show all". Typing again clears the highlight | It is how most search boxes behave, and the typed text is never lost | Wrapping from the last suggestion to the first |
| B81 | The checkout is drawn as Mermaid diagrams in a page of its own, `docs/checkout-flow.md`: the path from cart to key, a state diagram of all order statuses (what each one saves, where the keys and money are, which class moves it on), key statuses, starting an order step by step, finishing orders without a worker, the locking order. The README shows the order statuses and links to it | The owner asked for a detailed state diagram, and kept the flow diagrams made first. GitHub draws Mermaid from text, so the diagrams stay in the repository and change with the code. One long page would make the README hard to read | Picture files, which go out of date; everything in the README |

## Not decided yet

Nothing. Q2 was answered by decision 104, Q3 by decisions 99 to 113, Q4 by 126, Q5 by 127, Q6 by 132.
