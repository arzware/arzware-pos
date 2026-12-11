# Licensing & third-party components (internal)

> Internal engineering note, not legal advice. Have the licence position confirmed before Arzware POS is sold or hosted for clients.

## 1. Commercial components this product is built on

| Component | Author / source | What it is here |
|---|---|---|
| **Delta — POS, Inventory & Accounting** | Creatantech, CodeCanyon item 51635135 | The application itself: controllers, models, migrations, most views and JavaScript |
| **Rocker Admin** | codervent, ThemeForest | The Bootstrap 5 admin template under `public/assets` (CSS, JS, plugins) |
| Laravel installer fork | `github.com/askaralimkndr/LaravelInstaller` (dev-master) | Web installer; asks for an Envato purchase code |

Envato licences are per **end product**. Per Envato's own terms (checked December 2026):

- Both the Regular and the Extended licence cover **one single end product**; each additional end product needs its own licence.
- The Extended licence allows that single end product to be **sold**; the Regular licence covers an end product that end users are not charged for.
- When an item is licensed to build a product **for a client**, the licence transfers to that client with the product.

Sources: [Envato licence FAQ](https://help.market.envato.com/hc/en-us/articles/115005593363), [Extended licence](https://themeforest.net/licenses/extended), [Regular licence](https://themeforest.net/licenses/regular).

**Questions to answer before selling Arzware POS:**

1. Who bought the Delta and Rocker licences used for this code — IMAA or Arzware — and which tier?
2. If they were bought for IMAA's deployment, they belong to IMAA's end product and do not cover an Arzware product.
3. Each business that receives an Arzware POS installation is likely a separate end product → a separate licence for each (Extended where the business or its customers are charged).
4. The installer's purchase-code step is the vendor's licence mechanism and has been left in place.

Until this is settled, keep `arzware/arzware-pos` **private** (it is) — redistributing the item's source is not permitted under the standard licences.

## 2. What the rebrand changed, and what it did not

- **Removed:** vendor marketing and demo links in the interface (CodeCanyon "Buy Now", the vendor documentation link), vendor demo data (company "The Quick Shop, Bangalore", the third-party sponsor banner) and the "DeltaApp" / "IMAA" product names.
- **Kept:** every copyright and licence header inside third-party files (`public/assets`, `public/custom/libraries`, `vendor/`). None of these was edited.
- Envato does not require crediting the author inside the end product; this note is the internal record of provenance.

## 3. Open-source components added in this modernisation

| Component | Licence | Location |
|---|---|---|
| DM Sans | SIL OFL 1.1 | `public/arzware/fonts/OFL-DMSans.txt` |
| Sora | SIL OFL 1.1 | `public/arzware/fonts/OFL-Sora.txt` |
| IBM Plex Sans Arabic | SIL OFL 1.1 | `public/arzware/fonts/OFL-IBMPlexSansArabic.txt` |
| Boxicons 2.1.4 (self-hosted copy) | MIT | `public/arzware/vendor/boxicons/LICENSE` |

OFL fonts may be bundled and redistributed with software; they may not be sold on their own.

## 4. Open-source components already present (unchanged)

Laravel and its packages (MIT), spatie/laravel-permission, spatie/laravel-backup, spatie/db-dumper (MIT), yajra/laravel-datatables (MIT), stancl/tenancy (MIT), mPDF (GPL-2.0-only — check obligations if the product is distributed rather than hosted), DomPDF (LGPL-2.1), PhpSpreadsheet (MIT), Twilio and Vonage SDKs (MIT), Bootstrap, jQuery, DataTables, Select2, Chart.js, flatpickr, SweetAlert, metisMenu, pace, numbro, pdfmake, html2canvas, flag-icons (MIT). Full list: `composer.lock`, `package-lock.json`, and the headers in `public/assets` and `public/custom/libraries`.

> **mPDF is GPL-2.0-only.** Hosting the application for clients does not distribute it; handing clients an installable copy does. Review this before any on-premise sale.
