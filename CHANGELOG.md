# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Every phrase in the dictionaries of all 26 locales. The new rows are machine-translated.
- Record store-local click totals for links in a current written menu, with version and device information.
- Record how often each submenu of the bar was opened and followed by a click inside it, in table
  `hryvinskyi_mega_menu_open`, with the days, versions, device classes and retention of the clicks.
- Record what visitors search for and the category they search from, in table `hryvinskyi_mega_menu_search_term`, for the
  30 days a review reads. A text that may name a person is never kept.
- Suggest a link that visitors search for, and moving a rarely used item out of the bar, from the shop's own numbers.
  Each suggestion says why, what it would change and what stays.
- Queue reviews of catalogue and menu activity. Applying a suggestion updates a draft or creates an undated campaign.
- Keep the moment a CMS page or a category is switched off, in table `hryvinskyi_mega_menu_switched_off`, from the save
  that switches it off until it is on again.
- Run menu updates in the `hryvinskyi_mega_menu` cron group. The separate address check uses a configurable local time.
- Follow a person's change in the Admin as soon as the Admin has answered, without cron: a category, a CMS page or
  block, a setting, and a product that empties or fills a category. The minute job follows every other change and
  whatever could not be written.
- A typed path of the shop is checked by looking it up in the shop, for each store view, without a request. The module
  requires `magento/module-url-rewrite`.
- An import tells for each missing link what goes with it when it is left out.
- A part's icon may come from any icon set the shop offers to choose from (`Hryvinskyi\Icons\Api\IconCatalogueInterface`).
  The set is kept as `set` beside the name in the part's own design. A set that is not offered, and a name its set does
  not hold, are refused with a sentence that names both. The checks of a design's fields are the `values` argument of
  `Model\Tree\Check\PartDesignChecker`, by the type of the field.
- The pool `Model\Check\WrittenMenuChecks` for checks of a menu as its store views show it. The draft is written once for
  each store view in a run, and every such check reads those menus.

- The check `without_products` warns of a link to a category that offers nothing to buy in a store view.
- A campaign without dates can be deleted.
- An import can leave out the dates of campaigns.

### Changed
- Suggestions about the catalogue count the products a category's page shows, and name the category with its path.
- A products block over a landing category takes the products of the categories below it.
- An address item without a typed address is kept in the draft and written as a title without a link.
- A change of a menu's own styles also cleans the pages that print its bar: they link the stylesheet by its content.
- A category group without a heading of its own is written without one. It no longer takes the category's name.
- The "All" link of a category group carries no number of products.
- A panel is described as starting with two columns, 3 and 9 of 12, the first with a category group, and a dropdown as
  starting with a category group. New category groups, links and filter links start with a heading, and a new group
  leaves out categories without products.
- The heading of a category group names no reference that stands in for it when it is empty.
- A products block whose source finds no product is written with its heading and no products. It is no longer left out.
- Moving a rarely used item out of the bar is suggested only for an item that stood in the bar all the days counted.
- Placing a menu also changes the version that waits for its time, and closes a request to publish the draft.
- A review that fails is logged with its exception.
- An export with a fault is refused with a sentence about what is wrong, beside the place in the file.
- The check `picture_weight` moved to `hryvinskyi/magento2-mega-menu-frontend`, which knows the pictures a page asks for.

### Fixed
- A link to a CMS page that is switched off keeps the page's name in the editor and the checks. With **Keep showing it**
  it stays in the menu under that name, with the address the page would have, as a link to a category does.
- A campaign that takes a part out and puts another in under the same ID is laid over the menu as one step. When the
  other part cannot stand there, the regular menu keeps its own.
- A menu whose header another menu took has one unpublished change, so publishing it again takes the header back.
- The change of what is live is announced even when the page cache cannot be cleaned; the failure is logged.
- A version published before a publication could be set for a time holds no placement. It no longer stops the schedule.
- When the writing of several menus fails part of the way, the pages of the menus already written are cleaned.
- An import that keeps a missing link as an address drops only the field that refuses it from a campaign's change of a
  part, and keeps the other fields of that change.

## [1.0.0] - 2026-12-04

### Added
- Kept drafts for the preview (`Model\Preview\KeptDrafts`), stored as JSON in the application cache under the tag
  `MEGA_MENU_PREVIEW` for 900 seconds, so they keep working with every cache type switched off; a flush loses them.
  Each read parses the tree and reads the Design again. `Model\Preview\KeptDraftMenu` writes the menu of one.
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
- Composer suggests `hryvinskyi/magento2-mega-menu-admin-ui`, `hryvinskyi/magento2-mega-menu-frontend` and
  `hryvinskyi/magento2-mega-menu-hyva`.
- The visit a preview address names (`Model\Visit\PreviewVisit`, made through
  `Model\Visit\Factory\PreviewVisitFactoryAdapter`); a visit asked for a given day; the sorted list of the parts a
  variant leaves out.
- A part's own design under `ds`: colours, type, spacing, corners and lines for an item, a category group in the bar
  or a dropdown, a column and each kind of block, an icon or a picture beside an item's title, and the panel an
  item opens. The tree parser and a change check it against the fields each kind describes (`Model\Tree\PartDesigns`,
  `Model\Tree\Check\PartDesignChecker`, a check of each type of field under `Model\Tree\Check\Design`); the icons a
  part may show are the `names` of `Model\Editing\PartIcons`, and every admin page prints their glyphs
  (`Model\Editing\PartIconGlyphNames`, a glyph names provider of `hryvinskyi/magento2-icons`, which the module
  requires). A picture, of a part or of a banner, is a .jpg, .jpeg,
  .png, .webp or .gif file below the media folder's `mega_menu/` or `wysiwyg/`.
- The written menu carries each part's own design, its picture made at the size it is shown at; the stored document
  keeps it under `ds`, and reads back only what a design field could hold.
- Column `styles_hash` of table `hryvinskyi_mega_menu_written`: the hash of what the menu's stylesheet prints — the
  Design's accent, each part's own design values and each swatch that is a colour. The bar's and the submenus'
  hashes leave those values out, and the tag `mgm_st_<menu id>` is cleaned when the stylesheet changes, when a menu
  is first written for a store view and when a written menu is removed.
- The regular version a menu shows now (`MenuVersionsInterface::regularInEffect()`), and the values a display rule
  names for one fact (`RuleTryingInterface::valuesNamed()`).
- The changes between two trees with their fields (`Model\Tree\TreeChangeList`, built over `TreeDiff`) and between
  two Designs (`Model\Menu\DesignChangeList`); `Model\Tree\StoredValueEquality` is the one comparison of stored values
  both use with `TreeDiff`.
- The checks of a menu's draft, run from one pool each module adds to, each saying ok when it finds nothing:
  `outside_address` (what the nightly check last found for each absolute address the draft links to),
  `switched_off` (a reference to a category or page a store view does not show), `picture_without_alt` (a picture
  with no words for it), `untranslated_titles` (titles typed for every store view, per store view in another language
  than the default one) and `picture_weight` (the heaviest submenu's pictures, a warning above 250 KB).
- Publishing a menu's draft at a set time (`PublishingScheduleInterface`): the draft is stored as the next regular
  version, live from that time, with the placement it gives the menu. The every-minute job applies it once, in its
  first run after the time: the menu is placed as a publish places it, its store views are written and the publish
  is announced once. A menu has at most one publish waiting; publishing again, now or for a time, takes its place,
  and it can be cancelled. Column `applied_at` of table `hryvinskyi_mega_menu_version`, with the data patch
  `MarkPublishedVersionsApplied` that records the versions published before as applied when they were saved.
- A nightly check of the absolute http and https addresses the menus link to, in their drafts, live regular versions
  and campaigns: cron job `hryvinskyi_mega_menu_check_addresses` at 03:10, in cron group
  `hryvinskyi_mega_menu_checks` with a process of its own. A run checks at most 500 addresses, those never checked
  first and then those checked longest ago, starts none after ten minutes, and never overlaps another run. Each
  address is asked with HEAD, and with GET only when HEAD is not allowed, follows at most three redirects, and has
  five seconds in all. An address is never requested when it is not http or https, carries a user name or password,
  or names a host any of whose addresses is private, loopback, link-local, shared, reserved or multicast; every
  redirect is checked the same way, and each request connects to the network address that was checked. What each
  address answered (`ok`, `dead`, `unreachable` or `refused`, with the status and the time) is kept in table
  `hryvinskyi_mega_menu_address_check`; an address no menu holds any longer is forgotten. The setting
  `hryvinskyi_mega_menu/checks/addresses` (on by default) switches the check off.
- A banner's picture is described as a `shownPicture` field; a new banner starts with a heading and a call to action,
  a new products block with a source, the whole catalogue and two products, and a new category group with the store
  view's root category, so each new block is whole once its picture is chosen. Titles of items and links name the
  reference an empty title stands in for (`fallbackField`); a block's heading left empty shows nothing.
- `LinkedThings` (names, addresses and product counts of what a draft links to) and `MediaPictureFiles` (size and
  weight of a picture below the media folder, read only inside the folders a menu shows pictures from).
- `CatalogueList` (the categories and CMS pages of a store view for a screen, with the names, addresses and
  product counts `LinkedThings` gives) and `ProductsRightNow` (what a products block of a draft would show today,
  through the registered product sources).
- A campaign without dates travels in an export file without `starts_at` and `ends_at`, and an import stores it
  without dates. A campaign has both dates or neither: a file with one of them, or with an end that is not after its
  start, is refused with the place of the date. The format keeps its number.
