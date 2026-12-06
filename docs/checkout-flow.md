# How a purchase works

The checkout in diagrams: from the cart to a revealed key, what can go wrong on the way, and how unfinished orders get finished without a background worker. GitHub draws the diagrams. The code is in `backend/app/Checkout` (one class per action) and `backend/app/Payments`. The reasons are in [decisions.md](decisions.md).

## 1. From cart to key

The happy path. Every `/api` call goes through Vercel, which adds the secret header Laravel checks (B77).

```mermaid
sequenceDiagram
    autonumber
    actor Buyer
    participant Browser as Browser (React)
    participant Laravel
    participant DB as Postgres
    participant Provider as Payment provider<br/>(simulated or Stripe test mode)

    Buyer->>Browser: Add to cart, open the cart
    Note over Browser: The cart holds only offer IDs and quantities, never prices
    Browser->>Laravel: POST /api/cart/validate
    Laravel->>DB: read prices, stock, regions
    Laravel-->>Browser: lines, total, payment methods offered

    Buyer->>Browser: Proceed to checkout, pick a method, press Continue
    Note over Browser: Idempotency key made from the cart and the method,<br/>kept until the order ends
    Browser->>Laravel: POST /api/orders (cart, shown total, key, method)
    rect rgba(120, 120, 255, 0.12)
        Note over Laravel,DB: StartOrder: one short transaction, all or nothing
        Laravel->>DB: lock the user row
        Laravel->>DB: lock the offers, sorted by ID
        Laravel->>DB: check stock and the shown total
        Laravel->>DB: insert the order (pending, reserved for 10 minutes) and its items
        Laravel->>DB: reserve the keys, sorted by ID
    end
    Note over Laravel,Provider: After the commit: never call the provider while holding a lock (decision 40)
    Laravel->>Provider: create the payment session (30 minutes, provider idempotency key)
    Provider-->>Laravel: session ID and payment page address
    Laravel-->>Browser: the order and where to pay

    Buyer->>Provider: pays on the simulated page or on Stripe's page
    par The provider tells us
        Provider->>Laravel: signed webhook
        Note over Laravel: The webhook is only a hint
    and The buyer comes back
        Browser->>Laravel: POST /api/orders/{id}/check-payment
    end
    Note over Laravel,Provider: Both run CheckPayment, so both do exactly the same
    Laravel->>Provider: is this session paid, and how much?
    Provider-->>Laravel: paid, amount
    Laravel->>DB: transaction 1, RecordPayment: status paid, amount saved
    Laravel->>DB: transaction 2, DeliverOrder: amount right, keys sold, status fulfilled
    Laravel-->>Browser: order fulfilled

    Buyer->>Browser: Reveal key
    Browser->>Laravel: POST /api/orders/{id}/keys/{key}/reveal
    Laravel->>DB: log the reveal
    Laravel-->>Browser: the decrypted key
```

## 2. Order state diagram

Every status an order can have, what is saved with it, and which class moves it on. Only these changes are allowed: `OrderStatus::canBecome()` refuses any other, and database rules check what each status must have (`docs/database.md`, rules G4 and O11). A loop arrow, or a note, means the order waits in that status and is tried again later.

```mermaid
stateDiagram-v2
    direction TB

    state "pending<br/>keys reserved, reserved_until set<br/>no money yet" as pending
    state "closing<br/>keys still reserved, close_reason saved<br/>money may still come" as closing
    state "paid<br/>keys reserved, paid_at and amount saved" as paid
    state "fulfilled<br/>keys sold, fulfilled_at saved<br/>amount equals the total" as fulfilled
    state "expired<br/>keys released, closed_at saved<br/>reason: time ran out" as expired
    state "cancelled<br/>keys released, closed_at saved<br/>reason: cart replaced or buyer cancelled" as cancelled
    state "late_payment<br/>no keys, money arrived" as late_payment
    state "refund_pending<br/>keys released, money to return" as refund_pending
    state "refunded<br/>refund_id and refunded_at saved" as refunded

    [*] --> pending: StartOrder<br/>Continue pressed, all keys reserved for 10 minutes

    pending --> pending: declined card,<br/>or not paid yet
    pending --> paid: RecordPayment<br/>provider says paid in time
    pending --> closing: CloseOrder<br/>time ran out, another cart or method,<br/>or the buyer pressed Cancel

    closing --> paid: RecordPayment<br/>provider says paid at the last second
    closing --> expired: CloseOrder<br/>provider ended the session, reason time ran out
    closing --> cancelled: CloseOrder<br/>provider ended the session, other reason

    expired --> late_payment: RecordPayment<br/>money arrived after closing
    cancelled --> late_payment: RecordPayment<br/>money arrived after closing

    late_payment --> refund_pending: DeliverOrder<br/>no free keys<br/>or wrong amount
    late_payment --> fulfilled: DeliverOrder<br/>amount right, free keys reserved and sold
    paid --> refund_pending: DeliverOrder<br/>wrong amount or keys missing, keys released
    paid --> fulfilled: DeliverOrder<br/>keys sold

    refund_pending --> refund_pending: provider does not answer
    refund_pending --> refunded: RefundOrder<br/>provider returned the money

    fulfilled --> [*]
    refunded --> [*]
    expired --> [*]
    cancelled --> [*]

    note left of closing
        Saved before asking the provider.
        If it does not answer, the order
        stays closing and keeps its keys
    end note

    classDef open fill:#fff3c4,stroke:#b08900,color:#222
    classDef good fill:#c8f2d0,stroke:#2e7d32,color:#222
    classDef closed fill:#e2e2e2,stroke:#666,color:#222
    classDef money fill:#ffd6d6,stroke:#c62828,color:#222
    class pending, closing open
    class paid, fulfilled good
    class expired, cancelled closed
    class late_payment, refund_pending, refunded money
```

Colours: yellow waits for money, green has it and keeps it, grey ended without money, red has money that went the unusual way.

| Status | Keys | Money | Who moves it on |
|---|---|---|---|
| `pending` | reserved | none yet | the webhook, the return page, Cancel, a new checkout, or the clean-up after other requests |
| `closing` | still reserved | none yet, but may still come | `CloseOrder`, once the provider answers |
| `paid` | reserved | arrived | `DeliverOrder`, right after `RecordPayment` |
| `fulfilled` | sold | kept | final |
| `expired`, `cancelled` | released | none | final, unless money arrives late |
| `late_payment` | none, looks for free ones | arrived | `DeliverOrder` |
| `refund_pending` | released | to be returned | `RefundOrder` |
| `refunded` | released | returned | final |

Two rules hold in every status: an order with money (`paid` and after) always has `paid_at`, an order without it never does. And a buyer has at most one `pending` or `closing` order at a time (O2).

## 3. Key statuses

```mermaid
stateDiagram-v2
    direction LR
    [*] --> available: seeded, encrypted
    available --> reserved: StartOrder,<br/>or DeliverOrder for a late payment
    reserved --> sold: DeliverOrder
    reserved --> available: CloseOrder released them,<br/>or delivery failed
    sold --> [*]

    note right of sold
        A database trigger refuses
        any change to a sold key
    end note
```

A key is never sold twice: it is taken only while its offer is locked, and a sold key cannot change.

## 4. Starting an order, step by step

`StartOrder::handle()` when the buyer presses Continue.

```mermaid
flowchart TD
    start([Continue pressed]) --> same{"Is there an order with<br/>this user and idempotency key?<br/><i>repeated()</i>"}

    same -- yes --> sameCart{Same cart?}
    sameCart -- no --> refuseKey[/Refused: key used for another cart/]
    sameCart -- yes --> overdue{"Closing, or pending<br/>and overdue?"}
    overdue -- yes --> closeOld[CloseOrder: time ran out] --> which
    overdue -- no --> which{Its status now}
    which -- "pending, paid, fulfilled" --> session
    which -- closing --> refuseClosing[/Refused: old order is still closing/]
    which -- "any other status" --> refuseEnded[/Refused: this order has ended/]

    same -- no --> attempt["Attempt, at most 4 times<br/><i>startOrResume()</i>"]
    attempt --> lockUser["Begin a short transaction<br/>lock the user row"]
    lockUser --> inWay{"Order in the way?<br/>same key, or pending or closing"}

    inWay -- yes --> resume{"Can it be resumed?<br/>same key and cart, or pending, on time,<br/>same cart and same method"}
    resume -- yes --> session
    resume -- "same key, other cart" --> refuseKey
    resume -- no --> replace["CloseOrder: time ran out or cart replaced"]
    replace --> closedNow{Closed now?}
    closedNow -- "expired, cancelled<br/>or anything else" --> attempt
    closedNow -- "still pending or closing" --> refuseClosing
    closedNow -- "paid or fulfilled" --> refusePaid[/Refused: old order is already paid/]

    inWay -- no --> lockOffers[Lock the offers, sorted by ID]
    lockOffers --> enough{Enough free keys?}
    enough -- no --> freed{"Already tried once<br/>to free keys?"}
    freed -- yes --> refuseSold[/Refused: sold out/]
    freed -- no --> free["ContinueOrders.holdingKeysOf():<br/>finish up to 5 stuck or overdue orders<br/>holding these offers, oldest first"]
    free -- "found some" --> attempt
    free -- "none found" --> refuseSold
    enough -- yes --> price{"Total the same as<br/>the buyer was shown?"}
    price -- no --> refusePrice[/Refused: price changed/]
    price -- yes --> create["Insert the order and items,<br/>reserve the keys"] --> commit[Commit]
    commit --> session["PaymentSession.ensure():<br/>create the provider session after the commit"]
    session --> done([Order returned to the browser])

    attempt -.->|4 attempts used up| refuseMany[/Refused: too many checkouts at once/]

    classDef refused fill:#ffd6d6,stroke:#c62828,color:#222
    class refuseKey,refuseClosing,refuseEnded,refusePaid,refuseSold,refusePrice,refuseMany refused
```

- **Two clicks or two tabs with the same cart** send the same key. The user row lock makes the second wait. It then finds the first order "in the way" with its own key and gets that same order back.
- **A crash after the commit** loses nothing. The order and its keys are saved, and the next request creates the missing session. If the session was created but its ID not saved, the provider idempotency key returns the same session.
- **The database is the backup:** one order per user and key (O3), and at most one `pending` or `closing` order per user (O2).

## 5. Finishing orders without a background worker

There is no cron job or queue on the free plan (decision 100). Unfinished orders are moved on by the requests that happen anyway:

```mermaid
flowchart LR
    subgraph triggers [What starts it]
        webhook["Provider webhook<br/><i>WebhookHandler</i>"]
        back["Buyer comes back,<br/>or the order page asks<br/><i>check-payment</i>"]
        cancel["Buyer presses Cancel"]
        again["Same buyer starts again<br/><i>StartOrder</i>"]
        other["Another buyer needs the keys<br/><i>holdingKeysOf</i>: up to 5,<br/>oldest reservation first"]
        visitor["Any store, home, search, cart or order answer,<br/>after it is sent<br/><i>ContinueOrdersAfterwards</i>:<br/>up to 3 orders untouched for 30 s,<br/>SKIP LOCKED"]
    end

    webhook --> check
    back --> check
    other --> check
    visitor --> check
    cancel --> close
    again --> close

    check{"CheckPayment<br/>by status"}
    check -- "pending, closing,<br/>expired, cancelled" --> ask[Ask the provider]
    ask -- paid --> record["RecordPayment<br/>paid or late_payment"] --> deliver
    ask -- "closing, or pending<br/>and expired or overdue" --> close
    ask -- "not paid, still on time" --> leave([Leave it])
    check -- "paid, late_payment" --> deliver["DeliverOrder<br/>fulfilled or refund_pending"]
    check -- refund_pending --> refund[RefundOrder]
    check -- "fulfilled, refunded" --> leave

    close["CloseOrder<br/>pending to closing,<br/>tell the provider to end the session"]
    close -- "provider: paid" --> record
    close -- "provider: ended" --> release["Release the keys<br/>expired or cancelled"]
    close -- "no answer" --> wait([Stays closing, tried again later])
    deliver -- refund_pending --> refund
```

Each step is safe to repeat, so it does not matter which trigger comes first or how many come at once. The webhook also saves each message once (`payment_events`) and marks it processed only after `CheckPayment` finished, so a crash in between is retried by the next copy of the message.

## 6. Locking order

```mermaid
flowchart LR
    user[User row] --> order[Order row] --> offers[Offers, by ID] --> keys[Keys, by ID] --> products["Products, by ID<br/>(sold count)"]
```

Every transaction that needs several of these locks takes them in this order, so two transactions never wait for each other in a circle (decision 40). Sorting the offers by ID measured 0 deadlocks in the parallel tests, the opposite order 24 (decision 99). No transaction calls the payment provider: a slow provider would hold every buyer of those offers.

## Numbers

| What | Value | Where |
|---|---|---|
| Keys reserved for | 10 minutes | `config/ameba.php`, `reservation_minutes` |
| Provider session lives | 30 minutes, at least 31 for Stripe (its minimum) | `payment_session_minutes`, `StripeProvider` |
| Attempts to start an order | 4 | `StartOrder::ATTEMPTS` |
| Overdue orders freed for another buyer | up to 5 | `ContinueOrders::PER_CHECKOUT` |
| Orders continued after each answer | up to 3, untouched for 30 seconds | `ContinueOrders::PER_REQUEST`, `PAUSE_SECONDS` |
| Webhook signature age allowed | 5 minutes | `WebhookSignature`, `StripeWebhook` |
