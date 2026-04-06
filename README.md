# AI Debug Info — WordPress Plugin

[![WordPress](https://img.shields.io/badge/WordPress-5.6%2B-blue?logo=wordpress)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple?logo=php)](https://www.php.net/)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html)
[![Version](https://img.shields.io/badge/version-1.0.0-green)](#)

> A comprehensive WordPress admin panel that collects a full system snapshot — server, PHP, database, plugins, themes, security, and more — and lets you copy it to your clipboard in one click to paste directly into ChatGPT, Claude, Copilot, or any other AI assistant for instant diagnostics.

---

## Table of Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Data Collected](#data-collected)
- [Security](#security)
- [Contributing](#contributing)
- [License](#license)

---

## Features

- **One-click full report copy** — Generates a complete plain-text system report and copies it to your clipboard, ready to paste into any AI assistant.
- **20 information sections** — Covers every aspect of your WordPress environment in a single page.
- **Collapsible sections** — Expand or collapse individual sections, or toggle all at once.
- **Status indicators** — Rows are colour-coded (`ok` / `warn` / `error`) so problems stand out at a glance.
- **Hosting detection** — Automatically identifies WP Engine, Pantheon, Kinsta, Flywheel, Platform.sh, CloudLinux, and more.
- **WooCommerce aware** — Detects WooCommerce and surfaces store-specific settings when active.
- **Zero external dependencies** — Pure vanilla JS and standard WordPress admin styles. No jQuery, no npm, no build step.
- **Secure by design** — Capability checks (`manage_options`), nonce verification, and output escaping on every rendered value.

---

## Screenshots

> _Add screenshots to `assets/` and link them here._

| Admin panel overview | Section detail with status badges |
| -------------------- | --------------------------------- |
| _(coming soon)_      | _(coming soon)_                   |

---

## Requirements

| Requirement | Minimum                                            |
| ----------- | -------------------------------------------------- |
| WordPress   | 5.6                                                |
| PHP         | 7.4                                                |
| Browser     | Any modern browser (Chrome, Firefox, Edge, Safari) |

---

## Installation

### From your WordPress dashboard

1. Download the latest `.zip` release from the [Releases](../../releases) page.
2. Navigate to **Plugins → Add New → Upload Plugin**.
3. Choose the downloaded file and click **Install Now**, then **Activate**.

### Manual (FTP / file manager)

1. Clone or download this repository.
   ```bash
   git clone https://github.com/nextgendigital/ai-debug-info.git
   ```
2. Upload the `ai-debug-info` folder to `/wp-content/plugins/`.
3. Activate the plugin from **Plugins → Installed Plugins**.

---

## Usage

1. After activation, open **AI Debug Info** in the WordPress admin sidebar (near the top, below the Dashboard).
2. The page loads all 20 sections automatically — no settings to configure.
3. Click **Copy Full Report to Clipboard**.
4. Paste the report into your AI assistant of choice (ChatGPT, Claude, GitHub Copilot Chat, etc.) and ask your question.

### Expand / Collapse sections

- Click any **section header** to collapse or expand that section individually.
- Click **Expand / Collapse All** to toggle every section at once.

---

## Data Collected

| Section                      | Key data points                                                                                                                |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| **WordPress Core**           | Version, site/home URL, permalink structure, timezone, multisite status                                                        |
| **PHP & Runtime**            | PHP version, SAPI, OPcache status & hit rate, `memory_limit`, `upload_max_filesize`, `max_execution_time`                      |
| **PHP Extensions**           | Status of 27 important extensions (curl, gd, imagick, intl, mbstring, openssl, redis, xdebug, …) + full loaded-extensions list |
| **Server & Hosting**         | Web server software, OS, HTTPS status, detected hosting platform                                                               |
| **Database**                 | MySQL/MariaDB version, charset, collation, table count, total DB size                                                          |
| **Active Plugins**           | Name, version, and update availability for every active plugin                                                                 |
| **Inactive Plugins**         | Same details for inactive plugins                                                                                              |
| **Theme**                    | Active theme name, version, parent theme, update status                                                                        |
| **WordPress Configuration**  | `WP_DEBUG`, `WP_CACHE`, `SAVEQUERIES`, cron status, comment settings                                                           |
| **Media & Uploads**          | Upload path, URL, image sizes registered, disk usage                                                                           |
| **Content Summary**          | Post/page/custom-post-type counts, comment counts, category/tag counts                                                         |
| **User Roles & Counts**      | Count per role, total user count                                                                                               |
| **Filesystem & Permissions** | Writability of `wp-content`, uploads, plugins, themes directories                                                              |
| **Cron Jobs**                | All scheduled cron events with next run time and interval                                                                      |
| **REST API & Rewrites**      | REST API URL, flush needed flag                                                                                                |
| **Security**                 | File editing disabled, DISALLOW_FILE_MODS, SSL, user enumeration exposure                                                      |
| **WooCommerce**              | Version, currency, store address, active payment gateways (if WooCommerce is active)                                           |
| **Key WordPress Constants**  | `ABSPATH`, `WP_CONTENT_DIR`, `WP_PLUGIN_DIR`, `WPMU_PLUGIN_DIR`                                                                |
| **PHP ini / Limits**         | Full `ini_get` dump of all PHP configuration values                                                                            |
| **Error Log Tail**           | Last 50 lines of the PHP error log (if readable)                                                                               |

---

## Security

- Access is restricted to users with the `manage_options` capability (Administrators only).
- Every AJAX action is protected with a WordPress nonce (`wp_create_nonce` / `check_ajax_referer`).
- All output is escaped with `esc_html`, `esc_attr`, and `wp_kses_post` before rendering.
- No data is sent to any external service — everything stays within your WordPress site.

---

## Contributing

Contributions, issues, and feature requests are welcome!

1. Fork the repository.
2. Create a feature branch: `git checkout -b feature/my-new-section`
3. Commit your changes: `git commit -m 'Add: new diagnostics section'`
4. Push to the branch: `git push origin feature/my-new-section`
5. Open a Pull Request.

Please follow [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/) for PHP code.

---

## License

Distributed under the **GPL-2.0-or-later** license. See [LICENSE](LICENSE) for more information.

---

_Built by [NextGen Digital](https://nextgendigital.uk/)_
