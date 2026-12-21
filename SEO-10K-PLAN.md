# Plan: 10,000 Google impressions per month

**Written:** 30 Nov 2026
**Baseline source:** live Search Console pull, property `sc-domain:dashandots.com`, 31 Oct – 27 Nov 2026.
**Supersedes nothing.** Reads alongside `CONTENT-AUDIT-2026-11-15.md` (what to write),
`BACKLINK-AUDIT-2026-11-15.md` (why authority caps it) and `GEO-ANALYSIS.md` (evidence log).

---

## 1. The baseline, measured today

Last 28 days (31 Oct – 27 Nov), whole domain property including subdomains:

| Metric | Value |
|---|---:|
| Impressions | **1,752** |
| Clicks | 46 |
| CTR | 2.6% |
| Impressions/day | **62.6** |
| Monthly run rate | **~1,900** |

Growth by month (impressions): Sept 340 · Oct ~1,000 · Nov (1–27) **1,736**.
That is roughly a doubling per month, three months running.

**The target in plain arithmetic:** 10,000/month = **333/day**. That is **5.3×** the current rate.
At the observed doubling pace, 10K lands in **late February 2027**, not December.

What one month of hard execution can realistically produce:

| Month | Impressions/month | Condition |
|---|---:|---|
| December 2026 | 3,500 – 4,500 | Indexing fixed, hospital cluster live, 6 pages shipped |
| January 2027 | 6,000 – 7,500 | Guides indexed and maturing, demo cluster complete |
| February 2027 | **9,000 – 11,500** | 25+ pages holding KD≤25 terms, off-site signals live |

Publishing everything below inside December and calling it "this month" will not hit 10K,
because Google takes 4–10 weeks to settle a new page on a young domain. The plan is still
the same plan; only the date moves. Everything below is sequenced so December's work is
what February's number is made of.

---

## 2. Where the current 1,752 impressions actually come from

| Page | Impressions | Clicks | CTR | Position |
|---|---:|---:|---:|---:|
| `/demo/hrmx` | 733 | 9 | 1.2% | 4.2 |
| `/demo/hms` | 273 | 20 | 7.3% | 8.0 |
| `/` | 208 | 4 | 1.9% | 40.2 |
| `/services/web-mobile-apps/` | 103 | 0 | 0% | 43.5 |
| `/services/iot-embedded/` | 93 | 0 | 0% | 10.6 |
| `/demo/tms` | 89 | 7 | 7.9% | 6.8 |
| `/blog/agentic-ai-software-development` | 80 | 1 | 1.3% | 12.8 |
| `/demo/crm` | 77 | 1 | 1.3% | 5.1 |
| `/services/industry-systems/` | 49 | 4 | 8.2% | 6.2 |
| `/services/erp-development/` | 40 | 1 | 2.5% | 12.3 |
| `/services/hospital-management-system/` | **1** | 0 | 0% | 1.0 |
| `/services/manufacturing-erp/` | **5** | 0 | 0% | 16.8 |

Three facts settle the whole strategy:

1. **`hrmx` alone is 601 of 1,752 impressions (34%).** Position 3.7, CTR 1.16%. It is other
   companies' brand traffic. It inflates the impression count and cannot be converted.
   Keep it — it is free — but **never count it as progress**, and track a non-`hrmx` number
   in parallel. Of the 1,752, only **~1,150 are usable**.
2. **The site's one proven winning pattern is `<software category> demo`.** Every page that
   matches it ranks top-10 and clicks at 7–8%:
   `hospital management system demo` (41 imp, 12.2% CTR, pos 6) ·
   `transport management system demo` (pos 2.5, 50% CTR) ·
   `online transport management system demo` (18 imp, pos 5.7) ·
   `hms dashboard` (19 imp, pos 5.9) · `transport software demo` (13 imp, pos 10.1) ·
   `tms demo`, `hospital software demo`, `pms hms`, `pms tms` — all positions 5–10.
   This is a page type the domain can win **today**, at AS 2, with no new authority.
3. **The two newest, best-targeted pages are invisible.** `/services/hospital-management-system/`
   has **1 impression in 28 days** and `/services/manufacturing-erp/` has 5. These were built
   for the KD 8–19 hospital cluster (5,400/mo on the head term) and KD 15–20 manufacturing
   cluster. **They are not being served.** Until that is diagnosed, no amount of writing helps.

---

## 3. Impression arithmetic: what 10,000/month is made of

Impressions ≈ Σ (monthly search volume × share of page-one presence). So 10K/month needs
roughly **12,000–20,000 of combined monthly volume on queries where the site appears in the
top 10–20**. Verified volumes (India, pulled today) show why one lever cannot do it:

| Keyword (India) | Volume/mo | KD |
|---|---:|---:|
| crm demo | 260 | 38 |
| fleet management software india | 170 | 47 |
| erp demo | 140 | 47 |
| custom crm development company | 110 | — |
| transport management software india | 90 | 47 |
| hrms demo | 70 | — |
| erp software cost in india | 50 | 47 |
| hospital management software price in india | 50 | 51 |
| hospital management system demo | 30 | 46 |
| inventory / hotel / hospital-project demo | 10–30 each | — |

**The `demo` long-tails are tiny.** They are the best *clicks* on the site and the easiest
wins, but the whole demo cluster is worth maybe 600–900 impressions/month at full coverage.
The volume lives in the **category head and mid terms** from the Semrush India report already
on file: `hospital management system` 5,400 (KD 17), `hospital management software` 1,600 (KD 19),
`manufacturing erp software` 1,300 (KD 27), `manufacturing erp software india` 1,000 (KD 20),
`custom erp development` 720 (KD 22), `hospital management system software` 720 (KD 19),
`hospital billing software` 480 (KD 15), `hospital information management system` 880 (KD 19),
plus ten more at KD 8–19.

### The 10K decomposition

| Cluster | Target impressions/mo | How it gets there |
|---|---:|---|
| Hospital / HMS (service page + demo + 3 guides) | **3,500** | ~10,500 combined volume, KD 8–19, page-1 presence on half of it |
| Manufacturing + ERP + CRM development | **2,200** | ~4,600 combined volume, KD 15–28, page-1/2 presence |
| Transport, fleet, logistics (TMS) | **1,200** | `/demo/tms` already pos 6.8; add service page + guide |
| Demo-intent cluster (new pages: hotel, school, inventory, HRMS, POS) | **900** | 5 pages × 10–70/mo each, positions 3–8 |
| Informational guides (10–12 articles) | **1,200** | Each ranks for 20–80 incidental long-tails |
| Brand + homepage + `hrmx` drift | **1,000** | Already exists; GBP/LinkedIn/Clutch grow the brand half |
| **Total** | **~10,000** | |

Note the shape: **no single page gets you there, and the head terms are not winnable yet.**
It is 35–45 pages each holding 150–400 impressions.

---

## 4. The plan, in execution order

### Phase 0 — This week. Nothing else matters until these are answered.

These are diagnostics, not content. Each is under an hour.

1. **Search Console → Pages (indexing report).** Export it. The question is specifically:
   what is the state of `/services/hospital-management-system/` and
   `/services/manufacturing-erp/`? One impression in 28 days for a page targeting a
   5,400/mo KD-17 cluster is either *not indexed*, *indexed but not selected as canonical*,
   or *discovered and never crawled*. Each has a different fix. **This is the single highest-value
   hour of work in the whole plan** — it is 3,500 of the 10,000 impressions.
2. **URL Inspection → live test** on both URLs. Confirm Google fetches and renders them.
3. **Resolve the Googlebot 403 observation** recorded in `GEO-ANALYSIS.md`. A spoofed
   user-agent proves nothing, so check it the only way that counts: GSC live test plus
   hosting access logs filtered to verified Googlebot IPs. If a WAF rule is throttling real
   Googlebot, everything else on this list is wasted effort.
4. **Search Console → Manual Actions and Security Issues.** Two minutes. With 1,567 toxic
   PBN domains on the profile this must be confirmed clean before investing a quarter of writing.
5. **Upload the disavow file** (per `BACKLINK-AUDIT-2026-11-15.md` §4). It protects; it will
   not add impressions. Do it and stop thinking about it.
6. **Decide the KPI scope.** The property is `sc-domain:`, so `crm.`, `hrmx.` and
   `biloo.` subdomains are inside the number. Report the main host separately, and report
   **impressions excluding `hrmx`** as the real figure. Otherwise the 10K will be reached on
   paper by other companies' brand traffic.

### Phase 1 — Weeks 1–2. Harvest the pattern that already works.

The site ranks positions 2–8 for `<category> demo` queries with no authority. Exploit it
before anything harder.

1. **Five new demo-intent pages**, same template as `/demo/hms` and `/demo/tms`, each with a
   working demo and a category explanation:
   `/demo/hotel-management-system` (PMS — already referenced on industry-systems, no page) ·
   `/demo/hrms` (category-led, separate from the `hrmx` brand page) ·
   `/demo/inventory-management-system` ·
   `/demo/school-management-system` ·
   `/demo/pos-billing-software`.
   Each needs: H1 in category language, "what this software does", module list, "how to
   evaluate this demo" checklist, 4–6 FAQs, demo-access instructions, link to the matching
   service page. 700–1,000 words. These are cheap because the template, the FAQ system and
   the schema already exist.
2. **Give the seven brand-named demo pages a category entrance.** HRMX, Truckie, LloydWFM,
   Lloyd BA, Ghumantoo, TrustMeRecycle, NewGen ERP — 4,857 words currently aimed at strings
   nobody searches. Add to each: "What a `<category>` system does", "Who needs one",
   "Typical integrations", and a descriptive link to its service page. Do not rename the
   pages, do not touch the sales copy, do not chase the string `hrmx`.
3. **Harvest the near-miss queries already in the export.** These appear at positions 5–10
   with no dedicated heading anywhere: `hms dashboard` (19 imp, pos 5.9),
   `transport software demo` (13, pos 10.1), `hospital management system online demo`
   (9, pos 8.2), `evaluating hms solutions` (3, pos 16.3), `pms hms`, `pms tms`, `hrms ots`.
   Each becomes a real H2 or FAQ on the page already ranking for it. One afternoon's work.

Expected: **+600–900 impressions/month**, and these are the 7–12% CTR pages, so they carry
most of the click upside too.

### Phase 2 — Weeks 2–5. Fix the two pages that should be carrying the plan.

Assumes Phase 0 says they are indexable.

1. **`/services/hospital-management-system/`** is the most valuable URL on the site and the
   plan's single biggest line item. It exists at 1,519 words. It needs to be the best page in
   India on the subject: the KD 8–19 cluster language used naturally
   (`hospital management software india`, `hospital information management system`,
   `hospital billing software`, `smart hospital management system`,
   `best hospital management software`), a module-by-module breakdown (OPD, IPD, EMR, billing,
   pharmacy, lab, insurance/TPA), custom-vs-packaged decision criteria, a scope-based cost
   section, an implementation timeline, and a prominent link to `/demo/hms` (which already
   converts at 7.3%). Target 2,500–3,000 words.
2. **Three supporting hospital guides** — this cluster is deep enough to carry its own content
   hub, and it is the one place where the domain's authority is already sufficient:
   - "How to evaluate a hospital management system demo" (your best-converting query already)
   - "Hospital management system modules, explained" (OPD/IPD/EMR/pharmacy/lab/TPA)
   - "What hospital management software costs in India, and what drives the number"
3. **`/services/manufacturing-erp/`** — add `manufacturing erp software india` (1,000/mo,
   KD 20) and `erp for manufacturing industry in india` (210, KD 15) phrasing to headings.
   The page is written; it is missing the exact language.
4. **Internal linking.** Every demo links to its service page and back. Homepage links to the
   hospital page with a descriptive anchor. `/services/industry-systems/` becomes a genuine hub
   that passes to HMS, TMS, PMS. The homepage is at position 40.2 — it is not an authority
   source yet, but it is the only page with any, so point it somewhere specific.

Expected: **+2,500–3,500 impressions/month**, landing in January–February.

### Phase 3 — Weeks 3–10. The informational layer. Two per week, ten total.

Every one of these is grounded in a query already in the export or a KD score already measured.
1,500–2,000 words each. Each answers its question completely enough to be quotable, links to
one service page, one demo, and one contact path.

| # | Guide | Evidence |
|---|---|---|
| 1 | What a custom ERP costs in India, and what drives the number | `erp software cost in india` 50/mo; ERP page has 40 imp, 1 click |
| 2 | Custom ERP vs packaged ERP: how to decide | Comparison format; already half-written |
| 3 | Integrating a custom system with TallyPrime | Named in manufacturing FAQ; official Tally source already cited |
| 4 | Migrating from Excel to an ERP: preparation and reconciliation | Live research confirms the intent |
| 5 | GST e-invoicing: what the system must do | Regulatory topics age well and attract real links |
| 6 | Production job cards and BOM tracking on the shop floor | Manufacturing cluster support |
| 7 | ERP for window and door manufacturers | `erp window manufacturing` 4 imp pos 54.5, `erp for window manufacturers` pos 28, `window manufacturing erp` 8 imp — real, repeated, unanswered demand |
| 8 | Geofenced attendance: how it works and where it fails | HRMX's only genuinely searchable capability |
| 9 | What a transport management system does, and who needs one | `/demo/tms` at pos 6.8 with no service page behind it |
| 10 | How to choose a custom software development company in India | Bottom-of-funnel; also the page AI assistants quote |

Expected: **+1,200 impressions/month**, maturing over 8–12 weeks.

### Phase 4 — Continuous, starts week 1. Off-site, because on-site is already capped.

The backlink audit is unambiguous: **~25 real referring domains, Authority Score 2.** That is
the ceiling on every head term in §3. None of this is a writing task and none of it can be
done by code.

1. **Google Business Profile** — unclaimed. Cheapest entity signal available, and the reason a
   search for "dashandots technology gurugram" returns nothing about the company.
2. **LinkedIn company page** — verify the `sameAs` URLs in the Organization schema resolve to
   real, owned profiles. A wrong `sameAs` is worse than none.
3. **Clutch, GoodFirms, DesignRush** — with consistent name, address, phone and description.
4. **Client credit links** — the seven emails in `CLIENT-LINK-REQUESTS.md` are written and
   unsent. Five "Built by Dashandots" footer links from live client products outweigh all
   1,567 PBN links. Send them.
5. **Monthly backlink audit rerun**, so a second PBN blast is caught in weeks.

### What not to do

- **Do not chase `hrmx`.** 601 impressions of other companies' brand demand, 1.16% CTR.
- **Do not target the head terms yet**: `erp software` (KD 36), `hospital software` (KD 41),
  `erp development` (KD 40), `crm demo` (KD 38), `fleet management software india` (KD 47).
  These are exactly why the service pages sit at positions 40–90 today. Ceiling stays at **KD 25**
  until there are 50+ real referring domains.
- **Do not action the Semrush "To Create" list** (`whatsapp file`, `mumbai bus app`,
  `best crm for small business`). It is the clients' audiences, derived from the demo pages.
- **Do not buy links, add more schema, or revise `llms.txt` again.** The technical layer is done.
- **Do not write 40 thin pages to inflate the count.** 17 of 28 existing pages are already
  under 700 words; adding more of those is what produces 0% CTR at position 43.

---

## 5. How to tell if it is working

Review weekly. Four numbers, same property scope every time:

1. **Impressions excluding `hrmx`** — the real baseline. Today: **~1,150/28 days**.
   Milestones: 2,500 (end Dec) · 5,000 (end Jan) · 9,000 (end Feb).
2. **Count of queries with ≥10 impressions.** Today: 14. This is the breadth number, and
   breadth is what 10K is made of. Target 60+.
3. **Impressions on the hospital cluster** (`/services/hospital-management-system/` +
   `/demo/hms` + the three guides). Today: 274. Target 3,500.
4. **Clicks.** Today 46/month. The demo pages click at 7–8%; if impressions grow while CTR
   falls below 2%, the growth is junk brand traffic and should not be celebrated.

Pull these with page-filtered GSC exports, not the aggregate tabs — aggregate query and page
tabs cannot be joined, which is what made every earlier attribution in this repo provisional.

---

## 6. The honest summary

10,000 impressions is reachable, and the route is already visible in the data: the site wins
`<category> demo` queries at position 2–8 with no authority, and it owns an unclaimed KD 8–19
hospital cluster worth ~10,500 searches a month. Those two facts are worth 4,500 impressions
between them.

It will not happen inside December, because the two pages built for the biggest cluster are
currently serving **6 impressions between them** and nobody has yet established why. That
diagnosis is Phase 0 and it is an hour of work in Search Console.

The number itself is also worth less than it looks. 10K impressions at the site's current
2.6% CTR is 260 clicks a month. The same 10K reached through the demo-intent and hospital
pages, which click at 7–8%, is 700–800. **Build for the second kind.**
