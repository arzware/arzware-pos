# Roadmap & status

Status against the Arzware POS modernisation brief (sections 03–27). **Done** = implemented and verified · **Partial** = part implemented, rest listed · **Blocked** = needs a decision or input before work can start · **Proposed** = not started.

## Next, in order

| Priority | Work | Why first |
|---|---|---|
| **P0** | Settle the licence position ([`LICENSING.md`](LICENSING.md)) | Selling the product without it is a legal risk, not a technical one |
| **P0** | Deploy this release with the runbook (incl. `route:clear`, CLI backup first) | Closes F-01…F-05 in production |
| **P0** | **Server-side pricing & discount enforcement** (F-06): one `SalePricingService` that recomputes every line (price, discount type, tax inclusive/exclusive, round-off, carrier charge, currency) from the database and rejects mismatches; discount / below-MSP / above-MRP permissions enforced on the server; tests for each tax mode | A cashier can currently set any price or total |
| **P0** | XSS sweep (F-07): 44 `rawColumns` endpoints, 82 jQuery template appends — escape by default | Any user who can name an item or a customer can attack an admin |
| **P1** | Platform upgrade plan (F-25): Laravel 10 → 11/12, PHP 8.3; vendor or replace the installer fork (F-26) | Laravel 10 receives no security fixes |
| **P1** | Localisation for Lebanon / UAE / KSA (F-13): VAT model, chart-of-accounts template, remove Indian GST defaults from new installs, Arabic completeness (F-24), Arabic-Indic digit option | The tax layer is Indian today |
| **P1** | Business-flow regression tests: sale, return, purchase, stock transfer, payment, cash close, P&L / trial balance consistency | Needed before touching financial code |
| **P2** | Dashboard KPIs from validated records (§07), printed invoice template (§09), POS three-zone redesign + keyboard map (§08), table controls (§13) | Product polish |
| **P3** | Multi-tenancy decision (§15) | Architectural; see below |

## Section by section

| § | Area | Status | Delivered / remaining |
|---|---|---|---|
| 03 | Brand research | **Done** | Tokens taken from the arzware.net source (`styles.css`), fonts and logo assets; logo colours sampled from the master |
| 03 | System audit | **Done** | [`AUDIT.md`](AUDIT.md): architecture, inventory, 26 findings with evidence |
| 04 | Design philosophy | **Done** for the shell | No gradients, no hover scaling, flat surfaces, one act colour, tabular figures |
| 05 | Design tokens | **Done** | `arzware-tokens.css`, light + dark, Tailwind bridge |
| 05 | Typography | **Done** | DM Sans / Sora / IBM Plex Sans Arabic, Arzware Numerals, scale |
| 05 | Component library | **Partial** | All existing Bootstrap / plugin components themed; command palette new. Not built: date-range picker, skeletons, designed empty / error states, side panels |
| 06 | Sidebar | **Done** | Business-function groups, permission-aware labels, saffron current marker. Remaining: tooltips in collapsed mode |
| 06 | Top bar | **Partial** | Search / palette, quick actions, notifications, language, theme, profile. Business and branch selectors: blocked by single-tenancy (§15); a warehouse selector is possible |
| 06 | Command palette | **Done** | `Ctrl/Cmd + K`, role-scoped by construction |
| 07 | Executive dashboard | **Partial** | Re-skinned, brand charts. KPIs listed in the brief (net sales, gross profit, receivables / payables, inventory valuation, period comparison, global filters): **proposed** — must come from validated ledger queries, not front-end sums |
| 08 | POS terminal | **Partial** | Re-skinned, single checkout action, touch heights, dark mode. **Already in the backend:** barcode search, hold (pending sales), multiple payment types, change calculation, customer lookup, receipt printing, close cash, calculator, product sorting. **Missing:** keyboard shortcut map, crash recovery of an open sale, server-enforced price override (F-06), shift reconciliation report |
| 09 | Sales & invoices | **Partial** | Re-skinned lists and forms; "Supplier" mislabels fixed. Printed invoice template redesign (tenant-branded): proposed |
| 10 | Inventory & warehouses | **Partial** | Re-skinned. Safeguards on manual adjustments: proposed |
| 11 | Purchasing | **Partial** | Re-skinned |
| 12 | Accounting | **Partial** | Re-skinned. Integrity review of `AccountTransactionService`, decimal-safe arithmetic in JS (currently floats), period locking: proposed |
| 13 | Data tables | **Partial** | Themed; server-side pagination already in place (yajra). Column visibility, density, saved views, mobile card view: proposed |
| 14 | Reporting | **Partial** | Grouped under Intelligence, themed. Metric definitions on each report, removal of CDN scripts on two report pages (F-18): proposed |
| 15 | Multi-tenancy | **Blocked** | Not active in the code (F-12). Decide: one installation per business (today, simplest, isolates data physically) or enable `stancl/tenancy` (large project: tenant scoping on every model, cache, file storage, queue, export) |
| 16 | Authentication & security | **Partial** | Sign-in redesigned; F-01…F-05, F-08, F-11, F-15…F-17 fixed; backup audit log. Open: F-06, F-07, MFA, rate limits beyond sign-in, audit trail for financial edits |
| 17 | Notifications | **Partial** | Low-stock dropdown themed and secured. Notification centre and preferences: proposed |
| 18 | Localisation & accessibility | **Partial** | Arabic / RTL verified; new strings translated; AA contrast; focus rings; correct `lang`. Open: F-13 (tax), F-24 (hardcoded strings). **No country tax or e-invoicing compliance is claimed** |
| 19 | Responsive | **Partial** | Verified at 1440 / 1024 / 390 px. Mobile table alternative: proposed |
| 20 | Loading / empty / error states | **Proposed** | Existing states are themed only; Laravel error pages not yet branded |
| 21 | Branding | **Done** | Name, logos, favicons, titles, sign-in, mail header, installer copy, defaults, seeders, docs. Printed documents keep each business's branding by design |
| 22 | Architecture constraints | **Done** | Stack kept (Laravel / Blade / Bootstrap); no framework rewrite; no new PHP dependencies |
| 23 | Performance | **Partial** | Baseline measured; per-view query fixed (POS 170 → 28). Index review, report query profiling: proposed |
| 24 | Testing | **Partial** | Test-safety guard; `Arzware` suite (14 tests). Business-flow tests: P1. Legacy Breeze tests (20 failing) to be replaced |
| 25 | Phased plan | This document |
| 27 | Definition of done | **Not met** | Open P0 items above, by design of this first release |

## Deliverables (§26)

| # | Deliverable | Status |
|---|---|---|
| 1 | Revamped application | Partial — branding, shell, all screens re-skinned; deeper module work open |
| 2 | Centralised design system | Done |
| 3 | Component library | Partial |
| 4 | Administration workspace | Partial (navigation, palette, theme) |
| 5 | POS terminal | Partial |
| 6 | Commercial & financial modules | Partial (visual) |
| 7 | Responsive layouts | Partial |
| 8 | English & Arabic | Partial (RTL verified; some strings hardcoded) |
| 9 | Security & multi-tenancy validation | Security partial; multi-tenancy blocked |
| 10 | Automated regression tests | Partial (14 targeted tests) |
| 11 | Architecture documentation | Done (`AUDIT.md`) |
| 12 | Design system documentation | Done (`DESIGN-SYSTEM.md`) |
| 13 | Installation & deployment docs | Done (`README.md`, `DEPLOYMENT.md`) |
| 14 | Changelog | Done (`CHANGELOG.md`) |
| 15 | Outstanding issues report | Done (this file, `AUDIT.md` §5) |
