# Architecture

Where each rule of the plugin lives. One rule, one owner: change it in the owner, never restate it in a caller.

| Concern | Owner | Guard test |
| --- | --- | --- |
| What each core component is (HTML, placeholder text, docs, variants), its default category and default audience | `data/core_components.json`, read only by `classes/local/core_catalogue.php` | `tests/core_catalogue_test.php` (compares with the 3.3.2 definitions in `tests/fixtures/components_332.json`) |
| The default categories and their order | `classes/local/core_catalogue.php` `default_categories()` | `tests/core_catalogue_test.php` |
| The site's categories and components: names, order, which category a component sits in, whether it is shown, who may use it, and every change to them (add, rename, move, hide, delete) | `classes/local/registry.php`, the only code that reads or writes `tiny_c4l_category` and `tiny_c4l_component` | `tests/registry_test.php` |
| Who is staff (has `gradereport/grader:view` where the editor is open) | `classes/local/registry.php` `is_staff()` | `tests/registry_test.php` |
| Which categories and components one user gets in the picker (hidden ones and staff-only ones are removed on the server; the editor never filters) | `classes/local/registry.php` `for_user()` and `for_audience()` | `tests/registry_test.php`, `tests/behat/manage_components.feature` |
| Custom components: their number (`customcompN`, never reused), what may be saved, their icon | `classes/local/registry.php` `save_custom()` and `delete_component()` | `tests/registry_test.php` |
| Custom components: preparing their HTML for the editor (image bank file names, cleaning, placeholders) | `classes/local/custom_html.php` | `tests/custom_html_test.php` |
| Which Font Awesome icon names are accepted (solid icons shipped with the site) | `classes/local/icon.php` | `tests/icon_test.php` |
| Moving a 3.x site's settings (student lists, numbered custom components, their icons) into the tables | `classes/local/migration.php`, called once from `db/upgrade.php` | `tests/migration_test.php` |
| Keeping the tables in step with the core definitions after an upgrade (new core components appear, removed ones go, admin choices stay) | `classes/local/registry.php` `sync_core()`, called from `db/upgrade.php` | `tests/registry_test.php` |
| What the editor receives | `classes/plugininfo.php` (delegates to the registry; no rules of its own), read by `amd/src/options.js` | `tests/registry_test.php`, `tests/behat/basic.feature` |
| The picker (tabs, buttons, preview, inserting) | `amd/src/ui.js`; it shows what it is sent, in the order it is sent | `tests/behat/basic.feature`, `tests/behat/manage_components.feature` |
| The Manage components screen: what it shows | `classes/output/manage_page.php` with `templates/manage.mustache` and `templates/manage_list.mustache` | `tests/behat/manage_components.feature` |
| The Manage components screen: actions without a page load (move, show, hide, audience, delete) | `classes/external/` (one class per web service, all checking `moodle/site:config` through `manage_api`; each calls the registry) and `amd/src/manage.js` | `tests/external/manage_services_test.php` |
| The category and custom component forms | `category.php` with `classes/form/category_form.php`; `component.php` with `classes/form/component_form.php`. They validate input and call the registry | `tests/behat/manage_components.feature` |
| Renaming a category in place | `lib.php` `tiny_c4l_inplace_editable()` (calls the registry) | `tests/behat/manage_components.feature` |
| Variants: which exist, their classes and HTML, and each user's saved choices | `amd/src/variants.js`, `amd/src/variantslib.js` (user preference `c4l_components_variants`) | none |
| Serving custom icons and image bank files | `lib.php` `tiny_c4l_pluginfile()` | `tests/migration_test.php` (icon address only) |
| How components look in content and in the editor | `scss/` compiled to `styles.css` and `editor_styles.css` (`npm run sass`); never edit the CSS by hand | none |
| How the Manage components screen looks | `scss/_manage.scss` | none |
| Dark mode tokens | `scss/_tokens.scss` | none |
| Personal data | `classes/privacy/provider.php` (the new tables hold no personal data) | none |

## Building

`amd/build` is built with the Moodle 5.3 toolchain (`npx grunt amd` from the plugin folder inside a Moodle 5.3 checkout). The same files run on 4.5.
