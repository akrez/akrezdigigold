# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Persian-speaking retail gold buyers, mostly on mobile, who want to buy a small amount of 18-carat gold (coins, bullion, small bars) online and need to know which store sells it cheapest per gram right now.

## Product Purpose
Akrez DigiGold (اکرز دیجی گلد) scrapes Iranian online gold sellers and shows, in one page, the live 18k per-gram price across sources and the cheapest product variants per source/category/carat. Success: a buyer finds the cheapest gram and taps through to the store within seconds.

## Positioning
A neutral, cross-store comparison by price per gram — not a seller. It normalises products of different weights into one comparable number.

## Operating Context
Visitors land from search or a saved PWA icon, often several times a day while prices move. They compare, then leave to the seller's site (external links). The page carries ad placements (Yektanet banner and two side slots) that fund it.

## Capabilities and Constraints
- Sources: Digikala, SnappShop, WallGold, TechnoGold, Talasea, MelliGold, MilliGold, EcoGold, TGJU; each has a brand color and favicon in `SourceEnum`.
- Data per variant: title, weight (g), seller, total price, price per gram (toman), image, product URL.
- Chart: today's 18k per-gram price per source over time (Chart.js).
- Stack: Laravel Blade, Bootstrap 5 RTL, Vite, Vazirmatn font. No new dependencies without approval.
- Enum labels come from `lang/*.json` via `Enum::trans()`.
- SEO metadata and JSON-LD on the home page must be kept.

## Brand Commitments
- Name: اکرز دیجی گلد. Theme color `#c9a227` (manifest, PWA).
- Persian, RTL, Persian numerals.
- Ad slots (banner `#ynpos-21948`, `side-1`, `side-2`) must stay.

## Evidence on Hand
Live scraped prices only. No testimonials, user counts or partnerships exist; do not invent them.

## Product Principles
1. The cheapest gram is the answer; everything else supports finding it.
2. Neutral between stores: store colors identify, never rank.
3. Mobile-first and fast; numbers must be legible and comparable at a glance.
4. Honest freshness: show when prices were last updated.
