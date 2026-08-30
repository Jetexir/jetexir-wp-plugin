- **requires_plugins**: NEVER list `woocommerce/woocommerce.php` here. WooCommerce is already a hard requirement of Jetexir itself (the plugin header declares `Requires Plugins: woocommerce`) and WordPress verifies it before activation. Only declare extra third-party dependencies beyond WooCommerce/WordPress, e.g. `elementor/elementor.php` => `[ class_check => '\Elementor\Plugin' ]`.
---
name: jetexir-addon-converter
description: Convert a standalone PHP file with WordPress/WooCommerce hooks into a Jetexir addon (inc/App class extending Addon). Use when asked to "convert this file to a Jetexir addon", "make this a Jetexir addon", or when porting existing hook-based code into the Jetexir plugin structure.
---

# Convert PHP hook code into a Jetexir addon

Port standalone WordPress/WooCommerce hook-based PHP into the Jetexir addon architecture: secure (nonce, capability, sanitization), registered in the addons system, translatable, and asset-pipeline aware.

## Architecture map

| Path | Purpose                                                                                                                                        |
|---|------------------------------------------------------------------------------------------------------------------------------------------------|
| `inc/Addons/Addon.php` | Abstract base class. Constructor auto-registers the addon (`jetexir_addons` filter), settings sections, dashboard link, and lifecycle bridges. |
| `inc/Addons/Addons.php` | Registry + addons page rendering, categories, activation state.                                                                                |
| `inc/Interfaces/AddonInterface.php` | Contract: only requires `info(): array`.                                                                                                       |
| `inc/App/<Category>/<Category>.php` | Category loaders — instantiate every addon of that category in the constructor.                                                                 |
| `inc/App/<Category>/<Tab><AddonName>.php` | The addon class itself (one file per addon), PascalCase with the tab name prefixed.                                                            |
| `inc/Templates/plugin/<addon-id>/` | Frontend templates loaded via `Templates::load()`.                                                                                             |
| `assets/js-src/<addon-id>.js`, `assets/scss/<addon-id>.scss` | Asset sources compiled to `assets/js                                                                                                           |css/<addon-id>(.min).*`. |
| `inc/Helper/` | `Nonce`, `Param`, `Sanitizing`, `Validating`, `User`, `Assets`, `Templates`, `Notice`, `WooCommerce`, `WordPress`.                             |

## Lifecycle methods (all optional except `info()`)

The base class calls these **only when the addon is activated** (`isActivated()` checks the Addons page toggle plus `requires_plugins`). Define only what you need:

| Method | Fires on | Use for |
|---|---|---|
| `initAction(): void` | `init` | All `add_action`/`add_filter` registrations: WooCommerce filters, AJAX endpoints (`wp_ajax_*`), shortcodes. |
| `adminInitAction(): void` | `admin_init` | Admin-only hooks. |
| `templateRedirectAction(): void` | `template_redirect` | Conditional frontend output registration (page detection like `WooCommerce::isCart()` works reliably here). |
| `wpAction(): void` | `wp` | Frontend query/main-context hooks. |
| `wpEnqueueScriptsAction(): void` | `wp_enqueue_scripts` | Frontend assets. Gate with display conditions inside the method. |
| `adminEnqueueScriptsAction(): void` | `admin_enqueue_scripts` | Admin assets. |
| `wpFooterAction(): void` / `wpBodyOpenAction(): void` | footer / body open | Print markup (modals, bars). Prefer `jetexir_site_modals` for modals. |
| `queryVarsFilter( $vars )`, `wooAccountMenuItemsFilter( $items )`, `adminBodyClassFilter( $classes )` | corresponding filters | Rare cases. |

## Conversion steps

### 1. Analyze the source file

Inventory everything before writing:
- Every `add_action` / `add_filter` (note: fires at what stage? frontend/admin/ajax?)
- AJAX handlers (`wp_ajax_*`) and their nonce/capability handling
- Shortcodes, meta boxes, admin pages
- Enqueued CSS/JS and inline strings
- Options/meta keys and their defaults
- Hardcoded HTML output and untranslatable strings

Map each item to a target method using the table above.

### 2. Create the addon class

File and class name MUST be prefixed with the tab name in PascalCase: `<Tab><AddonName>.php`, class `<Tab><AddonName>`.

Examples:
- Tab `product` + Variation Image Swatches → `inc/App/Product/ProductVariationImageSwatches.php`, class `ProductVariationImageSwatches`
- Tab `cart` + Fly Cart → `CartFlyCart`; tab `order` + First Order Coupon → `OrderFirstOrderCoupon`

Secondary classes of the same addon keep the same prefix (e.g., `ProductVariationImageSwatchesElementor`). Match the existing style (2-space indent, spaces inside parens, aligned array keys):

```php
<?php

namespace Jetexir\App\Order;

defined( 'ABSPATH' ) || exit;

use Jetexir\Addons\Addon;
use Jetexir\Helper\{Nonce, Param, Sanitizing};
use Jetexir\Helper\WooCommerce;
use Jetexir\Interfaces\AddonInterface;

class OrderMyFeature extends Addon implements AddonInterface {
  /**
   * Unique addon identifier (kebab-case).
   *
   * @var string
   */
  public string $addonID = 'my-feature';

  /**
   * Admin tab the addon settings belong to (category key).
   *
   * @var string
   */
  public string $currentTab = 'order';

  public function initAction(): void {
    add_action( 'wp_ajax_jetexir_my_feature_action', [ $this, 'ajaxAction' ] );
    add_filter( 'woocommerce_example_filter', [ $this, 'exampleCallback' ], 10, 2 );
  }

  public function info(): array {
    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'My Feature', 'jetexir' ),
      'desc'           => esc_html__( 'What the addon does.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Product', 'jetexir' ) ],
      'cat'            => 'product',
      'icon'           => '<svg ...>...</svg>',
      'more_info_link' => '{jetexir_website}/addons/my-feature',
      'settings_key'   => $this->addonID,
    );
  }
}
```

Rules:
- **File & class name**: `<Tab><AddonName>` in PascalCase — the tab name is always the first word (e.g., `ProductVariationImageSwatches`, `CartFlyCart`, `OrderFirstOrderCoupon`). If the addon name already starts with the tab word, keep it only once (`Order` + Order Status → `OrderOrderStatus` is wrong; use `OrderStatus`).
- **No WooCommerce/WC/Woo words in names**: Jetexir IS a WooCommerce plugin - never use `WooCommerce`, `Woo`, or `WC in the addon name, class, file, `addonID`, title, or slug. Name the feature itself: a notices-to-toast addon is CartToastNotices / addonID toast-notices, NOT CartWcToast / wc-toast. Same applies to helper classes and asset handles derived from them.
- `$addonID`: lowercase kebab-case, unique, used as settings option group and prefix everywhere (`internal_addon_<id>`).
- `$currentTab` must be an existing admin tab/category: `recommended`, `product`, `cart`, `checkout`, `order`, `marketing`, `payments`, `merchandising`, `shipping`, `customizations`, `conversion`, `seo`, `utility`.
- `info()['cat']` uses the same keys. Unknown cats fall back to "Other".
- `more_info_link` MUST use the `{jetexir_website}` placeholder (auto-replaced by the `JETEXIR_WEBSITE` constant) — never hardcode domains.
- `icon`: self-contained inline `<svg>` (24x24 viewBox, `stroke="#873eff"`, minimal paths - see existing addons). Optional extras: `force_enable => true` (always-on), `requires_plugins` (extra dependencies only - never WooCommerce), `menu_title`, `has_page`.

### 3. Register the addon

Add one line to the category loader constructor:

```php
// inc/App/Order/Order.php
class Order {
  public function __construct() {
    // ...
    new OrderMyFeature();
  }
}
```

If the tab loader doesn't exist yet, mirror an existing one (`inc/App/Cart/Cart.php`) and register the loader in `inc/App/App.php`.

### 4. Port the hooks

- Move plain `add_action/add_filter` calls from the old top-level code into `initAction()` (frontend+AJAX+WC filters) or `adminInitAction()` (admin-only).
- Never call business logic in the constructor or outside the lifecycle methods.
- For output gated by page context (cart/checkout/product), register print callbacks inside `templateRedirectAction()` after checking context, e.g. hooking `jetexir_site_modals` for modals.
- Keep custom hook names prefixed `jetexir_<addon-id>_*` and add PHP docblocks with `@param`/`@return`/`@since` at every `apply_filters`/`do_action` you introduce.
- **Docblock class imports (mandatory):** always reference classes in `@param`, `@return`, `@var`, and `@throws` tags with a leading backslash — including WordPress/WooCommerce core classes. Unprefixed names are treated as relative to the file namespace and resolve wrong:
    ```php
    // WRONG
    @param WP_Post $variation Variation post object.

    // RIGHT
    @param \WP_Post $variation Variation post object.
    ```
    Same for `\WC_Product`, `\WC_Coupon`, `\Elementor\Widget_Base`, `\Exception`, etc. Classes from the same namespace as the file may omit the backslash only when they genuinely resolve to that namespace.

### 5. Settings (`addSectionSettings`)

```php
public function addSectionSettings( $sections ): array {
  $sections[ $this->addonID ] = array(
    'title'        => esc_html__( 'My Feature', 'jetexir' ),
    'desc'         => esc_html__( 'What the addon does.', 'jetexir' ),
    'settings_key' => $this->addonID,
    'settings'     => array(
      'start_grid'           => array( 'title' => esc_html__( 'Section title', 'jetexir' ), 'type' => 'startgrid' ),
      'enabled'              => array(
        'id'       => 'enabled',
        'title'    => esc_html__( 'Enable', 'jetexir' ),
        'type'     => 'toggle',
        'value'    => 1,
        'default'  => false,
        'sanitize' => 'bool'
      ),
      'end_grid'             => array( 'type' => 'endgrid' ),
    )
  );

  return $sections;
}
```

- Field types available (see `inc/Helper/HTML.php`): `toggle`, `text`, `textarea`, `select`, `checkbox`, `checkboxInline`, `radioInline`, `number`, `color`, `media`, `notice`, `paragraph`, `dataTable`, `startgrid/endgrid`, ...
- **Option name/id (mandatory):** every stored option's `id`/array key must be a SIMPLE snake_case word or short phrase — `'enabled'`, `'layout'`, `'button_text'`. Do NOT prefix it with the addon id, tab, `jetexir`, or any abbreviation: options are already namespaced inside the addon's own options group (`settings_key`), so prefixes only add noise and churn. The same unprefixed key is used when reading via `$this->getSetting( 'enabled', false )`.
  - Exception: grid scaffolding keys (`start_grid` / `end_grid` wrappers) are never stored — keep them unique within the section, with or without a descriptive suffix.
- Always set `id`, `default`, and `sanitize` explicitly (`bool`, `int`, `text`, `array`, `jsonArray`).
- Read values with the inherited `$this->getSetting( 'key', $default )` — never global `Settings::get()` without the addon options name.
- Guidance notes for admins: use a `notice` field with `'notices' => [ [ 'message' => ..., 'type' => 'info'|'warning' ] ]`.

### 6. Security checklist (mandatory)

- **Nonce**: every AJAX handler starts with `if ( ! Nonce::verify() ) { wp_send_json_error( [...], 403 ); }`. Client side posts `nonce: Jetexir.ajaxNonce` (global localized object also has `ajaxUrl`, `pageName`, `sslError`).
- **Capability**: admin mutations require `User::can( 'manage_options' )` (or the appropriate WC capability like `manage_woocommerce`). Public endpoints still verify nonce and limit scope.
- **Input**: read superglobals ONLY through `Param::post()/get()/request()/server()` and sanitize with `Sanitizing::text/int/bool/array/...` or WC helpers (`wc_string_to_bool`, `absint`).
- **Output escaping**: `esc_html__() / esc_attr__() / esc_url()` for attributes and URLs, `wp_kses_post()` for rich text, never raw echo of variables. Translations always through `esc_html__( '...', 'jetexir' )` — no hardcoded UI strings.
- **JSON responses**: success `wp_send_json_success( [ ... ] )`; errors include `'refresh' => true` when the client should reload.
- Meta/options writes go through WC CRUD (`$coupon->update_meta_data()` + `save_meta_data()`) or the helper classes (`PostMeta`, `UserMeta`, `Settings`).

### 7. Frontend markup & templates

- Simple output may be echoed directly in a hooked callback (escape properly).
- Larger blocks/modals: template file `inc/Templates/plugin/<addon-id>/<snake_case_name>.php`, starting with `defined( 'ABSPATH' ) or die();`, rendered via:
  ```php
  Templates::load( Templates::getPath( '<addon-id>/<file>.php' ), array( 'key' => $value ) );
  ```
  Args arrive in the template as `$args['key']` (via `load_template`). Escape everything again inside the template.

### 8. Assets

- JS source: `assets/js-src/<addon-id>.js` (jQuery IIFE pattern, guard `typeof Jetexir === 'undefined'`).
- Styles source: `assets/scss/<addon-id>.scss` starting with `@use "utilities/variables" as variables;`, scoped under the addon root id/class, use plugin CSS vars with fallbacks (`var(--jetexir-primary-color, #873eff)`).
- **Identifier naming templates (mandatory):**
  At conversion start, pick ONE short, unique, addon-related name (e.g., Variation Image Swatches → `Vis`) and derive every identifier from these exact templates. NEVER use generic plugin-wide words alone (`.jetexir-option`, `.jetexir-cart`, `parse()`, `update()` …) — multiple addons run on the same page and generic names WILL collide.
  - **JavaScript — class-based structure (preferred whenever the logic has more than a couple of trivial handlers):** wrap the addon logic in a single class named in PascalCase — `"Jetexir" + <CamelCaseName>`; use either the short form (`JetexirVis`) or the long form (`JetexirVariationImageSwatches`), consistently. Standalone `function` declarations are replaced by class methods; shared state lives on `this`; bind jQuery handlers with arrow functions so `this` stays the instance:
    ```js
    (function ($) {
      'use strict';

      const jetexirVisLoc = window.JetexirVis || {}; // localized labels

      class JetexirVis {
        constructor() {
          this.pending = false;
          this.init();
        }

        init() {
          const $widget = $('#jetexir-vis-widget');
          if (!$widget.length) return;

          this.$widget = $widget;
          this.variations = this.parseVariations($widget);

          $widget.on('click.jetexirVis', '.jetexir-vis-option', (event) => {
            this.onOptionClick($(event.currentTarget));
          });
        }

        parseVariations($widget) {
          const raw = $widget.find('.jetexir-vis-variation-json').text();
          if (!raw) return [];

          try { return JSON.parse(raw); } catch (e) { return []; }
        }

        updateSummary(variation) { }
      }

      jQuery(function () {
        new JetexirVis();
      });
    })(jQuery);
    ```
    Method names keep the readable purpose but no extra prefix is needed inside the class (the class name already namespaces them): `parseVariations()`, `updateSummary()` — not `jetexirVisParseVariations()` inside `class JetexirVis`. Keep everything inside the IIFE — no globals except reading localized data.
  - **Variable declarations:** declare with `let` when the value changes, and ALWAYS use `const` when the value should not change. Use `const` for every new Array, Object, Function (including arrow functions), and RegExp:
    ```js
    const loc = window.JetexirVis || {};              // object → const
    const selectors = ['.jetexir-vis-option'];        // array → const
    const handler = () => this.close();               // function → const
    const pattern = new RegExp('^attribute_');        // regex → const

    let pending = false;                              // reassigned later → let
    let variations = this.parseVariations($widget);   // if never reassigned → const
    ```
    Never use `var`.
  - **Event/data namespacing**: event namespace `.jetexirVis`, `$.data()` key `'jetexir-vis-initialized'`.
  - Localized data object keeps the same root: `JetexirVis`.
  - **CSS** — `"jetexir-" + <lowercase-name> + "-" + <class name>`, with a dash between every section of the class name:
    ```scss
    .jetexir-vis-widget { }
    .jetexir-vis-summary { }
    .jetexir-vis-summary-price { }        // element
    .jetexir-vis-summary-stats { }        // modifier variant
    .jetexir-vis-cart-button { }
    .jetexir-vis-active { }               // state/helper classes carry the prefix too
    ```
  - DOM hooks follow the CSS form: `data-vis-role` may stay short, or fully `data-jetexir-vis-role`.
  - The chosen name must be identical across PHP markup, SCSS selectors, and JS selectors/events — pick it once and use it everywhere.
- **SCSS nesting rules (mandatory):**
  - Scope every rule under the addon root selector as one top-level block.
  - NEVER repeat a compound selector chain like `.foo-foo2 .foo-price`, `.foo-stats .foo-price` as separate top-level rules. Nest instead with `&`:
    ```scss
    // WRONG — repeated selectors
    .jetexir-vis-summary { display: flex; }
    .jetexir-vis-summary-price .price { margin: 0 !important; }
    .jetexir-vis-summary-stats .jetexir-vis-summary-price { padding-inline-start: 14px; }

    // RIGHT — nested once under the block
    .jetexir-vis-summary {
      display: flex;

      &-price {
        .price { margin: 0 !important; }
      }

      &-stats {
        // Modifier combos need the explicit element class:
        // "& &-price" would double-prefix when the block sits under a wrapper.
        .jetexir-vis-summary-price { padding-inline-start: 14px; }
      }
    }
    ```
    ⚠️ Inside an outer wrapper (e.g., everything scoped under `.jetexir-vis-widget`), `& &-element` compiles to a broken double-prefixed selector — write the full element class explicitly in modifier blocks instead.
  - Prefer nesting with `&-element` / `&-modifier` over descendant repetition; only nest descendants when the DOM relationship is required.
  - Extract repeated values (colors, gaps, radii) into SCSS variables or CSS custom properties on the root block.
  - Keep media queries nested inside their blocks (`@media (...) { & { ... } }`) rather than duplicating full selector chains.
- **RTL / LTR direction (mandatory):** never hardcode document direction (`direction: rtl` or `direction: ltr` on a layout root) - the page direction comes from the `<html dir="...">` attribute and addons must follow it:
  - Use CSS **logical properties** everywhere: `margin-inline-*`, `padding-inline-*`, `inset-inline-*`, `border-inline-start/end`, `text-align: start/end`, `transform-origin: inline-end`. They flip automatically with the document direction.
  - If a rule truly needs a per-direction override, scope it to the html attribute instead of hardcoding:
    ```scss
    .jetexir-vis-toast {
      // inherits direction from <html>; no direction property here
      text-align: start;
    }

    [dir='rtl'] .jetexir-vis-toast-progress { transform-origin: right; }
    [dir='ltr'] .jetexir-vis-toast-progress { transform-origin: left; }
    ```
    Or nested under the root block: `[dir='rtl'] & { ... }`.
  - JS-created markup must not set a `dir`/`direction` either - appended elements inherit the document direction automatically.
  - Narrow exception: numeric inputs that must always read left-to-right (quantity steppers) may set `direction: ltr` deliberately, with a short comment explaining why.- **Remote libraries - vendor them locally (mandatory, never hotlink a CDN at runtime):**
  - Download third-party JS to `' + 'assets/js-lib/' + $bt + '<lib>.min.js' + $bt + '` and CSS to `' + 'assets/css-lib/' + $bt + '<lib>.min.css' + $bt + '` (create the dirs when missing). Keep the library own file name and its minified build; pin ONE exact version and record it in the addon (a class const like `TOASTIFY_VERSION = ' + $bt + '1.12.0' + $bt + '` works well) - use that const as the wp_enqueue version.
    ```bash
    # example: Toastify from jsDelivr
    https://cdn.jsdelivr.net/npm/toastify-js@1.12.0/src/toastify.min.js  -> assets/js-lib/toastify.min.js
    https://cdn.jsdelivr.net/npm/toastify-js@1.12.0/src/toastify.min.css -> assets/css-lib/toastify.min.css
    ```
  - Enqueue from the vendored copies - never from `https://cdn.jsdelivr.net` (or any other CDN):
    ```php
    wp_enqueue_style( 'jetexir-toastify', Assets::url( 'css-lib/toastify.min.css' ), array(), self::TOASTIFY_VERSION );
    wp_enqueue_script( 'jetexir-toastify', Assets::url( 'js-lib/toastify.min.js' ), array(), self::TOASTIFY_VERSION, true );
    ```
  - Addon assets stay where they were: compiled addon code goes to `assets/js|css/<addon-id>(.min).*`; `js-lib` / `css-lib` hold VENDORED THIRD-PARTY libraries only.
  - These dirs are outside the build pipeline on purpose: `webpack` scans `assets/js-src` only and the style configs scan `assets/scss` only, so vendored files are copied verbatim by you, never rebuilt.- Build both: `npx webpack --config webpack.config.js --no-watch` (emits `assets/js/<name>[.min].js`) and `npx sass --no-source-map [--style=compressed] src dest` (emits `assets/css/<name>[.min].css`). Add matching npm scripts to `package.json` when introducing new files.
- Enqueue pattern:
  ```php
  $debugName = JETEXIR_DEBUG_MODE ? '' : '.min';
  wp_enqueue_style( JETEXIR_PLUGIN_KEY . '-<addon-id>-style', Assets::url( 'css/<addon-id>' . $debugName . '.css' ), false, Assets::getVersion() );
  wp_enqueue_script( JETEXIR_PLUGIN_SLUG . '-<addon-id>-script', Assets::url( 'js/<addon-id>' . $debugName . '.js' ), [ JETEXIR_PLUGIN_SLUG . '-global' ], Assets::getVersion(), [ 'in_footer' => true ] );
  ```
  Per-request extra data goes through `wp_localize_script` with a `Jetexir<AddonName>` object — never reuse another addon's object name.

### 9. Translate non-English strings (mandatory)

The plugin's source language is **English**. When porting code that contains hardcoded non-English strings (Persian, etc.), translate them to natural English and wire them through i18n:

- **PHP**: wrap every user-facing string in `esc_html__( 'English text', 'jetexir' )` (or `esc_attr__()`, `__()`, `_n()` as appropriate). No raw literals in markup, labels, notices, error messages, aria-labels, or settings defaults/placeholders.
- **JavaScript**: do NOT hardcode any user-facing text inside js-src files, English included. Pass every label and default from PHP via `wp_localize_script` into the addon localized object and read them in JS. Mandatory for all strings; reference: https://developer.wordpress.org/reference/functions/wp_localize_script/
  ```php
  wp_localize_script( $handle, 'JetexirMyFeature', array(
    'emptyText'   => esc_html__( 'Nothing selected yet', 'jetexir' ),
    'outOfStock'  => esc_html__( 'Out of stock', 'jetexir' ),
  ) );
  ```
  ```js
  el.text(JetexirMyFeature.outOfStock);
  ```
- Keep identifiers technical (meta keys, widget slugs, class names, option names) unchanged for compatibility — only human-readable sentences get translated.
- Exception: content stored by users (e.g., existing demo/preview fixtures copied verbatim) may keep original text if translating would change stored behavior — flag it in the summary instead of silently keeping it.

### 10. Writing style (mandatory)

- **No em dashes (—):** never use em dashes anywhere in the addon — not in `desc`, `title`, translatable strings, settings labels, comments, or PHPDoc. Use a period (".") to start a new sentence, or a comma (",") to continue the sentence.
  ```php
  // WRONG
  'desc' => esc_html__( 'Extra product fields with priced options — stored as cart item meta data.', 'jetexir' ),

  // RIGHT
  'desc' => esc_html__( 'Extra product fields with priced options, stored as cart item meta data.', 'jetexir' ),
  ```

### 11. Mojibake check (mandatory)

After conversion, scan every touched PHP file for mojibake — garbled multi-byte characters caused by encoding errors (e.g., `Ã©` instead of `é`, `Ã¼` instead of `ü`, `â€"` instead of `—`, `Ø` followed by broken sequences). Common patterns:

- `Ã` followed by another latin character (`Ã©`, `Ã¼`, `Ã¶`, `Ã±`, `Ã§`)
- `â€` sequences (`â€"`, `â€™`, `â€œ`, `â€¢`)
- `Ø` or `Ù` followed by unexpected bytes (broken Arabic/Persian)
- Any non-ASCII byte sequence that does not form a valid UTF-8 character

If found, replace with the correct UTF-8 character or rewrite the string in plain ASCII English. All addon source files must be valid UTF-8 with no mojibake.

## Final verification

1. `php -l` on every touched PHP file.
2. Rebuild assets if any js-src/scss changed.
3. Confirm the addon appears on the **Jetexir → Addons** page under the right category, activates/deactivates cleanly, and its settings section shows under the mapped tab.
4. Confirm nothing runs while deactivated (lifecycle gating comes free from the base class — do not bypass it).
5. Grep the new files for non-English literals - every user-facing string must be English through i18n functions (PHP) or localized data (JS); js-src files must contain ZERO user-facing literals in any language (everything comes from wp_localize_script).
6. Compile the SCSS and inspect the output: no duplicated selector chains that nesting should have collapsed.
7. Identifier audit: every CSS class matches `jetexir-<name>-<class>` (dash-separated sections), JS logic lives in a single PascalCase class (`JetexirVis` / `JetexirVariationImageSwatches`) with methods on the instance, the same unique name is used across PHP markup, SCSS, and JS — rename anything off-template or generic that could collide with other addons.
8. Declaration audit: no `var` in shipped JS; arrays/objects/functions/regex declared with `const`; `let` only where the value is reassigned.
9. Naming audit: the PHP file and class are `<Tab><AddonName>` in PascalCase (tab name first) with NO WooCommerce/Woo/WC words, and the loader instantiates that exact class name.
13. Vendoring audit: zero CDN/runtime-remote URLs in addon PHP and assets; every third-party library exists under assets/js-lib or assets/css-lib with a pinned version const used as the enqueue version.
12. Requirements audit: `requires_plugins` never contains woocommerce/woocommerce.php (WordPress already enforces it for Jetexir); only extra third-party dependencies are declared.
11. Direction audit: no hardcoded document-level `direction: rtl|ltr` on layout roots; logical properties (`margin-inline-*`, `inset-inline-*`, `text-align: start/end`) used for spacing/alignment, and per-direction overrides are scoped via `[dir='rtl']` / `[dir='ltr']`.
10. Docblock audit: class references inside `@param`/`@return`/`@var`/`@throws` use a leading backslash (`\WP_Post`, `\WC_Product`, `\Exception`) — no namespace-relative names.
11. Settings audit: every stored option id/name in `addSectionSettings()` is simple snake_case with no addon/tab/jetexir prefix, and matches the key used in `getSetting()`.
