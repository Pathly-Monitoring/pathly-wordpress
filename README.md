# Pathly for WordPress and WooCommerce

[Français](README.fr.md)

WordPress plugin for [Pathly](https://pathlyhq.com?utm_source=github&utm_campaign=pathly-wordpress). *Pathly, the AI testing agent. It tests your site like a visitor and tells you when something stops working. Per scenario and per month, excluding VAT: 7, 19 or 49 EUR, 14-day trial.*

The plugin is a client of the public Pathly API (`https://api.pathlyhq.com/v1`):

- **Settings, Pathly** (administrators only): paste an API key, or create an account.
- **Ping set up for you** on the home page as soon as the key is valid. An existing Ping on the same address is reused, never duplicated.
- **Flow prepared by Pathly**: checkout up to the payment page with WooCommerce, otherwise contact form or login. The administrator validates it in one click.
- **Replay after updates**: `upgrader_process_complete` (WordPress, plugin or theme update) queues `POST /v1/scenarios/{id}/run` two minutes later with WP-Cron.
- **"I updated" signal**: `upgrader_process_complete` and `switch_theme` queue `POST /v1/sites/{site}/deployed` two minutes later; the button "I just updated my site" sends it at once. See `docs/api-v7.md`.
- **Ownership proof in one click**: when the key is saved, the plugin asks `GET /v1/sites/{site}/ownership-proof` and prints the verification tag in `wp_head`.
- **Dashboard box**, readable in two seconds: "All good" or "1 problem on your cart", tests passed, proposals, last failure with its screenshot, plan and quotas.
- **Status badge**, off by default: `[pathly_badge]` shortcode and `pathly/badge` block.

Requirements: WordPress 6.4+, PHP 7.4+. WooCommerce is optional.

## Data and security

- Nothing is sent before an administrator saves a key. Then only the site address and the WordPress and plugin versions go to `api.pathlyhq.com`. No customer, order or visitor data.
- The plugin only calls `https://api.pathlyhq.com` (`includes/class-pathly-http.php`). It never requests an address typed by a user.
- The key is stored encrypted (libsodium, secret derived from the `wp-config.php` salts), in a non-autoloaded option, and never printed back.
- Every form checks `manage_options` and a nonce.
- Deleting the plugin removes its options, transients and scheduled events, on every site of a network.

**Test carts.** A Flow on a shop adds a product to a cart at each run, with test values only (`test@example.com`, "Pathly Test"). Abandoned cart tools may count these carts or send reminders for them: exclude this address and this name.

## API routes used

| Route | Scope |
| --- | --- |
| `GET /v1/scenarios`, `GET /v1/scenarios/{id}`, `POST /v1/scenarios` | `scenarios:read`, `scenarios:write` |
| `POST /v1/scenarios/{id}/run` | `runs:trigger` |
| `GET /v1/runs`, `GET /v1/runs/{id}` (with `screenshotUrl`) | `runs:read` |
| `GET /v1/account` | `org:read` |
| `GET /v1/sites/{site}/ownership-proof` | `org:read` |
| `POST /v1/sites/{site}/deployed` | `runs:trigger` |
| `GET /v1/sites/{site}/proposals` (not for a key limited to one Space) | `scenarios:read` |
| `POST /v1/flow-assistant/detect`, `POST /v1/flow-assistant/trials`, `GET /v1/flow-assistant/trials/{id}` | `assistant:run` |
| `POST /v1/flow-assistant/trials/{id}/save` | `assistant:save` |
| `POST /v1/status-pages`, `PATCH /v1/status-pages/{id}` | `status:read`, `status:write` |

Recommended key: limited to one Space, with exactly these scopes.

## Development

```bash
composer install            # PHPUnit, Brain Monkey, PHPCS (WordPress Coding Standards, PHPCompatibilityWP)
composer lint               # phpcs
composer format             # phpcbf
composer test               # unit tests
composer coverage           # unit tests with Xdebug, fails under 100 % of lines or branches

npm ci
npm run test:integration    # wp-env (Docker): install, configure, update hook, badge, Plugin Check, uninstall
node tests/integration/captures.mjs   # screenshots, icon and banners (wp-env running)
bash bin/build.sh           # dist/pathly.zip
```

The integration environment answers the Pathly API with `tests/integration/pathly-api-mock.php` (constant `PATHLY_API_MOCK` in `.wp-env.json`). To try the plugin against the real API, set `PATHLY_API_MOCK` to `false` in a `.wp-env.override.json`.

Translations: the plugin ships no translation file and does not call `load_plugin_textdomain()`; WordPress loads the language packs of translate.wordpress.org. `translations/pathly.pot` is generated with `wp i18n make-pot`, French strings live in `bin/i18n/fr_FR.json`, and `node bin/make-po.js fr_FR` writes `translations/pathly-fr_FR.po`, to import into translate.wordpress.org. The `translations/` folder is not part of the plugin archive.

Releases: [release-please](https://github.com/googleapis/release-please) keeps a release PR up to date, and `bin/sync-version.js` copies the version into the plugin header, the readme and the block. Publishing a GitHub release deploys to WordPress.org once the `WPORG_DEPLOY` variable is set.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
