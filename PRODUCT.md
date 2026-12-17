# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Customers ordering homemade baked goods from a bakery in Hollywood, FL. No single primary audience; these matter about equally:

- Local people ordering for an occasion (birthdays, thank-yous, gatherings, treating themselves).
- Local businesses ordering treats.
- Repeat and word-of-mouth customers who already know Fina's and need an easy way to order.

The owner is the other user: they need to know when a new order comes in.

## Product Purpose

The public website for Fina's Bakery & Treats. It introduces the bakery and its story, shows what it bakes, shares customer reviews, and takes order requests for pickup. Success is a visitor trusting Fina's enough to submit an order, and the owner finding out about that order.

## Positioning

- Homemade and made from scratch, straight from a home kitchen.
- High-quality, thoughtfully sourced ingredients, with organic options whenever possible.
- A family story: the bakery is named in honor of the owner's mother and grew out of family food traditions and the owner's parents' food business.

## Operating Context

- A visitor submits the order form: name, email, optional phone, free-text items, pickup date, optional notes.
- The order is saved to SQLite (`orders` table, status `pending`). The visitor is told the bakery will be in touch.
- If the order cannot be saved, the visitor is asked to order by phone at (754) 275-7237.
- Instagram: `@finasbakerytreats`.

## Capabilities and Constraints

- Single page served by PHP (`public/index.php`, plain CSS in `public/css/styles.css`), run locally with nginx + PHP in Docker. Times are America/New_York.
- Orders need at least 2 full days notice before pickup (`MIN_LEAD_DAYS = 3` in `includes/common.php`).
- Pickup is the only fulfillment the site describes.
- Florida cottage food operation. The disclosure "Made in a cottage food operation that is not subject to Florida's food safety regulations" appears in the footer and must be preserved.
- **Planned, not built:** an email notification to the owner when a new order is submitted. Today nothing notifies the owner.
- **Undecided / not established:** menu and pricing display, online payment, delivery.

## Brand Commitments

- Name: Fina's Bakery & Treats (the logo reads "Fina's Bakery and Treats").
- Existing logo: script "Fina's" with a whisk and heart, in brown and pink. Files in `public/img/Logo/` and `public/img/WhiskLogo.png`.
- Domain printed on brand material: finas-bakery.com.
- Existing voice: warm, personal, family-centered. Recurring line: "Homemade with care, straight from our kitchen."

## Evidence on Hand

- Owner-written about story and seven customer reviews in `public/index.php`.
- Product and baker photography in `public/img/` (originals in `public/img/large/`), including cookies, brownies, cinnamon rolls, muffins, pumpkin cookies, and flax and hemp sourdough.
- Business card: `public/img/Business Card Design.pdf`.
- No prices, menu, order volumes, awards, certifications, or press are on hand. Do not invent them, and do not upgrade "organic options whenever possible" into an organic claim.

## Product Principles

1. Ordering should be easy for a first-time visitor and a returning customer alike.
2. Let the real baking, the real family story, and real customer words do the persuading.
3. Promise only what the bakery does: a request it follows up on, with its actual notice period and ingredient claims.
4. A customer's order must never fail silently; there is always a path to reach the bakery.
