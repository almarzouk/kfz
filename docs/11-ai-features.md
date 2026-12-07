# 11 — AI Features

**Approach:** AI is an assistant layer on top of clean structured data — never a black box making unsupervised decisions. Every AI output is a *draft a human confirms*. Features are individually feature-flagged, metered per tenant (plan quotas, doc 17), and pseudonymized where feasible (doc 20).

## 11.1 Platform integration (one service, many features)

- Provider: **Anthropic Claude API** via the official PHP SDK (`anthropic-ai/sdk`). Default model **`claude-opus-4-8`** for all generation features (best quality; German fluency matters — outputs are customer-facing). Model per feature is config, not code: `config/ai.php` maps feature → model/params, so the operator can later route high-volume/low-stakes features (e.g. classification) to `claude-haiku-4-5` — a deliberate operator decision, not a silent default.
- `App\Services\Ai\AiService`: single entry point — builds prompts from templates, calls Claude (streaming for long outputs), validates **structured outputs** (`output_config.format` JSON schema) where the feature needs machine-readable results, records `ai_usages` (tenant, feature, model, input/output tokens, latency, accepted?) for metering + quality tracking.
- Failure posture: AI down/quota exceeded → feature button disabled with hint; core workflows never depend on AI.
- Cost reality check (Opus 4.8: $5/$25 per MTok): a typical report generation ≈ 1.5k input + 0.5k output tokens ≈ **$0.02**; estimate assist with history context ≈ $0.04–0.06. At Professional-plan quota (300 actions/mo) worst case ≈ $12–15 — fine inside 199 € pricing. Prompt caching (system prompt + tenant style guide cached) cuts input cost further.

## 11.2 Feature catalog

### F1 — AI-Werkstattbericht (repair description writer) · **Priority: P0, Phase 3 first ship**
- **Value:** mechanics write "bremsen v. gemacht, scheiben+beläge, entlüftet" — customers receive (and invoices legally need) clear prose. Biggest daily time-saver, easiest win, zero risk (text only).
- **Input:** work order items, mechanic notes/photos captions, vehicle data. **Output:** (a) invoice work description, (b) customer-friendly explanation for portal/KVA ("Was wurde gemacht und warum"), Sie-Form, tenant tone setting (sachlich/freundlich).
- **Implementation:** single prompt template + few-shot examples per output kind; streaming into the editor; user edits/accepts (acceptance tracked). Voice memo → transcript (Phase 3.5, STT) → same pipeline.

### F2 — AI cost-estimate assistant (KVA-Assistent) · **P1**
- **Value:** faster, more consistent KVAs; juniors quote like seniors.
- **Input:** symptom/diagnosis text + vehicle (HSN/TSN class) + **tenant's own history** (similar past orders: items, actual times) retrieved by keyword/embedding-lite (Postgres full-text v1). **Output (structured):** suggested items `{title, type, est_minutes, suggested_parts_keywords, confidence}` — mapped to the tenant's labor rate & parts; never invents prices for parts it can't match (flags "Teil heraussuchen").
- **Implementation:** structured output JSON schema; UI shows suggestions as insertable chips. Clearly labeled estimates; Meister confirms. Learning loop: estimate vs. `labor_minutes_actual` shown to tenant.

### F3 — AI customer communication · **P1**
- **Value:** office answers difficult mails/WhatsApp in seconds, on-brand.
- **Scope:** reply drafts in the communication view (context: thread + order status), tone adjust ("kürzer", "freundlicher"), translation (DE↔EN/TR/RU/AR/UK — real Emsland customer languages), summarize long threads. Also polishes automation template copy when tenants edit recipes.
- **Implementation:** thread context window (last N messages), drafts never auto-send.

### F4 — AI service recommendations · **P2**
- **Value:** upsell with substance: "Bremsflüssigkeit 3 Jahre alt, HU in 2 Monaten — bei diesem Termin gleich miterledigen?"
- **Implementation:** **rules-first** (service_schedules + vehicle age/km produce candidates deterministically); Claude only ranks + phrases the bundle explanation shown at appointment creation/KVA. Keeps recommendations auditable; AI adds language, not facts.

### F5 — AI vehicle history analysis (Fahrzeug-Q&A) · **P2**
- **Value:** "Was wurde an der Bremse gemacht?" answered instantly at reception; pattern hints ("3× Batterie in 2 Jahren → Ruhestrom prüfen").
- **Implementation:** RAG-lite — vehicle timeline (service records, items, findings) serialized into context (small enough per vehicle; no vector DB v1); answers cite the underlying records (links). Read-only.

### F6 — Fahrzeugschein photo extraction · **P2 (quick win)**
- Photo of Zulassungsbescheinigung Teil I → Claude vision extracts plate, FIN, HSN/TSN, EZ → prefilled vehicle form (user confirms). Structured output with per-field confidence; low confidence → highlight for manual check.

### Explicitly later (Phase 4+): damage-photo assessment, predictive lead scoring, agentic parts ordering, voice agent for phone. Listed to keep ambition visible, cut to keep scope honest.

## 11.3 Rollout & quality

- Ship order: F1 → F6 → F3 → F2 → F4 → F5 (value ÷ effort).
- Every feature logs accept/edit/discard → per-feature acceptance-rate dashboard (super admin); prompts versioned in repo (`resources/ai/prompts/*.md`), eval snippets per prompt (golden inputs → expected properties) run in CI.
- Guardrails in every prompt: never invent prices/legal claims; German output; refuse out-of-domain requests.

## 11.4 Privacy (summary — full detail doc 20)

- Tenant-level AI opt-in toggle (off = features hidden). Data sent: minimum context, pseudonymized where quality allows (names → "Kunde", plates masked in F1/F3 templates where not needed). No training on our data per Anthropic API terms; DPA + subprocessor listing; AI calls logged in `ai_usages` without storing full payloads beyond 30-day debug window (configurable).

## 11.5 Acceptance highlights

- F1 returns a usable German invoice text (< 8 s streamed) from a 10-word mechanic note; acceptance rate target ≥ 60 % without edits after prompt tuning.
- Quota exhaustion at plan limit blocks with friendly upsell, never mid-generation data loss.
- `ai_usages` totals reconcile with Anthropic billing within 5 %.
- Kill switch (feature flag `ai_assistant`, global + tenant) hides all AI UI within one request cycle.
