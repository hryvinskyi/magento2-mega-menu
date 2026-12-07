# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-04

### Added
- Menus with an identifier worked out from their name, a place (the header, or by hand) and the store views they
  serve, in tables `hryvinskyi_mega_menu`, `hryvinskyi_mega_menu_store` and `hryvinskyi_mega_menu_header`; creating,
  renaming, duplicating, placing and deleting them (`MenuManagementInterface`), with the seeds `catalogue`, `copy` and
  `empty`.
- Versions in table `hryvinskyi_mega_menu_version`: regular, draft and campaign. Publishing the draft as the next
  regular version, keeping the last 10, 25 or all published versions, and the schedule that says which version is
  live at an instant.
- The stored tree of a menu, read strictly and printed back unchanged: items, dropdowns, panels, tabs, columns and
  the blocks category group, links, banner, CMS block, filter links and products; the reference kinds `cat`, `cms`,
  `url`, `none`, `root` and `tab`; the product sources `new`, `sale` and `best`.
- The written menu of each menu and store view, in table `hryvinskyi_mega_menu_written`, written by one writer at a
  time for one menu and store view, when something it shows changes: a publish, a campaign's start or end, a change in the catalogue or in CMS, a category becoming empty
  or stopping being empty, a saved setting, the nightly refresh, and the first request that finds it missing. Cached
  pages are cleaned through the tags `mgm_<menu id>` and `mgm_s_<menu id>` only when what they print changed, and
  through `mgm_h_<store view id>` when a menu is first written for a store view, when it starts or stops having a
  display rule about the page, and when a written menu is removed; a header that changes hands is purged by the live
  change itself.
- Display rules on any part by customer group, date, page type, category page and CMS page; the variant of a visit,
  so visits shown the same parts share one cached copy.
- Cron jobs `hryvinskyi_mega_menu_tick` (every minute) and `hryvinskyi_mega_menu_nightly` (03:40).
- Export and import of menus with their versions and Design as one JSON file that holds no row id of the shop, with a
  preview that writes nothing and a choice for each link to something the other shop does not have.
- Console commands `hryvinskyi:mega-menu:publish`, `hryvinskyi:mega-menu:place` and `hryvinskyi:mega-menu:import`.
- The settings' defaults and the readers behind the contracts package's settings contracts, and the permissions
  `Hryvinskyi_MegaMenu::view`, `::menus`, `::publish` and `::config`.
- The event `hryvinskyi_mega_menu_live_changed`, and the registries of theme families and script adapters that
  storefront modules fill.
- A log of publishes and switches in `var/log/mega_menu.log`, switched on by a setting.
