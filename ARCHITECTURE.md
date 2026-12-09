# Architecture

Where each rule of the plugin lives. One rule, one owner: change it in the owner, never restate it in a caller.

| Concern | Owner | Guard test |
| --- | --- | --- |
| What each core component is (HTML, placeholder text, docs, variants) and which category it sits in | `amd/src/components.js` | `tests/behat/basic.feature` |
| Which components a student may use | `classes/plugininfo.php` `get_plugin_configuration_for_context()` (reads the `aimedatstudents` and `notintendedforstudents` settings), applied in `amd/src/ui.js` `getButtons()` | none |
| Who is a student (no `gradereport/grader:view` where the editor is open) | `classes/plugininfo.php` `get_plugin_configuration_for_context()` | none |
| Custom components: what the admin enters | `settings.php` (numbered settings, count in `customcompcount`) | none |
| Custom components: preparing their HTML for the editor (image bank file names, cleaning, placeholders) | `classes/plugininfo.php` `get_custom_components()` | none |
| The picker's category tabs and their order | `amd/src/ui.js` `getButtons()` and `getFilters()` (from each component's `type`) | `tests/behat/basic.feature` |
| Variants: which exist, their classes and HTML, and each user's saved choices | `amd/src/variants.js`, `amd/src/variantslib.js` (user preference `c4l_components_variants`) | none |
| Serving custom icons and image bank files | `lib.php` `tiny_c4l_pluginfile()` | none |
| How components look in content and in the editor | `scss/` compiled to `styles.css` and `editor_styles.css` (`npm run sass`); never edit the CSS by hand | none |
| Dark mode tokens | `scss/_tokens.scss` | none |
| Personal data | `classes/privacy/provider.php` | none |
