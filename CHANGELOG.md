# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-27

### Changed
- `hryvinskyi/magento2-storefront-preview` keeps the drafts of the preview, under the cache tag `STOREFRONT_PREVIEW`.
  The contracts of `hryvinskyi/magento2-mega-menu-api` are the same. A draft that was kept before the upgrade is no
  longer read: a preview that is open in the editor during the upgrade shows an expired draft once, and the editor
  sends the draft again.

### Removed
- The arguments `cache` and `random` of `Model\Preview\KeptDrafts`. A `di.xml` that sets one of them has no effect now.
  Set it on `Hryvinskyi\StorefrontPreview\Model\Draft\KeptDrafts`, where it applies to every preview of the shop.

## [1.0.0] - 2026-12-22

### Added
- Menus placed in the header or by hand, for the store views they serve, with the seeds `catalogue`, `copy` and `empty`.
- Versions: the draft, numbered published versions and campaigns, which are changes laid over the regular menu for a time.
  A draft is published now or at a set time.
- The stored tree: items, dropdowns, panels, tabs and columns, and the blocks category group, links, filter links,
  products, banner and CMS block. Each part may have a design of its own, with an icon or a picture beside its title.
- The written menu of each store view, written again when something it shows changes. A person's change in the Admin is
  followed as soon as the Admin has answered; imports, the API and large mass actions wait for cron.
- Categories without products to buy are left out of the menu, and come back when they have some.
- Display rules on any part by customer group, date, page type, category page and CMS page. Visits that are shown the same
  parts share one cached copy.
- Checks of a draft, among them switched off pages and categories, categories without products, pictures without words,
  untranslated titles and, once a night, addresses outside the shop.
- Totals of clicks, submenu openings and search words without a visitor's identity, and suggestions made from them and
  from the catalogue. A person accepts a suggestion before it changes a draft.
- Export and import of menus as one JSON file that holds no row id of the shop.
- The console commands `hryvinskyi:mega-menu:publish`, `hryvinskyi:mega-menu:place` and `hryvinskyi:mega-menu:import`.
- The permissions, the settings' defaults, the cron groups `hryvinskyi_mega_menu` and `hryvinskyi_mega_menu_checks`, the
  event `hryvinskyi_mega_menu_live_changed` and a log of publishes in `var/log/mega_menu.log`.
- Dictionaries for 26 locales. Most of the rows are machine-translated.
