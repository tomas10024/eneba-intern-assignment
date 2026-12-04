# Design reference

Measured on eneba.com on 3 December 2026, desktop 1440 px and phone 375 px wide. Pages: home, store, product, search suggestions.
Colours and sizes of these pages are read from the browser.
Sign in, register, cart, payment and the phone pages come from screenshots, so their sizes are estimates (marked ~).
We copy the look, not the name, logo, pictures or texts.

## Colours

| Value | Name in our code | Used for |
|---|---|---|
| `#4618ac` | `page` | Page background, sign in box, phone header |
| `#351183` | `section` | Every second home section (same as 25% black over the page), navigation bar, notices, checkout header and boxes |
| `#1f0a4d` | `card` | Product cards, filter chips, sign in page background |
| `#5825cc` | `panel` | Filter panel, main offer box, cart pop-up |
| `#7a4edf` | `panel-strong` | Lighter accents |
| `#fad318` | `action` | Main buttons (black text), text links, checked boxes |
| `#63e3c2` | `mint` | Card border, cashback label |
| `#23c299` | `region` | Region the buyer can use, outlined labels, active checkout step |
| `#84e916` | `discount` | Discount percentage |
| `#e76a8c` | `warning` | Region of a product the buyer probably cannot use |
| `#eb002e` | `danger` | Alerts, cart count |
| `#ffffff` | `text` | Main text, outlined buttons |
| `#dcd8e6` | `soft` | Navigation links, secondary text |
| `#b3aac9` | `muted` | Old price, input text |
| 30% black | | Seller offer rows |
| 20% black | | Inputs inside panels |
| ~13% black | | Inputs on the page colour and cart item rows |
| ~`#97724d` | | Switched off main button (faded yellow, dark text) |

**Readability (contrast, 4.5 is the usual minimum for small text)**
- `muted` on `panel` is 3.73: use `soft` there
- `warning` on `page` is 3.44: use only for large text or on `card`
- Everything else we use is above 4.5

## Typography

**Metropolis**, weights 400, 600 and 800. Free to use (Unlicense), package `@fontsource/metropolis`.
The package has Latin letters only, so Lithuanian letters fall back to Arial.

| Text | Size / line height | Weight |
|---|---|---|
| Page title | 30 / 37.5 (phone 24) | 800 |
| Product title | 26 / 32.5 | 800 |
| Block title on product page | 18 / 22.5 | 800 |
| Main offer price | 28 / 28 | 800 |
| Card price | 22 / 22 | 800 |
| Offer row price | 20 / 25 | 800 |
| Search box | 19 / 19 | 800 |
| Navigation, body | 16 | 600, 400 |
| Button | 15 / 15 | 800 |
| Seller name | 14 | 600 |
| Card title, region, old price | 12 / 18 | 800 |
| Small labels | 10 | 800 |

Titles use weight 700 on Eneba, but the browser shows 800 because 700 is not loaded.

## Layout

| Part | Desktop | Phone |
|---|---|---|
| Content width | 1200 (1240 with 20 padding) | Full width, 20 padding |
| Header | 97 high, then a 50 high navigation bar (25% black) | 56 high: menu, logo, search, cart, account icons |
| Search box | 550 x 57, white 1 px border, no fill, icon on the left | Icon opens it |
| Filter panel | 220 wide, groups separated by thin lines | "Sort and filter" button |
| Store grid | 4 columns of 225, gap 20 | One column of horizontal cards |
| Home rows | Large cards about 225 wide, smaller ones about 200, gap 20, then "Show all". 15 cards in a slider, 5 visible, side arrows on hover. "Recently viewed" (5 cards) comes above "Recommended for you" | Horizontal cards, one under another |
| Product page | Content 980 wide, offer box on the right | Stacked |
| Offer row | 109 high, padding 20 | Not studied |

**Shape:** square corners almost everywhere. Round (50 px) only on labels and filter chips, slightly round on gift card tiles and checkboxes. No shadows on cards.
**Movement:** 0.15 s on links and buttons, 0.3 s on card hover.

## Components

- **Main button:** 35 high, `action` background, black text, no border
- **Second button:** 35 high, 1 px white border, no background
- **Product card:** 225 x 459, `card` background, 1 px `mint` border. Cover with the platform bar at its bottom, then a two line title, region, "From" with the old price and discount, then the price
- **Card hover:** the text area slides up and shows "Add to cart" and "View offers"
- **Phone card:** ~355 wide, ~155 high, gap ~17. Cover ~75 x 104 on the left with the platform icon at its bottom, text on the right, cart button ~53 x 40 at the bottom right. No "Add to cart" text and no hover
- **Filter group:** title with an arrow, its own small search for long lists, checkbox, name, count, "22 more"
- **Chosen filters:** round chips above the results and a yellow "Clear all"
- **Sorting:** one menu at the right, next to "Results found"
- **Offer box:** "Featured offer", old price and discount, price, "Buy now", cart button, "+27 offers from ..."
- **Offer row:** seller picture, name, rating at the left; price and "Buy now" at the right; "Load more offers"
- **Product facts:** four items with icons (region, platform, digital key, refunds), then "Works on"
- **Search suggestions:** dark layer over the page; up to 5 text suggestions, then products with cover, title and price, then "Show all 219 results"

## Product page

Studied on 4 December 2026 on "Cyberpunk 2077 GOG Key GLOBAL" (18 offers).

From top to bottom:
1. **Breadcrumb:** Store, Categories, type, "GOG Games", product
2. **Top:** cover on the left; title, wishlist button and Trustpilot rating next to it; offer box on the right
3. **Offer box:** "Featured offer", old price and discount, price, "Price is not final", cashback, "Buy now", cart button, "+17 offers from €23.30" (the cheapest). Below it "Safe checkout" badges
4. **Facts with icons:** region ("Global, can be activated in Lietuva", "Check region restrictions"), platform ("Activate/redeem on GOG.com", "Check activation guide"), "Digital key, instant delivery", "Instant refunds". Then "Works on: Windows" and an important notice per platform
5. **Recommended offers:** two rows. First "Featured offer, Verified by Eneba" (not the cheapest: 25.09 against 23.30). Second the seller with the highest rating ("Digital Imperium, 9.87 Superb rating")
6. **"17 other offers":** cheapest first, 3 shown, then "Load 14 more offers". A row: seller name, rating out of 10 with a word ("9.60 Excellent", "9.87 Superb"), old price, discount, price, "Buy now"
7. **Gamers also viewed:** a row of cards with "Load more"
8. **Reviews:** count, scores for gameplay, story, graphics, soundtrack, review texts
9. **Product details:** genre labels, tabs "Description" and "Activation guide", average rating out of 5
10. **System requirements:** per operating system, minimum and recommended
11. **Other details:** languages, release date, publisher, developers

## Sign in and register

Both pages are the same layout with different forms.

- **Desktop:** `card` background, logo at the top left, a very large greeting on the left, box (~386 wide, ~40 padding, `page` colour) on the right, vertically centred. Links at the bottom
- **Phone:** whole page in `page` colour, logo at the top, form below, links stacked under it
- **Form:** title, then "New user? Create account" with a yellow link. Input ~57 high, no border, darker fill, text as placeholder. Yellow main button, outlined second button, all full width. "or" line between groups

**For Ameba:** email and password only. No social buttons and no magic link or email code, because we send no email. Every input gets a real label, not only a placeholder.

## Cart

- **Pop-up on desktop:** ~363 wide, `panel` colour, small arrow to the cart icon, page darkened behind. Item, total, "View cart" (yellow) and "Checkout now" (outlined). Red count on the cart icon
- **Page, desktop:** items ~636 wide, summary ~355 wide, gap ~20. Header shows three steps: Cart, Payment, Get your product
- **Page, phone:** header with logo and "Cart", then items, summary, total and button in one column. No steps
- **Item:** cover, "Sold by" with seller picture and name, title, "Digital product", minus, number and plus, price, remove icon
- **Summary:** button first on desktop, after the total on phone. Product count and large total
- "Inspired by your picks" row under the cart

## Payment

- **Desktop:** payment methods ~530 wide on the left (rows ~81 high, gap ~10, round choice on the right), order summary ~449 wide on the right
- **Phone:** back arrow and "Payment", list of methods, and a panel fixed at the bottom with total and button
- **Button:** "Continue", switched off until a method is chosen, terms under it
- **Steps:** done is an outlined check, current is filled `region` colour, next is faded

**For Ameba:** one method, "Simulated payment". No bank, card or PayPal logos, because they would suggest real payment.

## Phone pages

- **Home:** header, banner strip ~200 high with several banners side by side (swipe), category icons in one row (swipe), gift card tiles, then blocks of horizontal cards
- **Store:** breadcrumb, title, result count, then a swipe row with "Sort and filter (3)", a thin divider and one round chip per filter. Cards in one column
- **Sort and filter:** drawer from the left, ~318 wide, `panel` colour, page darkened behind, title and close icon at the top. First group is sorting with round choices, then the same filter groups as on desktop. Yellow number next to a group with chosen options
- **Sorting:** price low or high, date newest or oldest, most popular, name A-Z or Z-A

**For Ameba:** the drawer closes with Escape and returns focus to the button that opened it.

## Not seen yet

Step 3 "Get your product", order history, one order with its key, empty cart, form errors, password form, phone search, phone menu and phone product page below the main offer. We design these ourselves with the same values.

## How Eneba behaves (useful for our data and search)

- A card is one exact product: game, edition, platform and region. The same game appears several times
- Product addresses: platform first, for example `/steam-god-of-war-pc-steam-key-global`
- The store keeps `text` and `page` in the address
- Sorting: popularity, price up and down, date up and down, name up and down
- Filters: price, country, type, operating system, platform, genre, region. Every option has a count
- Types: game, DLC, gift card, game points, subscription and others
- One product has many sellers (example: 29). One offer is featured, two are recommended, the rest are shown from the cheapest
- The featured offer is **not** the cheapest one (15.66 against 14.57 euro)
- "Add to cart" on a card picks one offer for the buyer, and the cart shows its seller
- Region names are green or pink. It is not decided by the region alone: "EUROPE" is green on Elden Ring (Steam) and pink on Grand Theft Auto VI (PSN). Eneba's country lists differ per product without a clear pattern. Ameba uses the region only
- Typo search "cyberpnk" finds Cyberpunk 2077 and corrects the text suggestions

## Not copied

Cashback, service fee, discount codes, donation, wallet, social sign in, wishlist, "people watching", reviews, newsletter, PayPal button, country and language choice, trust badges.
