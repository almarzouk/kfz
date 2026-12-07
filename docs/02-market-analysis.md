# 02 — Market Analysis

> Figures are directional planning numbers from public industry sources (ZDK Zahlen & Fakten, Handwerkskammer statistics) as of my knowledge state in 2026; validate the competitor table with fresh research before investor use.

## 1. Market size (Germany)

- ~**36,000–37,500 Kfz-Betriebe** in Germany (ZDK), employing ~440,000 people; ~49M registered cars (KBA), average vehicle age >10 years — old cars are *good* for independent workshops (out of warranty, price-sensitive owners).
- Split roughly **~40 % fabrikatsgebunden** (brand-bound dealerships/service) vs **~60 % freie Betriebe**. Our segment — independent workshops, tire services, Autopflege with **1–20 employees** — is on the order of **20,000–25,000 businesses**.
- Werkstattgeschäft is counter-cyclical: in downturns people repair rather than replace cars.
- Structural tailwinds: generational handover (young owners expect cloud tools), technician shortage (efficiency tooling), E-Rechnung/GoBD/Zeiterfassung compliance pressure, EVs shifting revenue from mechanical wear to inspection/tires/software — making **retention share-of-wallet** even more decisive.

**TAM (DE, our segment):** ~22,000 workshops × ~2,000 €/year realistic ARPA ≈ **~45 M€/year**.
**SAM (reachable with German-first cloud product, years 1–3):** workshops open to cloud software, est. 30–40 % ≈ 7–9 k businesses ≈ 15–18 M€/year.
**SOM (5-year realistic):** 400–800 tenants ≈ **1–2 M€ ARR**. That is a healthy bootstrapped/lightly-funded SaaS, not a VC land-grab — plan accordingly.

## 2. Beachhead: Emsland / Weser-Ems

- Landkreis Emsland: ~330k inhabitants (Lingen, Meppen, Papenburg, Haren, Haselünne…), rural, car-dependent, above-average vehicles per household; plus adjacent Grafschaft Bentheim, Osnabrück, Cloppenburg/Oldenburger Münsterland.
- Estimated **300–600 target businesses** within 1 hour drive. Enough for 30–60 reference customers; small enough for founder-led, face-to-face sales (the only channel that works with this buyer initially).
- Ecosystem levers: Handwerkskammer Osnabrück–Emsland–Grafschaft Bentheim events, regional Kfz-Innung, parts distributors with local presence (WM SE is headquartered in Osnabrück; Coler in Münster) as later referral partners, TÜV Nord territory (HU data culture).
- Local-proof marketing: „Aus dem Emsland, für Werkstätten wie deine" beats anonymous national SaaS ads with this audience. Dream-soft's local identity is an asset.

Go-to-market sequence: 5 design partners (free 6 months, weekly feedback) → 25 paying Founding Customers (50 % off year 1, free data migration) → regional word-of-mouth + Innung talks → national self-service + partner channel.

## 3. Competitive landscape

### 3.1 Established DMS / Werkstattsoftware

| Competitor | Profile | Strengths | Exploitable weaknesses |
|---|---|---|---|
| **Werbas** | Market-leading independent-workshop DMS, Windows-based (hosted variants exist) | Deep parts/labor data integrations (TecDoc, AuDaLog etc.), Plantafel, established resellers | Complexity & price for small shops, dated UX, weak mobile, no customer portal/automation, setup projects |
| **Loco-Soft** | Dealer-oriented DMS (Autohäuser with service) | Full dealer accounting depth, OEM interfaces | Wrong-sized for 1–20-employee freie Werkstatt; desktop era |
| **KSR (eCarat)** | AT/DE DMS suite incl. body shops | Broad suite, paint/body strengths | Enterprise-ish, not self-service, little retention automation |
| **easyWERKSTATT** | Simple cloud Werkstattsoftware | Cheap, easy invoicing | Shallow: little workflow, no automation engine, no portal depth — validates cloud demand, easy to out-build |
| **Stieger, Vector/Motiondata** (AT/CH) | Regional DMS | regional integrations | Limited DE small-shop presence |
| **Misc. small tools** (KfzWin etc.) | Legacy niche invoicing tools | entrenched installed base | No cloud path; users age out |

### 3.2 Adjacent / partial competitors

- **Booking marketplaces** (FairGarage, Autobutler, repareo): sell *leads*, take margin, own the customer relationship — workshops resent this. We are the opposite: we strengthen the workshop's own customer file. Possible future integration, not a competitor for the core.
- **Dialogannahme point solutions** and OEM service apps: single-feature; we bundle.
- **Generic SMB tools** (Excel + WhatsApp + paper Terminbuch + Lexoffice): **the real #1 competitor.** Most 1–10-employee shops run on this. Consequence: onboarding must beat "Zettelwirtschaft" on day one — CSV import, sensible defaults, zero-config recipes.
- **International cloud workshop SaaS** (US: Shopmonkey/Tekmetric; UK: Autoflow…): strong products but not localized (HU/AU, E-Rechnung, GoBD, DATEV, German consent law). Localization is our moat and our deadline — build it before they translate.

### 3.3 Systematic weaknesses we attack

1. No retention automation anywhere in the small-shop segment.
2. No customer-facing layer (portal/approvals/booking).
3. Desktop-bound; the mechanic is offline.
4. Compliance modernizations (E-Rechnung, Zeiterfassung) bolted on or missing.
5. Opaque pricing, contracts, paid setup — versus self-service trial.

## 4. Buyer & buying process

- Buyer = owner (often Meister). Decision window: evenings/weekends; skeptical of "IT"; trusts peers, Innung, and local references. Sales cycle 2–8 weeks; demo with **their own imported data** is the killer move.
- Deal killers to pre-empt: fear of data loss (→ import service + export guarantee), fear of monthly cost (→ ROI widget), fear of complexity (→ 1-day go-live promise, German support via phone/WhatsApp).

## 5. Pricing context

- Incumbent DMS total cost for small shops commonly **150–400 €/month equivalent** (licenses, maintenance, hosting, per-seat) plus setup fees — often bundled/opaque.
- SMB SaaS anchors owners accept: Lexoffice/sevDesk (10–30 €) are "toy" anchors; job-management SaaS in other trades (e.g. craft/field-service tools) run 80–250 €/month. Our value story (revenue generation, not bookkeeping) supports a premium above generic tools.
- Conclusion: **99 / 199 / 349 €** tiering (doc 17) sits below incumbents' real cost, above toy tools, and maps to clear value steps. Usage-based messaging costs (SMS/WhatsApp) passed through with margin; AI metered by plan.

## 6. Risks & mitigations

| Risk | Mitigation |
|---|---|
| Slow adoption by conservative buyers | Founder-led local sales, references, done-for-you onboarding, phone support |
| Incumbent adds "portal/automation" checkbox feature | Depth + measurable ROI + shop-floor UX; move fast in segment they ignore |
| Data-migration friction | Import tooling for common formats (CSV, Werbas/easyWERKSTATT exports) as a first-class feature |
| Compliance complexity (E-Rechnung, GoBD, DSGVO) | Treated as core product (docs 10, 20), reviewed by Steuerberater/DSB before GA |
| Messaging deliverability/legal (§7 UWG) | Consent model + transactional/marketing separation designed in from day one (doc 05, 20) |
| Single-founder/small-team execution | Strict phase gates (doc 18); MVP is genuinely sellable without automation builder UI (recipes suffice) |
