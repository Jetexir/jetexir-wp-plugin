# Changelog

## 1.2 - 2026-09-10

**Add-ons & features**

- Add Product Review Booster: performance layer for native WooCommerce reviews with cached rating aggregates (average, count, star distribution), lazy-loaded review list via AJAX, and conditional frontend loading (product pages only).
- Add Product FAQ structured data: FAQPage JSON-LD schema output for Google rich results and AI search, with Schema helper class providing reusable schema.org entity builders (Question, Answer, FAQPage, Product, BreadcrumbList, Organization, and more).
- Add add-on icons to the settings section links and reveal the active section title on hover/focus.

**Quality & improvements**

- Add an `SVG` helper that centralizes the SVG allowlist and sanitization shared by `wp_kses` output and media uploads.
- Point all plugin metadata, admin links, and readme URLs at the new `jetexir.com` domain.
- Regenerate POT/PO/MO translation files for the new 1.2 strings.
- Reformat helper, template, and add-on code for consistent style.

## 1.1 - 2026-09-03

**Add-ons & architecture**

- Add Product Extra Fields: priced extra product fields with choices, stored as cart item meta data and written into order items.
- Add Product Fast Search: live product search dropdown for WordPress and WooCommerce search forms, with debounced AJAX results.
- Add Product Variation Image Swatches: image and color variation swatches on single product pages, with an Elementor widget.
- Add Cart Toast Notices: convert WooCommerce notices into dismissible Toastify popups.
- Add Product Sale Progress Bar: progress bar showing how close a product is to its sale.
- Add First Order Coupon: discount coupon offered to customers placing their first order.
- Add Dashboard Styles to style the WooCommerce My Account dashboard with theme presets, accent colors, and an optional banner.
- Expand the WooCommerce integration layer with WooCommerce helper utilities (order statuses, cart, assets).
- Add global style customizer and SVG media support under the WordPress/Tools tabs.

**Quality & security**

- Output escaping fixes across settings fields, admin templates, data table rendering, and the announcement bar.
- Add PHP DocBlocks for hooks, filters, actions, and settings across the codebase.
- Type cast (array/bool/int/string) all filter return values to prevent display and type errors.
- Add PHP 8.4 compatibility fixes and a `Number` helper to convert Eastern Arabic, Persian, and other non-Latin digits to English.
- Pin vendored libraries and remove runtime CDN hotlinks.

**Build & tooling**

- Add webpack + sass build pipeline emitting the new add-on JS and CSS bundles.
- Add `JETEXIR_WEBSITE` placeholder, default settings seeding, and plugin version tracking.
- Update readme, screenshots, and addon count to reflect the current 24 add-ons.

## 1.0 - 2025-08-15

**Initial release**

- Release Jetexir V1.0 with 17 add-ons and basic settings.
- Product Add-ons: Sale Badge, Price Variation, Compare, Quantity, WishList, Social Share, FAQ, Products, Call for price
- Cart Add-ons: Fly Cart, Menu Cart
- Checkout Add-ons: Checkout Fields
- Order Add-ons: Order Status, Order Number
- Customizations Add-ons: Announcement Bar, Currency Symbol
- Other Add-ons: Woo Developer Feed
