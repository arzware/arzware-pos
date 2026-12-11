# Arzware POS — Design System

The Arzware identity, extended from the website into operational software. **Nothing here is invented:** brand values come from the arzware.net design system (`public/assets/styles.css` in `github.com/arzware/arzware`) and from the master logo. Adaptations for a dense, all-day work tool are marked *app*.

## 1. The rules that matter

1. **Paper grounds, lagoon ink, saffron as the only "act" colour.** (arzware.net)
2. Primary actions are **ink** (`#0f2427`) with white text — as on the website.
3. **Saffron** (`#ffb23f`) marks the one thing to do or the current place: the POS checkout button, the POS quick action, the current menu item, the active tab. One saffron action per screen.
4. **Never white text on saffron** (1.8 : 1). Saffron always carries ink.
5. **Never coral as text** (2.7 : 1). Danger text is `#b83a28`.
6. Status is never colour-only: every badge carries its word (Paid, Partial, Unpaid…).
7. Numbers are always tabular (see §4).
8. Flat surfaces. Shadows only on things that float (menus, dialogs, the command palette).
9. No gradients, no hover scaling, no pulsing. Motion only confirms an action.

## 2. How it is built

```
public/arzware/
├── css/arzware-fonts.css    @font-face — self-hosted, no external requests
├── css/arzware-tokens.css   every value: colour, type, space, shape, elevation, motion, layers (light + dark)
├── css/arzware-theme.css    maps Bootstrap 5.3, Rocker and the plugins onto the tokens
├── js/arzware-ui.js         command palette, Chart.js defaults
├── fonts/                   DM Sans, Sora, IBM Plex Sans Arabic (+ OFL licences)
├── vendor/boxicons/         self-hosted icon font (MIT)
└── brand/                   logo assets (§5)
```

- **No build step.** Plain CSS loaded last in `resources/views/layouts/head.blade.php`, so it re-skins all 300+ existing views without touching their markup. Edit the CSS, reload.
- **Specificity strategy.** Rocker's dark stylesheet uses selectors like `html.dark-theme .card` (0,2,1). Theme rules are written as `:is(html, html.dark-theme) .card`, which carries the same specificity in both modes, so a single token-driven rule serves light and dark and wins by load order.
- **Dark mode** = the same rules with the tokens redefined under `html.dark-theme`.
- **Tailwind bridge.** `tailwind.config.js` exposes the same variables (`bg-arz-surface`, `text-arz-muted`, `rounded-arz-md`…). Any new Tailwind-built component inherits the system, dark mode included.
- **Rocker's bootstrap-extended.css** sets button colours directly (not through `--bs-btn-*`); the theme maps Bootstrap's own variables back onto the real properties for every standard variant.

## 3. Colour

### Brand (constant)

| Token | Value | Use |
|---|---|---|
| `--arz-ink` | `#0f2427` | Text, primary actions, navigation |
| `--arz-ink-2` | `#3b5255` | Secondary text |
| `--arz-ink-3` | `#5a6e70` | Muted text |
| `--arz-lagoon-700` | `#1c3a3e` | Primary hover |
| `--arz-saffron` | `#ffb23f` | The act colour |
| `--arz-saffron-hover` | `#f3a52c` | |
| `--arz-saffron-deep` | `#8f5a00` | Saffron as text on light grounds |
| `--arz-coral` | `#ff6f5b` | Accents (notification count) — never text |
| `--arz-violet` / `--arz-violet-deep` | `#6d5dfc` / `#5b3fd6` | Links, focus rings, information |
| `--arz-paper` / `--arz-paper-warm` | `#ffffff` / `#f4f6f5` | Surfaces / app canvas |
| `--arz-line` | `#e1e6e5` | Separators |

**Logo palette** (sampled from the master logo; brand artwork only, never interface state): navy `#012844`, coral `#f0696a`, orange `#fe9336`, purple `#8367ae`. The website's UI palette is the digitally tuned version of these.

### Semantic (switch with the theme)

| Token | Light | Dark |
|---|---|---|
| `--arz-bg` | `#f4f6f5` | `#0a1719` |
| `--arz-surface` | `#ffffff` | `#102326` |
| `--arz-surface-2` (zebra, wells) | `#f8faf9` | `#13292d` |
| `--arz-surface-sunken` (table heads, read-only) | `#eef2f1` | `#0c1c1f` |
| `--arz-surface-hover` | `#e9eeed` | `#173236` |
| `--arz-border` | `#e1e6e5` | `#21383b` |
| `--arz-border-input` (3 : 1 — WCAG 1.4.11) | `#7a8c8b` | `#5d797c` |
| `--arz-text` / `-2` / `-muted` | ink / ink-2 / ink-3 | `#e8eeed` / `#b8c7c6` / `#8fa5a4` |
| `--arz-primary` / `--arz-on-primary` | ink / white | `#e8eeed` / ink |
| `--arz-accent` / `--arz-on-accent` | saffron / ink | saffron / ink |
| `--arz-success` (+ `-soft`) | `#13795b` | `#4cc79a` |
| `--arz-warning` (text) / `-solid` | `#8f5a00` / saffron | `#ffc46b` / saffron |
| `--arz-danger` (+ `-soft`) | `#b83a28` | `#ff8a78` |
| `--arz-info` (+ `-soft`) | `#5b3fd6` | `#b3a8ff` |
| `--arz-link` / `--arz-focus` | `#5b3fd6` / `#5b3fd6` | `#b3a8ff` / saffron |

Status colours are functional, not brand: tuned to the palette and to AA.

### Contrast (WCAG 2.2)

| Pair | Ratio | |
|---|---|---|
| Ink on paper | 16.1 | AA |
| Muted (ink-3) on warm paper | 4.96 | AA |
| White on ink (primary button) | 16.1 | AA |
| Ink on saffron (act button) | 8.98 | AA |
| White on saffron | 1.80 | **forbidden** |
| Coral on paper | 2.74 | **never as text** |
| Saffron-deep on paper | 5.78 | AA |
| Violet-deep link on paper | 6.72 | AA |
| Success `#13795b` on paper / white on success | 5.37 | AA |
| Danger `#b83a28` on paper | 5.72 | AA |
| Input border `#7a8c8b` on paper | 3.53 | AA non-text |
| Dark: text on surface / muted on surface | 13.9 / 6.3 | AA |
| Dark: input border `#5d797c` on surface | 3.48 | AA non-text |

## 4. Typography

| Role | Family | Source |
|---|---|---|
| Text | **DM Sans** (variable 100–1000) | arzware.net body face |
| Display (titles, figures) | **Sora** (variable 100–800) | arzware.net display face |
| Arabic | **IBM Plex Sans Arabic** (400–700) | arzware.net's declared Arabic fallback |
| Numerals | **Arzware Numerals** | see below |

All self-hosted (`public/arzware/fonts`, SIL OFL 1.1), split with `unicode-range` so Arabic files load only when Arabic text appears.

**Arzware Numerals.** Neither brand face has tabular figures (no `tnum` feature; DM Sans digit widths vary from 312 to 684 units), so prices and totals would not align. IBM Plex Sans Arabic's Latin digits are all exactly 600 units wide at every weight. `arzware-fonts.css` registers those ten digits alone as "Arzware Numerals" and puts it first in every stack: every figure in the product aligns in columns, while letters stay DM Sans / Sora. No view needed changing.

**Scale (app).** 11 · 12 · 13 · **14 (body)** · 16 · 18 · 22 (page titles) · 28 (key figures) · 36 (amount due). Body tracking 0; display −0.02 em; labels uppercase +0.06 em. Arabic: no negative tracking.

**Case.** Sentence case for titles and buttons (card titles previously forced uppercase are reset).

## 5. Logo

Derived from the master logo (`brand/arzware-logo-master.png`) by [`tools/brand/make_brand_assets.py`](../tools/brand/make_brand_assets.py) (`python3 tools/brand/make_brand_assets.py <master.png> public/arzware/brand`): every pixel is modelled as ground + one solid brand colour, so edges keep their anti-aliasing and shapes stay fully opaque.

| File | Use |
|---|---|
| `arzware-logo.png` | Full lockup (mark over wordmark) |
| `arzware-mark.png` | Mark — sidebar, POS bar, sign-in |
| `arzware-mark-on-dark.png` | Mark on dark grounds: the navy shape becomes white (navy disappears on ink) |
| `arzware-lockup-horizontal(-white).png` | Mark + wordmark, as in the arzware.net header |
| `arzware-wordmark(-white).png` | Wordmark alone |
| `favicon.ico`, `favicon-16x16.png`, `favicon-32x32.png`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png` | Icons |

**Product vs. business.** The Arzware mark is the product's identity (sidebar, sign-in, favicon). A business's own logo and details (Settings → Company) appear on its invoices and receipts. An installation that uploads its own app logo replaces the product mark in the interface; nothing on printed documents changes.

## 6. Space, shape, elevation, motion, layers

- **Space:** 4 px base — 4, 8, 12, 16, 24, 32, 48, 64 (`--arz-space-1…8`), identical to the website.
- **Radius (app — tighter than the website's 12 / 24 px for density):** 4 (`xs`), **6 (buttons, inputs)**, **8 (cards, menus, tables)**, 12 (dialogs, palette), pill (counts, chips).
- **Elevation:** surfaces flat with a 1 px line; `shadow-2/3` only for dropdowns, dialogs, toasts, the palette.
- **Motion:** `cubic-bezier(.2,.8,.2,1)` (website), 120 / 180 / 240 ms; zero under `prefers-reduced-motion`.
- **Layers:** Bootstrap's scale, named (`--arz-z-dropdown` 1000 … `--arz-z-palette` 1100).
- **Breakpoints:** Bootstrap 5 — 576 / 768 / 992 / 1200 / 1400.

## 7. Components covered by the theme

Buttons (every Bootstrap variant + `arz-btn-accent`), inputs, selects, input groups, checkboxes / switches, Select2, jQuery UI autocomplete, Flatpickr, tables and DataTables (sorting, selection, processing, pagination), badges and the soft status tints used by the list screens, alerts, dropdowns, modals, tabs and pills, tooltips, popovers, iziToast, SweetAlert, the Rocker shell (sidebar, topbar, footer, breadcrumbs, page loader), dashboard metric cards, the POS terminal, the sign-in screen, the command palette.

**Command palette** — `Ctrl/Cmd + K` or the search field in the top bar. It indexes the navigation the server already rendered, so it can only offer pages the signed-in role may open; the server still authorises every request. Keyboard: ↑ ↓ Enter Esc. ARIA combobox / listbox.

## 8. RTL

Logical properties throughout (`margin-inline-start`, `border-inline-end`…); the current-item marker flips sides; Arabic uses IBM Plex Sans Arabic with no negative tracking. Verified in Arabic on the dashboard, lists and POS.

## 9. Building a new screen

- Use Bootstrap classes; the theme does the rest. Don't add colours — use tokens (`var(--arz-…)`) or the Tailwind `arz-*` names.
- One `arz-btn-accent` per screen, for the action that completes the job.
- Right-align numeric columns (`text-end`); figures are tabular automatically.
- Give every icon-only control an `aria-label`.
- Check it in Arabic and in dark mode before calling it done.

## 10. Known gaps

- Printed documents (invoices, receipts) keep their own templates; a branded default template is on the roadmap.
- Other charts (reports) keep their original dataset colours; the dashboard charts use the flat Arzware palette (violet = sales, saffron = purchases).
- The web installer keeps its own layout.
