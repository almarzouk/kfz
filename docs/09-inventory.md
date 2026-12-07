# 09 — Inventory Management (Lager)

**Purpose:** parts, tires, oils and accessories under control — stock truth via an append-only movement ledger, min-stock alerts feeding automation, QR-driven consumption from the shop floor, and the **Reifenhotel** (tire storage) as a first-class feature for the Reifenservice segment.

## 9.1 Parts & catalog

- `parts`: sku (tenant), name, category (tree lite: Verschleiß/Öle/Reifen/Zubehör/…), manufacturer, **OE number** + aftermarket numbers (array, searchable), barcode/EAN, unit (Stk/Liter/Satz), vat_rate, `purchase_price_cents`, `sale_price_cents` (or markup-matrix derived), min_stock, target_stock, default_location, notes, active. Optional fields reserved for TecDoc linkage (`tecdoc_article_id`) — integration Phase 4.
- **Markup matrix** (tenant setting): purchase-price bands → % markup (e.g. ≤10 € → 100 %, ≤100 € → 60 %, > → 40 %); "recalculate sale price" action; manual override wins.
- Pseudo-parts: non-stocked items (Fremdleistung, bestellte Teile) flagged `is_stocked=false` — appear on orders/invoices, skip stock logic.
- Oil handling: liter-based decimal quantities (numeric(10,2)).

## 9.2 Stock & movements (ledger)

- `stock_locations`: warehouse zones/shelves (`Regal A3`, `Container`, `Bühne 2 Schrank`) with QR labels.
- `stock_levels`: (part, location) → qty cached; **derived from** `stock_movements` (append-only: type `goods_in | consumption | correction | transfer | inventory_count | return`, qty ±, part, location, work_order_item ref, purchase doc ref, user, note). Ledger is the truth; levels recomputable (`stock:rebuild` command).
- Consumption paths: adding a stocked part to a work order reserves nothing v1 (simple), **invoicing/completing books consumption**; shop-floor path: scan shelf QR → `Entnehmen` → scan order QR → qty → movement + item added to order.
- `inventory.below_minimum` event on level crossing → automation: internal task / owner digest / (Phase 3) draft order email to supplier.

## 9.3 Suppliers & purchasing (v1 light)

- `suppliers`: name, customer number, contact, delivery days, notes.
- **Purchase suggestions** screen: parts under min-stock grouped by supplier → generate order draft (PDF/email) → goods-in flow books arrivals (scan part, qty, price update option). Full PO objects with states Phase 3; supplier API ordering (TecCom etc.) Phase 4.

## 9.4 Inventur (count mode)

Count session per location: scan/enter counted qty → diff list → owner confirms → `inventory_count` corrections booked + count report PDF (Stichtagsinventur evidence).

## 9.5 Reifenhotel (tire storage)

- `tire_storages`: customer, vehicle, season (`sommer`/`winter`), 4× wheel records (position, DOT, tread mm, rim type alu/steel, condition note), photos, storage location code, stored_at, retrieved_at, fee (one-off or per-season billing item template), QR label per set.
- Flows: **Einlagern** during tire-change order (wizard: measure treads → photos → location → label print) · **Auslagern** at swap (records swap as service `tire_change` → triggers R2 Radschrauben recipe + next-season storage continues) · direct search "wo liegt der Satz von EL-XY 123?".
- Season campaigns (R5/R6, doc 05) target `tire_hotel_customer` segment automatically; tread < 3 mm at Einlagerung → upsell task "Neue Reifen anbieten" with photo evidence.
- Capacity view: locations with counts (simple v1).

## 9.6 Reports

Stock value (purchase basis), slow movers (no consumption > 12 mo), consumption by category/month, margin per category (invoiced vs purchase), Reifenhotel occupancy & fees billed.

## 9.7 Acceptance highlights

- Ledger invariant: Σ movements = cached level for every (part, location) — nightly check job alerts on drift; rebuild command restores.
- Concurrent consumptions can't drive stock negative silently: movement insert validates level unless `allow_negative` tenant setting (then flagged).
- Scan shelf→consume→on order in ≤4 taps; goods-in for a 20-line delivery ≤3 min.
- Below-minimum event fires exactly once per crossing (not per subsequent movement) — hysteresis until back above min.
- Tire set retrieval prints/label-scans correctly after 6 months (tokens don't expire for storage QRs).
