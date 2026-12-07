# Product Release Roadmap: Sept 2026 - Mar 2027 (Q3/Q4 2026 + Q1 2027)

**Target Plugin:** PDF Invoice and Packing Slip for WooCommerce (`wpwing-pdf-invoice-packing-slip-for-woocommerce`)
**Current Baseline:** v1.15.0 shipped 07-09-2026 (Shipping Label document type)
**Release Cadence:** Biweekly (every 2 weeks) September - December 2026, tapering to monthly January - March 2027. 7-month runway: 07-09-2026 to 29-03-2027.
**Core Objective:** Free Growth & Directory Health only, this cycle. Close remaining free-tier document parity gaps against WP Overnight, WebToffee, and Challan - e-invoicing is the largest of those gaps. Maintain current WordPress/WooCommerce compatibility declarations; deliver on the public readme.txt roadmap commitment to protect 5-star ratings.

**No Pro launch this cycle.** Pro development (Proforma advanced logic, Credit Notes, licensing, filtered export, cloud sync, multilingual, column customizer) continues as an unscheduled background track - see Section 5. There is no v2.0.0 milestone, no BFCM-anchored launch, and no commercial campaign date committed in this document.

---

## 1. Strategic Principles

- **E-invoicing is the real parity gap:** WP Overnight's *free* plugin (300k+ installs) already ships UBL 2.1, Peppol BIS 3.0, CII D16B, Factur-X 1.0, and ZUGFeRD 1.0/2.0. WebToffee's free plugin ships UBL/XML. France requires every business to *receive* e-invoices from 01-09-2026 and French SMEs to *issue* from September 2027, five months past this runway; Germany has required reception since 2025. Structured-format export is therefore the highest-value free-tier work in this cycle, and the feature most likely to anchor a future Pro tier.
- **The Proforma Solution:** The public `readme.txt` roadmap section promises "Proforma Invoice generation" with no free/pro split stated. Gating Proforma entirely behind Pro (its current state, `src/pro/includes/class-wcpdf-proforma.php`) risks community backlash - R4 ships a free-tier Proforma regardless of Pro launch timing.
- **Directory Freshness:** Regular releases signal an actively maintained plugin, but cadence must not outpace real QA capacity - biweekly with a docker `verify` pass and a green test suite per release, tapering to monthly in 2027.
- **Harden before the spike, not during it:** Black Friday (27-11-2026) / Cyber Monday (30-11-2026) drive a real order-volume spike for every store running the *free* plugin - bulk PDF generation, high-throughput email attachments. That hardening ships in R6 (23-11-2026), four days ahead of the spike. R7 (07-12-2026) is a patch-only window with no scheduled feature scope.
- **Pricing Ladder (reference only, not committed to this cycle):** Verified competitor positions as of September 2026 - Challan Pro $49/yr (entry tier $29, lifetime $196), WebToffee $69/yr, WooCommerce.com $79/yr, WP Overnight €69/yr single site (€139/3 sites, €279/25 sites). The earlier $49/$89/$169 ladder in this document assumed a WP Overnight ceiling of €99 and would land a single-site license exactly on Challan Pro rather than between the tiers. Re-derive the ladder when a Pro launch is actually scheduled; do not ship the old numbers.

---

## 2. Release Overview (12 releases, free-tier only)

| # | Date (Mon) | Target Version | Primary Scope & Headline Feature |
| :-- | :--- | :--- | :--- |
| R1 | 07-09-2026 | v1.15.0 | **Shipped.** Shipping Label document type |
| R2 | 21-09-2026 | v1.16.0 | **Shipped.** Item tables (thumbnails, SKU/Weight) + migration/email attachment safety fixes |
| R3 | 12-10-2026 | v1.17.0 | **Shipped.** Dynamic filename tokens + order column + guest access & hook isolation |
| R4 | 26-10-2026 | v1.18.0 | **Shipped.** Free Proforma Invoice + free/Pro proforma architecture split |
| R5 | 09-11-2026 | v1.19.0 | **Shipped.** Free UBL 2.1 XML export + Factur-X feasibility spike completed |
| R6 | 23-11-2026 | v1.20.0 | **Shipped.** BFCM throughput & merge memory bounds + PDF storage retention & hygiene |
| R7 | 07-12-2026 | v1.21.0 | **Shipped.** Community customization quick-wins (packing slip shipping address fix, logo alignment, `{order_number}` token, packing slip preview), online doc links & WordPress.org Live Preview blueprint |
| R8 | 21-12-2026 | v1.22.0 | "Pay Now" link + static attachment (1) + address display mode & brand color customizer |
| R9 | 11-01-2027 | v1.23.0 | **E-invoicing phase 2:** Compliance-grade UBL / German XRechnung profile |
| R10 | 08-02-2027 | v1.24.0 | PHP 8.1+ floor bump + Dompdf 3.x upgrade + PHP 8.4 / WC 11.4 readiness |
| R11 | 08-03-2027 | v1.25.0 | Custom checkout fields display + Document label customizer + Invoice Summary CSV export |
| R12 | 29-03-2027 | v1.26.0 | Year-in-review polish + Pro launch gate (conditioned on active installs >= 300-500) |

No release is scheduled for 28-12-2026 - holiday freeze week.

**Revision 4 (12-10-2026):** R3 slipped one week from 05-10-2026 and ships today. R4-R8 move back one week each to keep the biweekly gap. The holiday freeze absorbs the slip, so R9-R12 dates are unchanged.

**Revision 5 (28-11-2026):** Incorporate community review & support feedback (Volker Forster & Mohsin Alam tickets). Absorbs customization quick-wins into R7 (packing slip address fix, logo alignment, `{order_number}` format token, packing slip preview), schedules document layout & brand color controls in R8, and expands R11 tax overrides into a comprehensive document label customizer. No release dates shifted.

**Slack warning:** R7 is the only pure buffer slot left in the cycle. E-invoicing consumed the Jan-Feb buffer sprints the previous revision protected. If two features slip, the Jan-Mar dates move; do not absorb slippage by cutting the `verify` pass.

---

## 3. Detailed Implementation Plan

### September - October 2026

#### R1 - 07-09-2026 - v1.15.0: Shipping Label Document Type - SHIPPED
- Delivered in [`src/includes/class-wpwing-wcpdf-shipping-label.php`](../src/includes/class-wpwing-wcpdf-shipping-label.php) (`WPWing_WcPdf_Shipping_Label extends WPWing_WcPdf_Document`), wired into the same 6 places `delivery` touches: `class-wpwing-wcpdf-plugin.php`, `class-wpwing-wcpdf-admin.php`, `class-wpwing-wcpdf-orders-list.php`, `class-wpwing-wcpdf-settings.php`, `class-wpwing-wcpdf-wc-hooks.php`, plus `src/templates/default/shipping_label/` and `src/templates/modern/shipping_label/`.
- Note the template directory convention is `shipping_label` (underscore), matching the document type key. Follow it for new document types.
- Shipped without a bug-fix or hardening entry in the changelog, against the Section 4 rule. Hold the next release to it.

#### R2 - 21-09-2026 - v1.16.0: Item Table Rendering & Safety Hardening - SHIPPED
- Setting toggle to render product featured-image thumbnails inside Invoices, Packing Slips, Delivery Notes, and Shipping Labels.
- Automatic image downscaling and dimension caching to prevent Dompdf memory exhaustion - test on a 128M PHP `memory_limit` environment.
- Dimension selector (32x32, 48x48, 64x64).
- Column visibility checkboxes for SKU and Weight. Bundled here because both features edit the same item-table template partials; splitting them means touching that code twice.
- **Hardening / Bug Fixes (satisfies Section 4 Changelog Rule):**
  - **Decouple migration versioning (P0):** Replace `WPWING_WCPDF_VERSION` in `WPWing_WcPdf_Migration::maybe_run()` with an independent `DB_VERSION = 1` constant. Fixes unindexed table-wide `UPDATE` queries on `wp_postmeta` and `wc_orders_meta` firing on every minor plugin update.
  - **Respect free-order email setting (P1):** Ensure `WPWing_WcPdf_Wc_Hooks::attach_document_to_email()` checks `invoice_disable_free_orders` before generating and attaching an invoice to transactional emails.
  - **Advisory lock safety (P2):** Wrap invoice counter increment in `WPWing_WcPdf_Invoice::get_new_invoice_number()` in `try { ... } finally { $wpdb->query( ... RELEASE_LOCK ... ); }` to prevent deadlock if option saving fails.
  - **CI suite expansion:** Add `phpunit`, `phpstan`, and frontend linters to `.github/workflows/ci.yml`.

#### R3 - 12-10-2026 - v1.17.0: Dynamic Filename Patterns & Order Column
- Token-based filename formatting setting supporting `{{doc_type}}`, `{{order_number}}`, `{{invoice_date}}`.
- Invoice Number column on the standard WooCommerce orders list, via the existing `class-wpwing-wcpdf-orders-list.php`.
- **Not** the WooCommerce Analytics report column from the previous revision. Analytics is a React/`@wordpress/data` surface and this repo's asset pipeline is sass + terser only (`build:css`, `build:js` in `package.json`) with no `@wordpress/scripts`, JSX, or bundler. That item is a toolchain adoption, not a half-release feature; revisit it as its own release if demand justifies the build-system cost.
- **Hardening / Bug Fixes (satisfies Section 4 Changelog Rule):**
  - **Safe template hook cleanup (P1):** Refactor `WPWing_WcPdf_Document::flush_template()` to unhook only internal plugin callback instances instead of `remove_all_filters()`, preventing the erasure of third-party custom hooks during batch generation.
  - **Guest order authorization (P2):** Add WooCommerce `order_key` verification to `user_can_manage_order()` and `WPWing_WcPdf_Shortcodes` so guest buyers can download invoices on the Order Received (Thank You) page.

#### R4 - 26-10-2026 - v1.18.0: Free Proforma Invoice + Architecture Split - SHIPPED
- Delivered in [`src/includes/class-wpwing-wcpdf-proforma.php`](../src/includes/class-wpwing-wcpdf-proforma.php) (`WPWing_WcPdf_Proforma extends WPWing_WcPdf_Document`), wired into `class-wpwing-wcpdf-plugin.php`, `class-wpwing-wcpdf-admin.php`, `class-wpwing-wcpdf-orders-list.php`, `class-wpwing-wcpdf-settings.php`, `class-wpwing-wcpdf-wc-hooks.php`, plus `src/templates/default/proforma/` and `src/templates/modern/proforma/`.
- Architecture split: `WPWing_WcPdf_Pro_Proforma` in Pro add-on decorates free base class, with auto-conversion on payment and fallback when Pro is inactive.
- Free: Proforma selectable for "Pending payment" / "On-hold" orders, prominent "PROFORMA INVOICE" banner and complete order line items with totals.
- **Hardening / Bug Fixes (satisfies Section 4 Changelog Rule):**
  - **ZipArchive open safety (P1):** Use `ZipArchive::CREATE | ZipArchive::OVERWRITE` in `WPWing_WcPdf_Orders_List::stream_zip()` to ensure compatibility with PHP versions where temporary empty files cannot be opened with `OVERWRITE` alone.
  - **Multi-document email attachment isolation (P2):** Refactored `WPWing_WcPdf_Wc_Hooks::attach_document_to_email()` into an extensible multi-document loop with `try ... finally` reentrancy guards, allowing invoice and proforma attachments to be configured independently without mutual suppression.

---

### November - December 2026

#### R5 - 09-11-2026 - v1.19.0: E-invoicing Phase 1 (UBL 2.1) - SHIPPED
- Delivered in [`src/includes/class-wpwing-wcpdf-ubl.php`](../src/includes/class-wpwing-wcpdf-ubl.php) (`WPWing_WcPdf_UBL`), generating compliant UBL 2.1 (Universal Business Language, ISO/IEC 19845:2015) XML aligned with European standard EN 16931 and Peppol BIS Billing 3.0.
- Download from the order metabox via new `wpwing-download-ubl-invoice` action with nonce and order permission guards.
- Bulk export from the WooCommerce orders list via `wpwing_download_invoices_ubl_zip` bulk action, packaging generated XML documents into a single downloadable ZIP archive.
- Optional email attachment toggle `invoice_ubl_attach_to_emails` in General Settings to attach the UBL 2.1 XML alongside the PDF invoice.
- Seller tax and registration settings in Template Settings: `company_registration_number` (trade register / CRN / SIREN / HRB) and `company_tax_scheme` (defaulting to `VAT`), with automatic mapping of buyer VAT from order meta.
- Automatic disk cleanup of associated `.xml` files when an invoice is reset or deleted.
- **Hardening / Bug Fixes (satisfies Section 4 Changelog Rule):**
  - **Bulk ZIP filename collision disambiguation (P1):** Fixed `WPWing_WcPdf_Orders_List::stream_zip()` and `stream_ubl_zip()` to detect duplicate basenames and disambiguate entries (`{name}-order-{id}.{ext}`) instead of silently overwriting earlier files in the archive.
- **Timeboxed spike result (Dompdf 2.0.4 PDF/A-3 Factur-X viability):**
  - **Outcome:** **Red** (Dompdf 2.0.4 cannot embed PDF/A-3 attachments natively).
  - **Findings:**
    1. Dompdf 2.0.4 only produces standard PDF (defaults to PDF 1.3/1.7 header); it has zero native support for PDF/A-3 (ISO 19005-3).
    2. While internal `Cpdf` contains an `addEmbeddedFile()` method, it only writes a legacy `/Names <</EmbeddedFiles ...>>` entry without the mandatory `/AF` (Associated Files) catalog array or `/AFRelationship` file specification attributes required by PDF/A-3.
    3. `Dompdf\Adapter\CPDF` does not expose embedded file attachments via the `Canvas` interface.
    4. Dompdf has no mechanism to inject XMP extension schemas (`/Type /Metadata /Subtype /XML`) declaring Factur-X / ZUGFeRD conformance levels (`MINIMUM`, `BASIC WL`, `BASIC`, `EN 16931`, `EXTENDED`).
    5. Dompdf lacks color profile output intent dictionary (`/OutputIntents`) support with embedded ICC profiles.
  - **Decision for R9:** Gated on this spike, embedding a Factur-X hybrid PDF requires a post-processor (such as `setasign/fpdi` or a dedicated PDF/A-3 post-processing library) rather than relying on Dompdf alone. R9 will adopt the post-processor bridge or ship structured e-invoices as sidecar XML/Peppol BIS 3.0.

#### R6 - 23-11-2026 - v1.20.0: BFCM Hardening + Storage Hygiene - SHIPPED
- Delivered in [`src/includes/class-wpwing-wcpdf-storage.php`](../src/includes/class-wpwing-wcpdf-storage.php) (`WPWing_WcPdf_Storage`), introducing automated WP-Cron daily storage hygiene routines.
- Automated PDF storage retention policy (`pdf_retention_days` in General Settings): automatically purges saved PDF and XML documents older than 30, 60, 90, 180, or 365 days (defaulting to Never / indefinitely), protecting web server security shields (`.htaccess`, `index.html`) from deletion.
- Background maintenance: daily purging of stale bulk export temporary archives (`wpwing-wcpdf-*`) older than 24 hours and product thumbnail caches (`thumbs/thumb_*.png`) older than 30 days.
- Storage usage diagnostics in System Status tab: real-time calculation and display of storage footprint, document counts, thumbnail counts, and active retention policy.
- Bulk merged PDF memory bounds: capped at 30 orders max per merged PDF generation (customizable via `wpwing_wcpdf_merged_pdf_max_orders` filter) with explicit garbage collection (`gc_collect_cycles()`) to safeguard against Dompdf OOM crashes on 128M shared hosting during Black Friday / Cyber Monday traffic surges.
- Informative orders list bulk notice guiding merchants to use ZIP bulk export for sets exceeding the merged PDF threshold.
- Updated compatibility declarations for WooCommerce 11.3.1.
- Unit test suite expanded with `tests/Unit/StorageAndBulkHardeningTest.php` (8 tests, 27 assertions).

#### R7 - 07-12-2026 - v1.21.0: Usability Quick-Wins, Online Docs & Playground Blueprint - SHIPPED
- **Community feedback quick-wins (support tickets / reviews):**
  - **Packing Slip Shipping Address Fix:** Updated `WPWing_WcPdf_Packing::render_template_customer_data()` to render Shipping Address under "Ship To" with fallback to Billing Address when shipping is empty.
  - **`{order_number}` Token in `invoice_number_format`:** Added `{order_number}` placeholder in `WPWing_WcPdf_Invoice::get_formatted_invoice_number()`.
  - **Header Logo Alignment:** Added `company_logo_alignment` (`right` / `left`) setting in Template Settings and updated all 10 template `index.php` partials plus dynamic CSS in `WPWing_WcPdf_Document::add_template_head()`.
  - **Dedicated Packing Slip Preview Button:** Added `packing_preview_btn` in Template Settings and unified live preview AJAX handler in `admin.js`.
- **Online Documentation Links:** Updated Plugins page row meta with two links (**User Manual** and **Developer Docs**) pointing to `https://wpwing.com/docs/pdf-invoice-packing-slip/` and `.../developer/`, updated Setup Wizard finish screen, and removed legacy bundled `src/docs/`.
- **WordPress.org Live Preview Blueprint:** Added `wporg-assets/blueprints/blueprint.json` (and root `blueprint.json`) pre-configured with WooCommerce, demo store settings, and a sample order landing directly on Template Settings.
- Unit test suite expanded with `tests/Unit/TemplateCustomizationAndLinksTest.php` (105 tests, 205 assertions).

#### R8 - 21-12-2026 - v1.22.0: Pay Now + Static Attachment + Document Customizer
- "Pay Now" link on unpaid Invoices and Proformas, routed to native `order-pay`.
  - **Security constraint, decide before building:** the `order-pay` URL carries `key=wc_order_*`, which is a bearer credential for that order. A PDF is emailed, archived, and forwarded, so embedding that key makes it long-lived and shareable. Render the link only on unpaid documents, never on paid or archived ones, and decide the expiry/regeneration behavior up front.
  - Deliberately placed after the BFCM peak rather than before it - this touches money-adjacent flows.
- Support attaching 1 static PDF (e.g. Terms of Service) to completed-order emails.
- **Document Layout & Branding Customization:**
  - **Address Display Mode Setting:** Configurable address display on Invoices and Packing Slips: "Billing Only", "Shipping Only", or "Both (Billing & Shipping)".
  - **Document Meta Row Visibility:** Settings to toggle visibility of "Invoice Number" and "Order Number" rows in the document order details block.
  - **Brand / Header Accent Color:** Configurable primary brand color picker in Template Settings (with automatic CSS injection so non-technical users do not need manual Custom CSS).

---

### January - March 2027 (monthly cadence)

#### R9 - 11-01-2027 - v1.22.0: E-invoicing Phase 2 (Compliance-Grade UBL / German XRechnung Profile)
- Strategic adjustment based on R5 spike & competitor moves: Rather than bundling a heavy/fragile PDF/A-3 Dompdf bridge, deliver compliance-grade German XRechnung & Peppol BIS 3.0 UBL profile enhancements matching WebToffee's 2026 additions.
- Configurable electronic address scheme (Peppol Endpoint ID, EAS 0088 / 0192) and German Leitweg-ID support in template settings.

#### R10 - 08-02-2027 - v1.23.0: PHP 8.1+ Floor Bump & Modernization
- Raise the `Requires PHP` floor to 8.1+ (matching WP Overnight v6.0.0 benchmark).
- Upgrade bundled Dompdf to 3.1.x (gains PHP 8.4 compatibility, SVG/CSS flexbox enhancements, and memory optimizations).
- WordPress 7.2 and WooCommerce 11.4 compatibility pass.
- Refresh base `.pot` translation files (`make pot`).

#### R11 - 08-03-2027 - v1.24.0: Checkout Fields Display + Document Label Customizer + Invoice Summary CSV
- Display custom checkout fields (VAT ID, PO number, delivery instructions) on PDF documents via configurable UI mapping.
- **Document Label & Text Customizer:** Configurable text override settings in admin panel for standard document labels (Document title, "Invoice To", "Ship To", "Order Number", "Date", and tax label "Tax" / "VAT" / "GST"), allowing merchants to customize terminology without needing Loco Translate or gettext filters.
- Invoice Summary CSV export (Invoice #, Date, Order #, Customer, Subtotal, Tax, Grand Total).

#### R12 - 29-03-2027 - v1.25.0: Year-in-Review & Pro Tier Launch Evaluation
- Final polish pass across the cycle's free features.
- Evaluate commercial Pro tier launch gated on active install health (target threshold: ≥ 300–500 active installs).
- Publish "Year in Review & Q2 2027 Roadmap" post.

---

## 4. Operational Checklist for AI Agents & Developers

- **Reality-check the plan first:** Before starting a release, confirm this document's assumed starting state against the actual code. This plan has drifted from reality three times - each revision has listed already-shipped work as pending. Check the plugin header version, `readme.txt` changelog, and the relevant class before trusting any "not built yet" claim here.
- **Cadence:** Biweekly Monday releases September - December 2026, monthly January - March 2027. Do not compress back to weekly - there is no BFCM deadline forcing pace this cycle.
- **Verify before ship:** Run `make test-unit`, `make test-e2e`, and the `verify` skill (build + launch in the docker stack, exercise the feature end-to-end) before tagging any release. `make lint-all` and `make phpstan` must be clean.
- **Tag every release:** the repo currently has zero git tags despite 15 shipped versions, which also leaves `make changelog` (commits since last tag) with nothing to diff against. Establish the baseline tag (`git tag -a v1.15.0 -m "Release v1.15.0"`) immediately, and run `make tag V=x.y.z` and `make dist` as part of every release.
- **Changelog Rule:** Every release must contain at least one bug fix or hardening item alongside the headline feature, except R7, whose entire scope *is* fixes/hardening. v1.15.0 shipped without one - do not let that become the norm.
- **Compatibility Watch:** Update `Tested up to:` in `readme.txt` whenever a major WordPress or WooCommerce version drops - check the current value before assuming it needs a bump. Both the plugin header and `readme.txt` currently declare WP 7.1 / WC 11.0.1.
- **Dompdf Safeguards:** Any feature introducing images (thumbnails, logos) or custom fonts must pass memory-limit checks on 128M environments before merging.
- **Free/Pro architecture discipline:** New document types default to a free-tier base class; Pro-only logic is added via subclass/decorator, not by writing the free tier out of the class hierarchy (see R4).
- **Paths:** the plugin root is `src/`, not the repo root. Template directories use the underscore document key (`shipping_label`, not `shipping-label`).
- **No Pro version bumps or Pro changelog entries in this document's scope** - Pro work is tracked separately per Section 5 and does not get a release date here.

---

## 5. Background Track: Pro Development (unscheduled, no launch commitment)

These continue at whatever pace is convenient alongside the free-tier releases above, without a version number, release date, or marketing commitment. Revisit scheduling an actual Pro launch at R12 (29-03-2027):

- Finish the Proforma advanced logic split from R4 (independent counters, auto-conversion-on-payment, custom prefixes/suffixes) on top of the free base class.
- Complete and QA the existing Credit Notes scaffold (`class-wcpdf-creditnote.php`) - reverse tax line calculations.
- Advanced e-invoicing on top of the free UBL/Factur-X base: Peppol network delivery, per-country profiles, validation/error reporting. This is the strongest Pro anchor candidate, since the free tier only needs to produce a valid file.
- Independent sequential numbering per document type (separate counters/prefixes/padding).
- Filtered bulk ZIP/merge export (date range, order status, user role, payment gateway) + advanced CSV export filters.
- Multi-recipient supplier automation (warehouse documents emailed by order category/vendor tag).
- Static attachment suite (unlimited attachments mapped to order statuses).
- Licensing system (activation/deactivation/update delivery) - not urgent without a launch date, but worth having ready before one is picked.
- Multilingual document rendering (WPML, Polylang, TranslatePress).
- Automated cloud storage sync (Dropbox, SFTP/FTP).
- Visual table column customizer (show/hide, rename, resize; later extend to packing slip/delivery note).
- Drag-and-drop totals reorder + EU VAT number display.
