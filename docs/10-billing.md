# 10 — Offers & Billing (Angebote, Rechnungen, E-Rechnung)

**Purpose:** legally bullet-proof German invoicing: KVA → order confirmation → invoice → payment → dunning, with GoBD-safe immutability, E-Rechnung (XRechnung/ZUGFeRD) readiness, and DATEV handoff to the Steuerberater.

## 10.1 Unified document model

`billing_documents` (+ `billing_document_items`): one table, `type` ∈ `quote` (KVA/Angebot), `order_confirmation`, `invoice`, `credit_note` (Rechnungskorrektur/Gutschrift), `subscription_invoice`.

- Header: number, dates (issue, delivery/service date — Leistungsdatum required by §14 UStG), customer **snapshot JSONB** (name/address frozen at finalize), vehicle snapshot (plate, VIN, km — workshop invoices should show them), payment terms, references (work_order, quote→invoice lineage, corrected_document_id), status, totals per VAT rate (net/vat/gross, 19/7/0), footer texts.
- Items: copied from work order items at generation (edit before finalize), type labor/part/fee/text, qty/unit/unit_price/vat_rate, discount %, subscription redemption marker.
- Small-invoice rule: ≤ 250 € gross may use simplified layout (Kleinbetragsrechnung) — template variant, automatic hint.

## 10.2 Numbering & immutability (GoBD)

- **Gapless per-tenant, per-type, per-year sequences** (`document_counters` row-locked): `RE-2026-00001`, `AN-2026-00001`, `GS-…`; format tenant-configurable, gaplessness not.
- Lifecycle: `draft` (editable) → **`finalized`** (number assigned, PDF + XML rendered, row locked by DB trigger — only status/payment fields mutable) → `sent` → `paid`/`partially_paid`/`overdue` → (`cancelled` only via generated counter credit-note, never deletion).
- Tamper-evidence: `integrity_hash = sha256(prev_hash ∥ canonical_payload)` chain per tenant — cheap GoBD talking point and real audit value.
- Archive: finalized PDF/XML stored write-once in MinIO (versioned bucket, delete denied via bucket policy); retention ≥ 10 years (configurable; legal detail doc 20).

## 10.3 Quotes (KVA) & approval

- Generated from work order diagnosis; sent as portal deep link + PDF attachment; item-level approval (docs 04/06) writes back `approval_status`.
- Validity days, optional KVA fee item, overrun handling: invoice-time check vs. approved total (>15 % → warn, require documented Nachtrag approval).
- `quote.no_response_after` timer event feeds recipe R10.

## 10.4 Invoicing flows

1. **From work order** (default): approved+completed items → draft invoice pre-filled (actual parts/labor); office reviews → finalize → send (email w/ PDF + portal link; XRechnung XML attached for business customers who request it).
2. **Direct invoice** (counter sale: Wischerblätter, Reifen) — minimal flow without work order.
3. **Partial/final**: deposit invoice (Anzahlung) then final with offset (Phase 3).
4. **Credit note**: full or per-item correction; references original; restores stock optionally.

## 10.5 E-Rechnung readiness

- Since 2025 every German business must be able to **receive** EN-16931 e-invoices; **issuing** B2B becomes mandatory 2027 (companies > 800 k€ prior-year revenue) / 2028 (all). Workshop customers are mostly consumers (B2C — unaffected), but fleet/business customers make this a checklist item now.
- Implementation: every finalized invoice renders (a) PDF via Gotenberg and (b) **ZUGFeRD 2.x hybrid** (PDF/A-3 with embedded EN-16931 XML, via `horstoeko/zugferd`); pure **XRechnung (UBL)** export per customer flag (Leitweg-ID field for public-sector customers). Receiving side: upload/inbox parse of supplier e-invoices → Phase 4 (Eingangsrechnungen out of v1 scope).

## 10.6 Payments & dunning (Mahnwesen)

- `payments`: method (bar, EC, Überweisung, PayPal, online), amount, date, reference; partial payments supported; overpayment → credit balance note. Cash: we do **not** implement a TSE cash register in v1 — daily cash payments export (Kassenbuch CSV) provided; tenants with high cash volume keep their register (documented limitation).
- Overdue automation (R11): due+3d Zahlungserinnerung (no fee) → +14d Mahnung 1 (fee configurable) → +30d Mahnung 2 + owner task; dunning documents generated from templates, dunning level & fees on the account.
- Receivables screen: aging buckets, one-click reminder, "promise to pay" note.

## 10.7 DATEV & Steuerberater handoff

- Monthly export package: **DATEV-Format Buchungsstapel (EXTF CSV)** for invoices/credit notes/payments (accounts configurable: Erlöskonten per VAT rate, Debitoren default or per-customer), + ZIP of document PDFs named by number. v1 = manual download; Phase 3 = DATEV Unternehmen Online API push.
- Kleinunternehmer (§19 UStG) tenant flag: no VAT lines, mandatory hint text on documents.

## 10.8 Reports

Revenue by month/category/mechanic, VAT summary per rate (UStVA prep), open items (OPOS), average invoice value, quote→invoice conversion.

## 10.9 Acceptance highlights

- Two concurrent finalizations never produce the same number (row-lock test) and never leave a gap on rollback (number assigned inside the same transaction as finalize).
- Finalized documents reject any item/header mutation at DB level (trigger test).
- Generated ZUGFeRD validates against EN 16931 (validator in CI for template changes).
- Invoice PDF contains all §14 UStG mandatory fields incl. Leistungsdatum, Steuernummer/USt-IdNr, correct per-rate VAT breakdown; Kleinunternehmer variant omits VAT with hint.
- Credit note fully reverses totals in reports; original stays untouched.
- DATEV CSV imports into DATEV without manual fixes (validated with a Steuerberater during beta).
