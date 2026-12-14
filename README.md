# Multilingual Template Integrity for Elementor

**English** | [繁體中文](README.zh-TW.md)

**[Download the WordPress plugin · 1.17.4 ZIP](https://github.com/ragsitemap-maker/Multilingual-Template-Integrity-for-Elementor/releases/download/v1.17.4/polylang-elementor-archive-bridge-1.17.4.zip)**  ·  [Release notes](https://github.com/ragsitemap-maker/Multilingual-Template-Integrity-for-Elementor/releases/tag/v1.17.4)

WordPress 6.5+  ·  PHP 7.4+

Protects multilingual Elementor template integrity, Polylang language links and template editing.

Formerly Polylang Elementor Archive Bridge. Previously named Template Integrity Bridge for Elementor. Version `1.17.4` retains the original WordPress plugin identity.

## Install or update

1. Back up your site files and database before updating. Download `polylang-elementor-archive-bridge-1.17.4.zip` above.
2. Open **Plugins → Add New Plugin → Upload Plugin** in WordPress. Upload the ZIP and activate the plugin.
3. Keep the `polylang-elementor-archive-bridge/` directory on upgrades. GitHub’s automatic source archives are for developers.

## Getting started

Open **Settings > Multilingual Template**. Each tab saves its own settings.

- **Multilingual Integrity** maps Polylang taxonomy conditions. Conditions Cache Protection and Polylang Language Switcher Fallback Integrity are optional.
- **Template Protection** corrects the ACF archive term context and offers nested Loop Item save protection.
- **Taxonomy Recovery** includes Rebuild Selected Taxonomy Archive Language Links. Back up the database and select only affected taxonomies before starting recovery.

### Using Loop Rendering

Upgrade this plugin to 1.17.0 or later before activating [Loop Rendering for Elementor](https://github.com/ragsitemap-maker/Loop-Rendering-for-Elementor). Loop rendering reuse and the initial Carousel layout are managed there.

Independent compatibility plugin. Elementor and Polylang are separate projects.

License · [GPL-2.0-or-later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
