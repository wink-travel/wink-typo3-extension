# TYPO3 Wink Travel Extension

Integrates [Wink Travel web components](https://elements.wink.travel) (`elements.wink.travel`) into TYPO3 13 sites.

The extension provides:

- **Six content elements** for Wink Travel widgets (Content Loader, Lookup, Search, Account, Itinerary, Cart)
- **TypoScript** that injects the CDN bundle and `<wink-app-loader>` on every page
- **Backend module** to configure API credentials and browse available inventory layouts
- **Server-side OAuth2** token fetch and inventory layout list — both cached in TYPO3's caching framework

---

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.2 or higher |
| TYPO3 | 13.x |
| Composer | 2.x |

---

## Installation

### Via Composer (recommended)

```bash
composer require wink2travel/typo3-wink
```

### Activate the extension

```bash
vendor/bin/typo3 extension:activate wink
```

Or via the TYPO3 backend: **Admin Tools → Extensions → Wink Travel Web Components → Activate**.

---

## Configuration

### 1. Include the static TypoScript template

In the TYPO3 backend open your root page template:

**Web → Template → Edit whole template record → Includes tab**

Add **"Wink Travel Web Components"** to the list of included static templates.

Alternatively, in a site-package TypoScript file:

```typoscript
@import 'EXT:wink/Configuration/TypoScript/setup.typoscript'
```

### 2. Set your Client ID and Client Secret

Option A — **Backend module** (recommended for non-developers):

Navigate to **Wink Travel** in the left-hand backend menu, enter your credentials, and click **Save Settings**.

Option B — **Extension Configuration** (Admin Tools → Settings → Extension Configuration → `wink`):

| Key | Description |
|-----|-------------|
| `clientId` | OAuth2 client ID from the Wink Extranet |
| `clientSecret` | OAuth2 client secret |
| `environment` | `production` (default) or `staging` |

Option C — **TypoScript constants** (per site / page tree):

```typoscript
plugin.tx_wink.settings.clientId = your-client-id
plugin.tx_wink.settings.environment = production
```

> **Security note:** The client secret is stored in `LocalConfiguration.php`. Never commit this file to version control. Use DDEV's `.ddev/config.yaml` overrides or environment variables for local development.

---

## Content Elements

After installation six new content elements appear under **Special Elements** in the New Content Element wizard:

| Element | Web Component | Description |
|---------|---------------|-------------|
| Wink: Content Loader | `<wink-content-loader>` | Renders a booking card for a specific inventory item |
| Wink: Lookup | `<wink-lookup>` | Property lookup widget |
| Wink: Search Button | `<wink-search-button>` | Opens the booking search modal |
| Wink: Account Button | `<wink-account-button>` | Traveller sign-in / account panel |
| Wink: Itinerary Button | `<wink-itinerary-button>` | Saved itinerary / wish-list |
| Wink: Shopping Cart Button | `<wink-shopping-cart-button>` | Cart with item-count badge |

### Wink Content Loader — FlexForm options

| Field | Description |
|-------|-------------|
| Layout Type | Type of inventory item (Guest Room, Restaurant, Spa, etc.) |
| Inventory ID | The item's unique ID from the Wink Travel API |
| Channel Inventory ID | Optional channel-specific inventory ID |
| Theme | `light`, `dark`, or leave empty for the default |

---

## CDN URLs

| Environment | Base URL |
|-------------|----------|
| Production | `https://elements.wink.travel` |
| Staging | `https://staging-elements.wink.travel` |

The TypoScript setup loads:

- `{cdnBase}/wink-elements.css` — in `<head>`
- `{cdnBase}/wink-elements.esm.js` (type="module") — in `<footer>`
- `{cdnBase}/wink-elements.js` (nomodule fallback) — in `<footer>`

---

## Developer Setup (DDEV)

```bash
# 1. Clone the extension standalone for development
git clone https://github.com/wink2travel/typo3-wink.git
cd typo3-wink

# 2. Start DDEV
ddev start

# 3. Install dependencies (including TYPO3 core via the testing framework)
ddev composer install

# 4. (Optional) Set up a full TYPO3 site for manual testing
ddev composer create "typo3/cms-base-distribution:^13"
ddev exec vendor/bin/typo3 setup --no-interaction
ddev exec vendor/bin/typo3 extension:activate wink
```

DDEV config tip — store credentials in `.ddev/config.local.yaml` (gitignored):

```yaml
web_environment:
  - WINK_CLIENT_ID=your-id
  - WINK_CLIENT_SECRET=your-secret
```

---

## Running Tests

### Unit tests

```bash
vendor/bin/phpunit -c Build/phpunit/UnitTests.xml
```

Or via Composer:

```bash
composer test:unit
```

### Functional tests

Functional tests spin up a real TYPO3 instance with SQLite by default:

```bash
vendor/bin/phpunit -c Build/phpunit/FunctionalTests.xml
```

Or via Composer:

```bash
composer test:functional
```

To use MySQL/MariaDB instead of SQLite set the following environment variables before running:

```bash
export TYPO3_DB_DRIVER=pdo_mysql
export TYPO3_DB_HOST=127.0.0.1
export TYPO3_DB_PORT=3306
export TYPO3_DB_NAME=typo3_test
export TYPO3_DB_USERNAME=root
export TYPO3_DB_PASSWORD=

vendor/bin/phpunit -c Build/phpunit/FunctionalTests.xml
```

### Run all tests

```bash
composer test
```

---

## Extension Structure

```
Classes/
  Controller/
    BackendController.php     — Backend module (settings form + AJAX routes)
    FrontendController.php    — Six Extbase actions, one per content element
  Service/
    WinkApiService.php        — OAuth2 token fetch + layout list (both cached)
  DataProcessing/
    WinkLayoutProcessor.php   — Parses FlexForm + enriches template data
Configuration/
  TCA/Overrides/
    tt_content.php            — Registers the 6 content element types
    sys_template.php          — Registers the static TypoScript template
  TypoScript/
    constants.typoscript      — Editable constants (environment, clientId, etc.)
    setup.typoscript          — CDN injection + content element rendering
  FlexForms/
    WinkContent.xml           — Layout Type / Inventory ID form fields
  Backend/
    Routes.php                — AJAX route definitions
Resources/
  Private/
    Templates/                — Fluid templates for each content element + backend module
    Language/                 — XLF translation files
  Public/Icons/               — SVG icons for each content element
Tests/
  Unit/                       — PHPUnit unit tests (no TYPO3 bootstrap required)
  Functional/                 — PHPUnit functional tests (full TYPO3 environment)
Build/phpunit/                — PHPUnit XML configuration files
```

---

## Publishing to TER (TYPO3 Extension Repository)

1. Make sure `ext_emconf.php` version and `composer.json` version are in sync.

2. Tag the release in Git:

   ```bash
   git tag -a v1.0.0 -m "Release 1.0.0"
   git push origin v1.0.0
   ```

3. Upload via the TYPO3 REST API using the [TER upload CLI](https://github.com/typo3/ter-client):

   ```bash
   composer global require typo3/ter-client
   ter upload \
     --username your-typo3-org-username \
     --password your-typo3-org-password \
     --upload-comment "Initial release" \
     wink \
     1.0.0 \
     .
   ```

4. Alternatively, upload a ZIP of the extension directly at [extensions.typo3.org](https://extensions.typo3.org/my-extensions).

> The extension key `wink` must be reserved under your TYPO3.org account before the first upload. Visit https://extensions.typo3.org/extension/create to reserve it.

---

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
