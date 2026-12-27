# Mega menu engine for Magento 2

The engine of the mega menu: menus, their versions and schedule, display rules, the **written menu** (a menu's live tree answered from the catalogue for one store view and stored), export and import, the settings' defaults, the permissions, the cron jobs and the console commands. It prints nothing on the storefront and has no admin page: a storefront module prints a menu, and an admin module holds the page where menus are created, the editor that changes their drafts and the settings screen.

## What it does for a store

- **A menu** is a named navigation with an identifier (`main-menu`), a place and the store views it serves. Its place is the header, where it takes the theme's own menu once published, or by hand, printed by a widget or a layout block.
- **Versions.** A *regular* version is numbered, published and never edited. A *draft* is the working copy of the regular menu, at most one for each menu. A *campaign* is a named list of changes laid over the regular menu during its scheduled interval. It can also be saved without dates. Which version is live at an instant is the campaign that started latest among those running, otherwise the regular version in effect. A campaign's end instant is no longer part of it.
- **The menu is written when something it shows changes, and not when a page asks.** A page reads the written menu from a table of this package and queries nothing of the catalogue. A missing written menu is written on the first request that needs it, by the same writer.
- **A menu follows the catalogue.** A renamed category, a category added to a category group, a category that ran out of stock or came back, and a CMS page or block that changed reach the written menu with no publish: as soon as the Admin has answered when a person makes the change there, within two cron runs when an import, an API call or a console command does.
- **A draft is edited by a screen that knows no kind by name.** Every kind of part, shape of submenu and kind of reference describes itself (`describe()`), and the admin module's editor draws its forms and decides its drops from those descriptions. A kind another module adds is edited with no change to the editor. The engine also answers what the editor asks of the shop: a search over the categories and pages a menu can link to, the whole menu of a draft written for a store view in memory, a category group as a screen reads it, and the links a group becomes.
- **A draft saved while two people edit one menu is checked.** A save names the revision of the draft it read, and a save made against a revision the draft no longer holds is refused (`Exception\StaleDraftException`) with nothing stored.
- **Display rules** show a part to some visitors only: by customer group, by date, by the type of page, by the category page or the CMS page. A part whose rule fails is not written into the page at all, with everything inside it.
- **Export and import** move menus with their versions between shops. A link is written as a category's URL key path or a CMS page's identifier, so the file holds no row id of the shop it came from.

### Categories without products

A category is **empty** when nothing a visitor can buy is in it or below it, as `hryvinskyi/magento2-category-availability` counts (its README says what is listed and what "in stock" means). One setting and one field decide what an empty category does, and two more things follow emptiness and counts:

- **A Link to a Category Without Products** (`hryvinskyi_mega_menu/catalog/empty`): **Leave it out until it has products** (default) leaves out an item, or a link of a links block, that leads to such a category, with everything inside it. **Keep showing it** keeps it.
- **Leave out categories without products** (`hideEmpty` of a category group): leaves the empty subcategories out of the group.
- A tabbed submenu has one tab for each subcategory that has a product in stock, on its own page or below it. There is no switch.
- **With counts** (`count` of a category group) shows beside a category the number of products its page lists: those in stock where the shop hides out-of-stock products, every listed product where the shop shows them (**Stores** > **Settings** > **Configuration** > **Catalog** > **Inventory** > **Display Out of Stock Products**).

### What rewrites a written menu

| Change | Reaches the written menu |
|---|---|
| A menu published, placed, renamed or deleted | At once, in the same request. |
| A category, a CMS page or a CMS block saved, moved or deleted (the events `catalog_category_save_after`, `catalog_category_delete_after`, `category_move`, `cms_page_save_after`, `cms_page_delete_after`, `cms_block_save_after`, `cms_block_delete_after`) | Once the Admin has answered, for a change a person makes there; within two cron runs for any other change. A product save is no signal. |
| A category that became empty or stopped being empty (the availability package's listener) | Once the Admin has answered, for a change a person makes there; within two cron runs for any other change. A change of a figure alone is no signal. |
| The module's settings saved in the admin, and the sections **Inventory**, **Catalog** and **Web** | Once the Admin has answered. The module's own section also cleans the cached pages of the saved scope at once. |
| A campaign's start or end | Within one cron run. |
| A scheduled publication | The version takes effect at its UTC start. The minute job applies the placement and triggers a rewrite. |
| A day a display rule names | The pages of the menu are cleaned within one cron run of the store's calendar reaching that day. |
| The nightly job (03:40) | Product counts, the products of products blocks and the values of filter links are worked out again. |

**A person's change in the Admin is followed at once.** `Plugin\FollowChangesAfterResponse` runs after the answer to every POST request of the Admin was sent, so the save itself takes no longer:

1. The session is closed and, under PHP-FPM or LiteSpeed, the connection is ended. On another server the answer is flushed and the connection stays open until the work is done.
2. Failed cache purges are retried.
3. The availability of what the request changed is counted, up to 100 products and 100 categories (`RequestRecountInterface` of the availability package). A category that ran empty by it leaves a mark.
4. When there are marks, every menu is written once for all of them. The cached pages are cleaned when what they print changed.

A request that changed nothing the menus show costs a few short queries at this point. A page opened between the answer and the end of the write still shows the menu of before. Of two saves at the same time, the second waits up to 30 seconds for the write of the first, and writes again only when a mark is left. What fails is logged in `var/log/exception.log` and never reaches the save; the marks stay for the next change or the minute job. An import, an order, an API call, a console command, a queue consumer (**Update attributes** on the product grid runs in one) and a change of more than 100 products or 100 categories are followed by the minute job.

Figures follow a slower rhythm than structure. Names, addresses, order and presence follow the catalogue as the table says. Product counts, the products of a products block and the values of filter links are worked out when a menu is written again: every night, at each publish, when a category, a CMS page or a CMS block is saved, and when a category becomes empty or stops being empty. A product save, a price change or a stock change that leaves every category as it was does not write a menu again.

**Cached pages are cleaned only when what they print changed.** After a rewrite the old and the new written menu are compared, and the menu's cache tags are cleaned only when they differ (the header's tag only in the three cases listed under *Registrations*). A stock change that leaves a category neither empty nor newly filled cleans nothing.

**One writer at a time for one menu and store view.** Every writer — a publish, a placing, a switch, the scheduled pass, the first request that finds the written menu missing — reads the shop — what is live, the catalogue, the settings and the menu's own name and Design — and stores what it made of it while it holds the turn of that pair, so of two writes the one that read the newer state is the one kept. A menu deleted while a writer waited is not written: its deletion takes the written menus away and purges its pages. A writer waits at most two seconds for its turn: the scheduled pass comes round every minute, and a change of what is live leaves the written menus marked for it, so a write that had to give up is made then. A page request whose turn does not come is served without the menu rather than held longer; the write that is going on cleans the pages of the store view when it ends.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.x. The family is built and tested on 2.4.9.
- PHP 8.1 to 8.5, and the `intl` extension (category groups sort "A to Z" by the store view's language).
- `hryvinskyi/magento2-mega-menu-api`, `hryvinskyi/magento2-expression-tree`, `hryvinskyi/magento2-category-availability`, `hryvinskyi/magento2-icons`, `hryvinskyi/magento2-storefront-preview` and `hryvinskyi/magento2-clock`, each `^1.0`, and `psr/log` and `symfony/console`.
- The platform's Backend, Catalog, Catalog Inventory, CMS, Config, Cron, Customer, EAV, Sales, Store, Swatches and Theme modules.
- **The platform's cron, every minute.** See *Cron*.

## Installation

Run from the Magento root. `hryvinskyi/magento2-mega-menu-pack` installs this package with the rest of the mega menu.

```bash
composer require hryvinskyi/magento2-mega-menu
bin/magento module:enable Hryvinskyi_Clock Hryvinskyi_Icons Hryvinskyi_ExpressionTree Hryvinskyi_CategoryAvailability Hryvinskyi_MegaMenuApi Hryvinskyi_MegaMenu
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

`setup:upgrade` creates the tables listed under *Stored data*. Verify: `bin/magento module:status Hryvinskyi_MegaMenu` prints `Hryvinskyi_MegaMenu : Module is enabled`, and `bin/magento hryvinskyi:mega-menu:publish --help` describes the command.

The engine supplies the services behind the Admin editor and **Versions**. The editor saves a draft's tree, Design and placement, including display rules, screen visibility and column widths. Publishing applies the draft immediately or at a scheduled time. Campaigns store changes to the regular tree and can be saved without dates. The console commands below also publish and place menus. `hryvinskyi/magento2-mega-menu-pack` includes both the Admin and Storefront modules.

The editor and Versions send the reviewed draft revision for both immediate and scheduled publication. The engine checks it under the menu lock before replacing a pending publication. A mismatch returns HTTP 409 `stale_draft` and leaves the schedule intact.

A scheduled start must still be in the future after the menu is locked. Only a strictly future publication can be canceled or replaced. While a due version awaits placement, publishing compares the draft with that version's effective placement. An immediate publication supersedes any outstanding placements and keeps version numbering intact. Repeated store IDs count once.

## Export limits

- **A banner's picture does not travel in an export file.** The file names the picture by its path in the media folder; copy the file to the other shop's media folder by hand.
- **A live menu's unpublished draft is not exported.**

## Configuration

**Stores** > **Settings** > **Configuration** > **Hryvinskyi Extensions** > **Mega Menu**. The settings screen belongs to the admin module; the engine holds their defaults (`etc/config.xml`) and reads them through the contracts package's settings contracts, one per group (`Api\Config\MenuSwitchInterface`, `MenuScriptInterface`, `MenuLoadingInterface`, `LeftOutLinksInterface`, `VersionKeepingInterface`, `MenuLoggingInterface`).

| Field | Path | Scope | Default | Effect |
|---|---|---|---|---|
| **Enabled** | `hryvinskyi_mega_menu/general/enabled` | default, website | `1` (**Yes**) | **No** puts the theme's own menu back in this scope with the next page. Menus, versions and schedules are kept. |
| **Open and Close With** | `hryvinskyi_mega_menu/general/adapter` | default, website, store view | `auto` (**What the theme uses (detected)**) | The script that opens and closes the menu. The options are the script adapters the storefront modules register. |
| **Respect “Include in Menu”** | `hryvinskyi_mega_menu/catalog/include_in_menu` | default | `1` (**Yes**) | A category with **Include in Menu** set to **No** is left out of every category group. An item that links to it directly is still shown. |
| **A Link to Something That Is Switched Off** | `hryvinskyi_mega_menu/catalog/unavailable` | default | `hide` (**Leave it out until it is back**) | A link to a disabled category or CMS page, or one that is not in the store view. `show` is **Keep showing it**. |
| **A Link to a Category Without Products** | `hryvinskyi_mega_menu/catalog/empty` | default | `hide` (**Leave it out until it has products**) | See *Categories without products*. `show` is **Keep showing it**. |
| **Pictures in a Panel** | `hryvinskyi_mega_menu/loading/images` | default, website, store view | `open` (**Load when the panel first opens**) | `page` is **Load with the page**. A menu can set its own in its Design. |
| **Submenus** | `hryvinskyi_mega_menu/loading/submenus` | default, website, store view | `page` (**With the page**) | `needed` is **When first needed**. A menu can set its own in its Design. The storefront module's README says what each costs and gives. |
| **Hover Opens After** | `hryvinskyi_mega_menu/loading/hover_delay` | default, website, store view | `150` | Milliseconds, 0 to 1000. A value outside it is refused when saved, and the reader clamps a stored one into it. |
| **Keep Published Versions** | `hryvinskyi_mega_menu/versions/keep` | default | `25` (**The last 25 of each menu**) | `10` is **The last 10 of each menu**, `0` is **All**. A version that is live or scheduled is never removed. |
| **Log Publishing and Switching** | `hryvinskyi_mega_menu/developer/log` | default | `0` (**No**) | **Yes** writes each publish and each scheduled switch to `var/log/mega_menu.log`, one line each, with every cache tag it cleaned. |
| **Check Addresses Outside the Shop** | `hryvinskyi_mega_menu/checks/addresses` | default | `1` (**Yes**) | `0` stops outbound checks. The editor reports unchecked links. |
| **Start At** | `hryvinskyi_mega_menu/catalog/check_external_time` | default | `03:10` | Local default store time, in 24-hour HH:mm form. |
| **Count Clicks** | `hryvinskyi_mega_menu/clicks/enabled` | default, Website | `1` | Store daily aggregates of clicks and of opened submenus. **No** stops the data layer events too. |
| **Count Only With Consent for Statistics** | `hryvinskyi_mega_menu/clicks/consent` | default, Website | `1` | Consult installed consent guards for both channels. Without a guard, eligible clicks qualify. |
| **Also Send to the Data Layer** | `hryvinskyi_mega_menu/clicks/data_layer` | default, Website | `1` | Enable the optional event publisher. It runs only while **Count Clicks** is **Yes**. |
| **Keep Daily Totals For** | `hryvinskyi_mega_menu/clicks/keep_months` | default | `25` | `13` or `25` months, or `0` to keep all history. |
| **Look for Suggestions** | `hryvinskyi_mega_menu/suggestions/look` | default | `nightly` | `nightly`, `asked` for manual requests or `never`. With `never` the storefront counts no searches. |
| **Use AI Models** | `hryvinskyi_mega_menu/suggestions/ai` | default | `1` | Permit requests through a configured provider. |
| **Translate Titles** | `hryvinskyi_mega_menu/suggestions/ai_translate` | default | `1` | Allow model proposals for missing translations. |
| **Propose Wording and Regrouping** | `hryvinskyi_mega_menu/suggestions/ai_wording` | default | `1` | Allow shorter wording and alternative groupings. |
| **Outline the Parts of the Menu on the Storefront** | `hryvinskyi_mega_menu/developer/outline` | default, Website, Store view | `0` | Show part IDs and rules for explicitly allowed developer IP addresses. |

`bin/magento config:set` takes the stored value (`hide`, `needed`, `1`), not the label. **A setting saved with `bin/magento config:set` cleans no cached page and writes no menu again**, because the platform fires no event for it: flush the page cache afterwards (`bin/magento cache:clean full_page`), and the menus follow at the next nightly write or at a publish. A setting saved in the admin does both.

### Admin permissions

The package declares the resources, and the admin module checks them. Give a role the ones it needs under **System** > **Permissions** > **User Roles** > **Role Resources**.

| Resource id | Title | Where in the tree | Opens |
|---|---|---|---|
| `Hryvinskyi_MegaMenu::view` | **See the module** | **Content** > **Elements** | View dashboards, menus, editor, versions, comparisons, suggestions and reports. |
| `Hryvinskyi_MegaMenu::suggestions` | **Answer suggestions** | below **See the module** | Request or reject a review. Acceptance also requires **Change menus**. |
| `Hryvinskyi_MegaMenu::menus` | **Change menus** | below **See the module** | Manage menus, export and import, retain preview content, save drafts, copy campaigns, save and delete undated campaigns. |
| `Hryvinskyi_MegaMenu::publish` | **Publish and schedule** | below **See the module** | Publish, cancel a future publication, restore a regular version as the draft, schedule, unschedule or end a campaign. Saving or deleting a dated campaign requires both permissions. |
| `Hryvinskyi_MegaMenu::config` | **Change the settings** | **Stores** > **Settings** > **Configuration** | The section **Mega Menu** of the configuration. |

## Console commands

Each of the three acts as the user `console`, which is recorded as the actor of the change. Run each with `--help` first. The command of the availability package, `hryvinskyi:category-availability:refresh`, records no actor: its tables keep none.

```bash
bin/magento hryvinskyi:mega-menu:publish <identifier> --note="<a note>"
```

Makes the draft of the menu live as its next regular version, and prints `Published version <n> of “<name>”.` A menu for the header takes the header of every store view it serves. An unknown identifier, or a draft that does not differ from what is live, prints one line and exits with 1. A menu that was never published is published even when its draft is empty. `--note` is kept with the version.

```bash
bin/magento hryvinskyi:mega-menu:place <identifier> --store=<store view code> --store=<another code>
bin/magento hryvinskyi:mega-menu:place <identifier> --manual
```

Places a menu in the header of the store views named (repeat `--store`), or by hand (`--manual`: a widget or a layout block prints it). A header menu needs at least one `--store`. It prints where the menu is now. A menu that is not live yet takes those headers when it is published. The placement also goes into the draft and into a version that waits for its time, and closes a request to publish the draft. An unknown store view code exits with 1.

```bash
bin/magento hryvinskyi:mega-menu:import <file> --keep-missing-as-address
```

Imports every menu of an export file as a draft. A link to a category or CMS page this shop does not have is left out, or, with `--keep-missing-as-address`, kept as the address the file gives where one can be kept. One choice covers every missing link of the file. The command prints a line for each menu (`“<name>” (<identifier>): <n> versions, <n> links`) and a line for each missing link. It reads no more of the file than 2 MiB.

## Stored data

| Table | Holds |
|---|---|
| `hryvinskyi_mega_menu` | `menu_id`, `code` (unique), `name`, `place` (`header`, `manual`), `updated_at`, `updated_by`. |
| `hryvinskyi_mega_menu_store` | The store views a menu serves: `menu_id`, `store_id`. |
| `hryvinskyi_mega_menu_header` | The header slot: `store_id` (primary key), `menu_id`. One menu for each store view. |
| `hryvinskyi_mega_menu_version` | `version_id`, `menu_id`, `kind` (`regular`, `draft`, `campaign`), `number`, `name`, `tree` (JSON), `changes` (JSON), `design`, `placement`, `applied_at`, `live_from`, `starts_at`, `ends_at`, `saved_at`, `saved_by`, `note`, `revision` (save count from 1, including saves of the draft's tree, Design or placement and each campaign's own changes). |
| `hryvinskyi_mega_menu_written` | The written menu: `menu_id`, `store_id` (primary key together), `revision`, `bar_hash`, `submenus_hash`, `styles_hash`, `rules`, `flags`, `document`, `rule_dates`, `next_change_at`, `written_at`, `checked_on`. Its `revision` is a hash of what a store view is shown, not the version's counter. |
| `hryvinskyi_mega_menu_address_check` | `url_hash` (primary key), `url`, `checked_at`, `status_code`, `outcome`. |
| `hryvinskyi_mega_menu_switched_off` | Since when a CMS page or a category is switched off: `kind`, `reference` and `store_id` (primary key together; 0 for every store view), `switched_off_at`. A thing that is on again has no row. |
| `hryvinskyi_mega_menu_search_term` | What visitors search for: `store_id`, `search_day` (a day of the store view), `category_id` (the category the search began in, 0 for none) and `term` (primary key together), `searches`. A row leaves after the 30 days a review reads. |
| `hryvinskyi_mega_menu_stale` | Why the written menus must be written again: `reason` (primary key: `catalogue`, `availability`, `settings`, `nightly`), `mark`, `marked_at`. |

Instants are stored in UTC. The address check stores full URLs, including queries. A banner's pictures are resized into `pub/media/mega_menu/cache/<width>x<height>/`, and the log is `var/log/mega_menu.log`.

Magento's `flag` table holds outstanding publication notifications under `hryvinskyi.megamenu.published.<versionId>` and failed writer purges under `hryvinskyi.megamenu.purge.<id>`. The latter store the exact list of cache tags as JSON in `flag_data`. A later write can find no change and produce no tags, so the minute job retries each saved batch and removes it only on success.

A search is kept as text that anybody may have typed. It is stored in small letters with single spaces, 2 to 64 characters long. A text with an `@` or five digits in a row is never kept, because it may be an address, a telephone or an order number. No visitor, session or address is stored with it.

### Cron

| Job | Schedule | Does |
|---|---|---|
| `hryvinskyi_mega_menu_tick` | `* * * * *` | Retries failed writer purges, rewrites stale menus, applies due publications, delivers outstanding notifications, switches campaigns and invalidates pages affected by date rules. |
| `hryvinskyi_mega_menu_nightly` | `40 3 * * *` | Marks every menu for a rewrite. |
| `hryvinskyi_mega_menu_check_addresses` | `* * * * *` | Once per day, from the first run at or after the configured local time, checks absolute HTTP and HTTPS links, in as many runs as it takes. |
| `hryvinskyi_mega_menu_suggestions` | `* * * * *` | Processes queued proposal requests. |
| `hryvinskyi_mega_menu_suggestions_nightly` | `20 3 * * *` | Removes the searches older than a review reads, and queues reviews when nightly reviews are enabled. |
| `hryvinskyi_mega_menu_click_cleanup` | `20 3 * * *` | Removes daily totals of clicks and of openings outside the retention window. |

Run the `hryvinskyi_mega_menu` group every minute. The separate `hryvinskyi_category_availability` group updates stock counts. Settings shows the last menu tick through `ScheduledWorkInterface::lastRunAt()`.

`DuePublishes` processes placements by `live_from` and then `version_id`. If a placement fails, later placements for the same menu or any requested header wait for the next run. Each deferred placement also holds its own menu and requested headers for the rest of the pass. Independent placements proceed.

A typed path of the shop is not requested when a draft is checked. It is looked up in the shop's routes, URL rewrites and CMS pages, for each store view, and a path the shop has nothing at is an error at once. A path only a visit can judge, such as a file or a path another module's router may answer, waits for the nightly check. More lookups are added in the argument `lookups` of `Model\Check\Address\ShopPaths`.

The address check runs separately in `hryvinskyi_mega_menu_checks`. A run checks up to 500 URLs, unchecked first and then oldest first, and stops starting checks after ten minutes; the next runs go on until every URL was checked once that night. It rejects credentials and hosts without exclusively public addresses at every hop. It allows up to three redirects within a five-second request budget. Set **Check Addresses Outside the Shop** to **No** to disable it.

## The stored tree

A version holds its tree as JSON. The document is `{"v": 1, "kids": [...]}`, and every part has an `id` (1 to 40 letters, digits, `_` or `-`, the same from version to version) and a kind `k`. Children are in `kids`, last. The parser is strict: a field a kind does not declare is refused with its place (`kids[0].colour`). A tree holds at most 2,000 parts and is at most 2 MiB.

```json
{
  "v": 1,
  "kids": [
    {"id": "i_sale", "k": "item", "t": {"*": "Sale"}, "link": {"k": "url", "u": "/sale.html"}, "badge": "New",
     "cond": {"type": "mega_menu/combine", "aggregator": "all", "conditions": [
       {"type": "customer_group", "attribute": null, "operator": "()", "value": "2,3", "is_value_processed": false}]}},
    {"id": "i_women", "k": "item", "t": {"*": "Women", "de": "Damen"}, "link": {"k": "cat", "id": 2}, "sub": "mega",
     "kids": [
       {"id": "c_cats", "k": "col", "w": 3, "bw": {"standard": {"l": 4}}, "hide": {"standard": {"xl": true}},
        "kids": [{"id": "b_cats", "k": "cats", "root": {"k": "cat", "id": 2}, "depth": 2, "sort": "name", "count": true}]},
       {"id": "c_help", "k": "col", "w": 9, "kids": [
         {"id": "b_help", "k": "links", "t": {"*": "Help"},
          "kids": [{"id": "l_contact", "k": "link", "link": {"k": "cms", "id": "contact"}}]},
         {"id": "b_banner", "k": "banner", "img": {"file": "mega_menu/spring.jpg", "w": 600, "h": 300},
          "alt": {"*": "Spring"}, "t": {"*": "Spring"}, "cta": {"*": "Shop"}, "link": {"k": "cat", "id": 2}, "tone": "light"}]}]}
  ]
}
```

- **A title** (`t`, and `alt`, `kicker`, `cta` of a banner) is a map from a store view code to text, with `*` for the default: the store view's text if there is one, otherwise `*`, otherwise the name of the category or page the part links to. A category's or page's name is never copied into a menu.
- **A reference** (`link`, `root`, `cat`, and the `src` of an item) is always an object whose `k` names its kind: `{"k": "cat", "id": 12}` (a category by its row id), `{"k": "cms", "id": "contact"}` (a CMS page by its identifier), `{"k": "url", "u": "/x"}` (an address: a path, an absolute `http` or `https` address, a `#` anchor, `mailto:` or `tel:`), `{"k": "none"}`, and for what a block reads `{"k": "root"}` (the store view's root category) and `{"k": "tab"}` (the category of the tab the block is in). Each field takes only some of the kinds, named in the table below. The `src` of a `products` block is not a reference: it is the plain code of a product source.
- **A screen** field (`hide`, `bw`) is keyed by breakpoint set and then by the theme's breakpoint name, because two sets can have a breakpoint of the same name and another width: `"hide": {"standard": {"xl": true}}` hides a part on `xl` in the set `standard`, and `"bw": {"standard": {"l": 4}}` makes a column 4 of 12 from `l`. The `phone` key in `hide` applies below the bar breakpoint.

| Kind `k` | Stands | Fields |
|---|---|---|
| `item` | in the bar, or in a dropdown | `t`, `link` (required: `cat`, `cms`, `url` or `none`), `sub` (`none`, `drop`, `mega` or `tabs`; default `none`), `w` (`full`), `badge` (up to 40 characters), `hl` (flag), `cond`, `hide`, `src` (`cat` or `root`; required by `tabs`) |
| `col` | in a panel | `w` (1 to 12, required), `bw`, `hide` |
| `link` | in a `links` block | `t`, `link` (required: `cat`, `cms` or `url`; a `link` part takes no `none`), `badge` |
| `cats` | among the links, or in a column | `t`, `root` (required), `rest`, `depth` (1 or 2), `sort` (`pos`, `name` or `count`), `hideEmpty`, `viewAll`, `show` (`links` or `tiles`), `count`, `max` (0 to 50, 0 is no limit), `ov`, `cond`, `hide` |
| `links` | in a column | `t`, `cond`, `hide`; children of kind `link` only |
| `banner` | in a column | `img` (`file`, `w`, `h`; required), `alt`, `kicker`, `t`, `cta`, `link`, `tone` (`dark` or `light`), `cond`, `hide` |
| `cms` | in a column | `ident` (required: a CMS block's identifier, letters, digits, `-` and `_`, at most 255 characters), `t`, `cond`, `hide` |
| `filter` | in a column | `t`, `attr` (required), `cat` (`cat`, `root` or `tab`; required), `show` (`links` or `swatches`), `count`, `cond`, `hide` |
| `products` | in a column | `t`, `src` (the code of a product source, as text: `new`, `sale` or `best`; required), `cat` (`cat`, `root` or `tab`; required), `n` (1 to 4; required), `cond`, `hide` |

A submenu `drop` is a dropdown and nests up to three levels. `mega` is a panel of columns on a twelve-column grid, and `tabs` is a panel with a tab for each subcategory of `src`, each tab holding the columns of its own panel; both open from the bar only. In a category group `sort` is `pos` (the catalogue's order), `name` (A to Z in the language of the store view) or `count` (most products first), `rest` leaves out the categories an item of the bar links to, `ov` is a list of overrides (`cat`, `t`, `hide`, `badge`), and `viewAll` adds a link to the category. A banner's `img.file` is a path in the media folder that starts with `mega_menu/` and ends in `.jpg`, `.jpeg`, `.png`, `.webp` or `.gif`.

A **display rule** (`cond`) is a group of conditions of the type `mega_menu/combine`, written as `hryvinskyi/magento2-expression-tree` writes them. The facts:

| Field | Operators | Values |
|---|---|---|
| **Customer group** (`customer_group`) | `==`, `!=`, `()`, `!()` | Customer group ids. |
| **Date** (`date`) | `==`, `>=`, `<=`, `>`, `<` | The store's calendar day, `YYYY-MM-DD`. |
| **Page type** (`page_type`) | `==`, `!=`, `()`, `!()` | `home`, `category`, `product`, `cms`, `search`, `cart`, `account`. |
| **Category page** (`category_page`) | `==`, `!=`, `()`, `!()` | Category ids. It holds on the page of that category only, and not on the page of its subcategory. |
| **CMS page** (`cms_page`) | `==`, `!=`, `()`, `!()` | CMS page identifiers. |

A fact about the page is not given for a visit that is no page in particular, so a rule on it is passed over there.

### A menu's Design

A menu's `design` is JSON with these keys, all optional: `align` (`center` or `left`), `caps` (true or false; default true), `from` (the breakpoint the bar starts at, for each breakpoint set: `{"standard": "l"}`), `trigger` (`hover` or `click`), `anim` (`fade`, `shift` or `none`), `mobile` (`drill` or `accordion`), `images` (`open` or `page`; empty follows the setting) and `submenus` (`page` or `needed`; empty follows the setting). The `hl` accent accepts an empty string or `#` and six hex digits. The `bottom` flag enables the phone bottom bar and defaults to false. A key the reader does not know is refused with its place.

### New menus

A menu is created through `MenuManagementInterface::create()`, which the admin page calls, from a seed:

| Seed | The draft starts as |
|---|---|
| `catalogue` (**The catalogue, as the theme shows it**) | One category group that follows the top level of the catalogue, two levels deep, in the catalogue's order, leaving out categories without products. |
| `copy` (**A copy of a menu**) | The live version of another menu, without its campaigns and its schedule. |
| `empty` (**Nothing**) | An empty bar. |

The identifier is worked out from the name: the name is lower-cased byte by byte, every run of characters outside `a-z` and `0-9` becomes one `-` (`&` is such a character, and so is every letter with an accent), dashes at the ends are dropped, the result is cut to 64 characters (the width of the column) with no dash left at its end, and an empty result is `menu`. "Main menu" gives `main-menu`, "Trade & B2B" gives `trade-b2b`, "Café Crème" gives `caf-cr-me`, `!!!` gives `menu`. A taken identifier is refused when a menu is created; a copy and an import take the next free one (`main-menu-copy`, `main-menu-2`), shortened where needed so that the tail still fits 64 characters.

### The export file

```json
{
  "mega_menu_export": 1,
  "shop": "shop.example",
  "exported_at": "2026-12-04 10:00:00",
  "menus": [
    {
      "code": "main-menu", "name": "Main menu", "place": "header",
      "design": {"trigger": "hover", "anim": "fade", "mobile": "drill"},
      "regular": {"v": 1, "kids": [
        {"id": "i_lookbook", "k": "item", "t": {"*": "Lookbook"},
         "link": {"k": "cat", "path": "lookbook-ss27", "address": "/lookbook-ss27.html"}}]},
      "campaigns": [{"name": "Spring sale", "starts_at": "2027-03-01 00:00:00", "ends_at": "2027-03-08 00:00:00", "changes": []}]
    }
  ]
}
```

The first member names the format and holds its number. A category is `{"k": "cat", "path": "<URL key path>", "address": "<address>"}` and a CMS page `{"k": "cms", "id": "<identifier>", "address": "/<identifier>"}`; each is read back by its path or identifier, so a link lands on the category with the same URL key path in a shop whose row ids differ. Instants are UTC. A campaign has both `starts_at` and `ends_at` or neither; a campaign without dates is written without both members and arrives without dates. A campaign with one of them, or whose `ends_at` is not after its `starts_at`, is refused with the place of the date. The limits are 2 MiB for the text, 40 levels of nesting, 50 menus, 50 campaigns for each menu and 5,000 references.

A menu arrives as "‹name› (imported)" with the next free identifier, the file's place and Design, no store view, its draft and its campaigns. Nothing is live, no page is purged. A file whose first member is not `mega_menu_export` is refused as not a menu export, with the name of the member it starts with, and nothing is written.

Campaign imports adjust positions for omitted siblings. When a surviving addition reuses an omitted part's ID, the importer removes the old slot before calculating the new position. Later additions count the replacement once.

## Limits

- **The schedule runs from cron, and so does what no person changes in the Admin.** Campaigns, scheduled publications, date rules, orders, imports, API calls, console commands and queue consumers wait for the minute job. See *Cron*.
- **With the indexers on Update by Schedule, a category's own product list waits for the index cron.** A category that got its first products on its own page counts as empty until then. A product's own save is followed at once.
- **`bin/magento config:set` writes no menu again and cleans no page.** See *Configuration*.
- **Changing the root category of a store** is not a signal of its own. The written menus follow it at the nightly write, or at once when any category is saved.
- **Pictures.** The platform's GD image adapter cannot open `.webp`, so a banner whose source is a `.webp` file is left out of the written menu (and logged). Nothing removes the files in `pub/media/mega_menu/cache` that were made from a source since replaced. A media folder that is not on the local disk has not been tried.
- **A products block.** A menu with a products block carries the cache tags of the products it shows (`cat_p_<id>`, and the bare `cat_p` that the platform cleans when every product may have changed), so the cached pages that print the block are rebuilt when a product changes. The storefront module's README says how to keep that off the pages.
- **The "Best sellers" source** reads the orders of the last 30 days once for every products block of every tab, store view and menu at each write. On a shop with many orders that is the first place to look when a write is slow.
- **A link to a category is built from the store view's own configuration**, not from the platform's link base: a store view whose base address is left at `{{base_url}}` takes the platform's answer.

## Registrations

| Where | What |
|---|---|
| Preferences | Every contract of `hryvinskyi/magento2-mega-menu-api` and the engine's own stores and services. |
| Event `hryvinskyi_mega_menu_live_changed` | Carries `menu_id`, `reason` (`published`, `placed`, `renamed`, `deleted` or `switched`) and `store_ids` for affected headers. On a live menu, scheduling, replacing or canceling a future publication dispatches `switched` with empty `store_ids` after commit. Immediate and scheduled publications purge headers and dispatch the event after commit. The minute job records the scheduled announcement and affected store views in the placement transaction. If delivery fails or the job stops before acknowledgement, the next run retries delivery without applying the placement again. Listeners must tolerate repeat delivery. `Observer\FollowLiveChange` routes each reason through `Model\Write\LiveChange\LiveChangeReactions`. Register a reaction for any new reason. |
| Events of the catalogue and CMS | `catalog_category_save_after`, `catalog_category_delete_after`, `category_move`, `cms_page_save_after`, `cms_page_delete_after`, `cms_block_save_after`, `cms_block_delete_after` (`Observer\MarkCatalogueStale`). |
| Events of the settings | `admin_system_config_changed_section_hryvinskyi_mega_menu` (`Observer\FollowOwnSettingsSaved`, a virtual type of `Observer\FollowSettingsSaved` with the reaction that also cleans the pages of the saved scope), and `..._cataloginventory`, `..._catalog`, `..._web` (`Observer\FollowSettingsSaved`). |
| Pool `Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool` | Item `hryvinskyi_mega_menu`: marks the written menus stale when a category became empty or stopped being empty. |
| Plugin on `Magento\Framework\App\Response\Http` (Admin only) | `Plugin\FollowChangesAfterResponse`, after `sendResponse()`: follows a person's change once it is answered (*What rewrites a written menu*). |
| Cache tags | `mgm_<menu id>` (what the bar prints, and the address of the menu's own stylesheet beside it), `mgm_st_<menu id>` (that stylesheet), `mgm_s_<menu id>` (the submenus) and `mgm_h_<store view id>` (the header of a store view, which every page of the store view carries). A header that changes hands is purged by the live change itself, before the event is dispatched. A write cleans the header tag in three cases only: the first write of a menu for a store view, a menu that starts or stops having a display rule about the page, and the removal of a written menu from a store view. Saving the module's own section of the configuration cleans it too, for the scope saved. |
| Tables | The six above. |
| Cron | The two jobs above. |
| Console | The three commands above. |
| ACL | The four resources above. |
| Log | `var/log/mega_menu.log`, while **Log Publishing and Switching** is **Yes**. |

## Extension points

The interfaces a member implements are `@api`, in `hryvinskyi/magento2-mega-menu-api`. Of the pool classes below, `ThemeFamilies` and `ScriptAdapters` carry `@api`; the others are the engine's own and carry no `@api` mark. Add to a pool only in your module's **global** `etc/di.xml`: an area `di.xml` that names the argument replaces the whole list in that area instead of adding to it.

| To add | Implement | Pool class | Argument | Members now |
|---|---|---|---|---|
| A reference kind | `Api\LinkKindInterface` (it extends `Api\Reference\ReferenceCheckInterface`, `ReferenceResolverInterface` and `PortableReferenceInterface`; add `Api\Reference\ReferenceSearchInterface` to make it searchable) | `Hryvinskyi\MegaMenu\Model\Reference\LinkKinds` | `kinds` | `cat`, `cms`, `url`, `none`, `root`, `tab` |
| A block kind | `Api\BlockKindInterface` | `Hryvinskyi\MegaMenu\Model\Block\BlockKinds` | `kinds` | `cats`, `links`, `banner`, `cms`, `filter`, `products` |
| A kind of part that gives a menu its shape | `Api\Tree\StructuralKindInterface` | `Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds` | `structural` | `item`, `col`, `link`, `cats` |
| A shape of submenu | `Api\Tree\SubmenuStructureInterface` | `Hryvinskyi\MegaMenu\Model\Tree\Structure\SubmenuStructures` | `structures` | `none`, `drop`, `mega`, `tabs` |
| A product source | `Api\ProductSourceInterface` | `Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources` | `sources` | `new`, `sale`, `best` |
| A seed | `Api\MenuSeedInterface` | `Hryvinskyi\MegaMenu\Model\Menu\Seed\MenuSeeds` | `seeds` | `catalogue`, `copy`, `empty` |
| A visit fact | `Api\VisitFactInterface` | `Hryvinskyi\MegaMenu\Model\Visit\VisitFacts` | `facts` | `customer_group`, `date`, `page_type`, `category_page`, `cms_page` |
| A page type | a virtual type of `Hryvinskyi\MegaMenu\Model\Visit\PageType` | `Hryvinskyi\MegaMenu\Model\Visit\PageTypes` | `types` | `home`, `category`, `product`, `cms`, `search`, `cart`, `account` |
| A theme family | `Api\Storefront\ThemeFamilyInterface` | `Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies` | `families` | the storefront modules' |
| A script adapter | `Api\Storefront\ScriptAdapterInterface` | `Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters` | `adapters` | the storefront modules' |

**What a pool finds a member by** differs from pool to pool, and `setup:di:compile` stays green with a wrong item name, so the fault shows only as a member that is never reached.

| Pool | Finds a member by | A wrong item name costs |
|---|---|---|
| `LinkKinds`, `BlockKinds`, `PartKinds`, `SubmenuStructures`, `ProductSources`, `VisitFacts`, `PageTypes`, `ScriptAdapters` | The member's own `getCode()` | Nothing. The name only lets another module replace or remove the item. |
| `BlockRenderers`, `SubmenuRenderers` (storefront module) | The member's own `getKind()` | Nothing, as above. |
| `FamilyPresentations` (storefront module) | The item name, read as the theme family's code | The family has no presentation: it prints no stylesheet and no critical style, and the menu brings its own button and drawer. |
| `AdapterBootstraps` (storefront module) | The item name, read as the script adapter's code | The adapter has no bootstrap: the menu's script is never started, and the submenus always come with the page. |
| `ThemeFamilies` | Nothing: the list is walked in `sortOrder` order and the first family whose `matches()` accepts the theme wins | Nothing for the name. A family sorted after the one that matches every theme (the storefront module registers it with `sortOrder` 1000) is never reached. |
| `MenuSeeds` | Nothing: the list is offered in `sortOrder` order, and a seed is picked by its own `getCode()` | Nothing for the name. The `sortOrder` decides the order the seeds are offered in. |
| `Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool` | Nothing: every listener is told | Nothing. The name only appears in the log line of a listener that failed. |
| `Hryvinskyi\ExpressionTree\Model\OperatorPool` | The member's own `getCode()` | Nothing, as the first row. |

A block kind or a reference kind also needs the part or the field it names to be one the tree's parser knows: a block stands in a column, its own `check()` decides which fields it takes, and `write()` answers what the storefront prints (or null to leave the block out). A block kind needs a renderer in the storefront module (see its README).

### Add a product source

This package registers its three sources like this, and another module adds an item of its own to the same argument:

```xml
<type name="Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources">
    <arguments>
        <argument name="sources" xsi:type="array">
            <item name="new" xsi:type="object">Hryvinskyi\MegaMenu\Model\Product\Source\NewestFirst</item>
            <item name="sale" xsi:type="object">Hryvinskyi\MegaMenu\Model\Product\Source\OnSale</item>
            <item name="best" xsi:type="object">Hryvinskyi\MegaMenu\Model\Product\Source\BestSellers</item>
        </argument>
    </arguments>
</type>
```

`productIds()` answers up to `$limit` product ids of a category, best first. The code of the source is what a `products` block's `src` names. The three here are **Newest first**, **On sale** and **Best sellers**.

### Add a page type

A page type is described by data: a virtual type of `Hryvinskyi\MegaMenu\Model\Visit\PageType` with a code, a translated label, the full action names that show it and the beginnings of full action names that show it. The first type that covers a page's full action name wins.

This package registers the home page like this; the pool `PageTypes` holds the seven types of the table above, and another module adds an item of its own:

```xml
<virtualType name="Hryvinskyi\MegaMenu\Model\Visit\PageType\Home" type="Hryvinskyi\MegaMenu\Model\Visit\PageType">
    <arguments>
        <argument name="code" xsi:type="string">home</argument>
        <argument name="label" xsi:type="string" translate="true">Home</argument>
        <argument name="actions" xsi:type="array">
            <item name="home" xsi:type="string">cms_index_index</item>
        </argument>
    </arguments>
</virtualType>
<type name="Hryvinskyi\MegaMenu\Model\Visit\PageTypes">
    <arguments>
        <argument name="types" xsi:type="array">
            <item name="home" xsi:type="object">Hryvinskyi\MegaMenu\Model\Visit\PageType\Home</item>
        </argument>
    </arguments>
</type>
```

`prefixes` (beginnings of full action names) takes the place of `actions` for a type such as `account`, which covers every action that starts with `customer_account_`.

### Add a reference kind, a block kind, a seed or a visit fact

Each is a class registered the same way, with the pool class and argument from the table. The real registrations are in this package's `etc/di.xml`: `LinkKinds` → `kinds`, `BlockKinds` → `kinds`, `MenuSeeds` → `seeds` (with a `sortOrder` on each item) and `VisitFacts` → `facts`. A visit fact answers `valuesFor($visit)` with the values of a visit (or null when the fact is not given for that visit), `getOperators()` with the operator codes a rule may use on it, and `isAboutPage()` with whether it needs the page, which decides whether a menu is written into each page or can be cached as a fragment of its own.

### Be told that a menu went live

Listen for the event `hryvinskyi_mega_menu_live_changed`, in your module's `etc/events.xml`.

### Add a theme family or a script adapter

The two registries are filled by a storefront module. The storefront module's README, *Extension points*, shows both, with the presentation and the bootstrap that go with them.

### Describe a kind so the editor can edit it

A block kind, structural kind, submenu shape or reference kind describes itself through `describe()`. The factories in `Api\Editing` define fields, groups, display conditions and starting values. A part can also describe its own Design under `ds`. The editor uses `Data\Editing\FieldType` for controls including rules, screen visibility, column widths, colors, icons and pictures.

- **It agrees with `check()`.** A field a description calls required is a field `check()` refuses a part without, and a place it names is a place the kind accepts. The editor mirrors the rules for feedback and the engine checks again on save, naming the place of a fault.
- **A field left out of the description is kept.** The editor writes a part back with every field it does not draw as it found it.
- **A kind that answers null is left out.** A part of it is shown without a form and kept whole.
- **A required field with no starting value is the person's to fill.** Until it is, the draft cannot be saved and the editor says where.
- **Where a block kind and a structural kind answer for one code, the structural kind is the description**, as it is for the parser.

### Search what a menu can link to

`Api\LinkSearchInterface::find()` asks every reference kind that implements `Api\Reference\ReferenceSearchInterface`, in the order they are registered, and passes over the rest. The engine's `cat` (categories enabled and in the store view's catalogue, by name) and `cms` (pages enabled and assigned to the store view, by title) kinds search; `url`, `none`, `root` and `tab` name nothing a person could look for and do not. A kind answers at most the limit it is given, and a page of the search says whether another follows without counting the catalogue.

### List the catalogue for a screen

`Api\Reference\CatalogueListInterface::of()` lists every category below the store view's root category, switched-off ones too, depth first: a category is followed by the categories below it, and siblings keep the catalogue's order. A category stands at depth 1 directly below the root. Its name, address and product count are the ones `Api\Editing\LinkedThingsInterface` gives a reference to it, from the same readers: the count is of the products in stock when the shop hides products out of stock, otherwise of all the products its page lists. A category is marked as named in the view's own words when the view holds a value of `name` of its own. CMS pages come one per identifier, a switched-on page before a switched-off one and a page assigned to the view before one assigned to every view, with switched-off ones marked.

`isTabEligible()` requires an active category with stock in its branch, independently of the displayed count. Tabs ignore **Include in Menu**. Automatic groups check `isIncluded()`, activity, the group's visibility rules and branch stock when `hideEmpty` is enabled.

`Api\Product\ProductsRightNowInterface::of()` runs the product source the block names with the facts of a write for the store view, outside any tab, and names each product the view has, in the source's order. A product the view does not have is left out.

### Editing a draft

`Api\Version\VersionEditingInterface::saveDraft()` takes `Data\Version\DraftContentInterface` and the revision the caller read the draft at. The draft's row is locked inside one transaction, the revision is compared, and the draft's revision increases by one even for a Design or placement change alone, or `Exception\StaleDraftException` is thrown and nothing is stored. A caller that passes no revision (an import, a command) replaces the draft as it stands. A save stamps the menu's `updated_at` and `updated_by` and changes nothing a visitor sees: no menu is written, no stale mark is set, no cache tag is cleaned and no event is dispatched.

`Api\DraftMenuInterface::menuOf()` writes the draft for a store view with the writer a publish uses and hands the result back in memory. `Api\Editing\CategoryGroupViewInterface` and `CategoryGroupConversionInterface` answer from the same rule that decides what a category group prints (`Model\Write\CategoryGroup`), which names the reason it leaves a subcategory out, so what a screen says is left out is what the storefront leaves out. Turning a group into links emits references to the categories and the titles and badges typed for them, never one store view's names, and only for a group standing in a column.

`Api\Version\VersionEditingInterface::saveCampaignTree()` takes the full edited tree and the key from `Api\Version\MenuVersionsInterface::campaignBaseKey()` for its base. The base is the regular version in effect or the draft before first publication. A replacement also requires the campaign's revision.

`Api\Preview\KeptDraftsInterface` retains a menu-specific copy in the application cache for 15 minutes, through `hryvinskyi/magento2-storefront-preview`. After a flush an editable preview posts again. A view-only campaign needs another load of the same version. `Api\Preview\KeptDraftMenuInterface` builds the preview in memory. `Api\Check\MenuChecksInterface` runs the configured providers on the retained content.

## Versioning

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). What changed in each version is in [CHANGELOG.md](CHANGELOG.md).

## Tests

Run from the Magento root.

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/MegaMenu/phpunit.xml.dist`.
- Integration: the platform's harness in `dev/tests/integration`, one run at a time against its own database. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/MegaMenu/Test/Integration`. A change to `db_schema.xml` needs the harness's database rebuilt. A test of code that runs after a commit needs `#[DbIsolation(false)]` and removes what it left.
- Static analysis: `vendor/bin/phpstan analyse -c app/code/Hryvinskyi/MegaMenu/phpstan.neon.dist` and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/MegaMenu/phpcs.xml.dist app/code/Hryvinskyi/MegaMenu`. The package's `phpstan.neon.dist` already sets level 10, which needs PHPStan 2.x: PHPStan 1.x has no level 10 and stops with `Level config file … config.level10.neon was not found`.

## Translations

The wording ships in `en_US` and 25 more locales: the official languages of the European Union, Norwegian Bokmål and Ukrainian. Every dictionary covers every phrase. The translations are machine-made and no native speaker has read them. Override a phrase in a theme or a language pack.
