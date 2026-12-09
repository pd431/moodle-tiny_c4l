<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tiny_c4l\local;

/**
 * The categories of the picker and the components in them: every read and every write.
 *
 * Nothing else touches the tiny_c4l_category and tiny_c4l_component tables.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registry {
    /** Anyone who can use the editor may use the component. */
    const AUDIENCE_EVERYONE = 0;

    /** Only staff may use the component. */
    const AUDIENCE_STAFF = 1;

    /** Variant preferences of custom component N are saved under this number plus N. */
    const CUSTOM_ID_BASE = 1000;

    /** Longest category name. */
    const CATEGORY_NAME_LENGTH = 50;

    /** Longest custom component name. */
    const COMPONENT_NAME_LENGTH = 15;

    /**
     * Whether the user counts as staff where the editor is open.
     *
     * @param \context $context
     * @return bool
     */
    public static function is_staff(\context $context): bool {
        return has_capability('gradereport/grader:view', $context);
    }

    /**
     * The stored categories and components, in display order.
     *
     * @return array ['categories' => stdClass[] by id, 'components' => stdClass[] by id]
     */
    private static function stored(): array {
        global $DB;

        $cache = \cache::make('tiny_c4l', 'registry');
        $stored = $cache->get('all');
        if ($stored === false) {
            $stored = [
                'categories' => $DB->get_records('tiny_c4l_category', null, 'sortorder, id'),
                'components' => $DB->get_records_sql(
                    "SELECT c.*
                       FROM {tiny_c4l_component} c
                       JOIN {tiny_c4l_category} cat ON cat.id = c.categoryid
                   ORDER BY cat.sortorder, cat.id, c.sortorder, c.id"
                ),
            ];
            $cache->set('all', $stored);
        }
        return $stored;
    }

    /**
     * Forget the cached copy after a change.
     */
    private static function changed(): void {
        \cache::make('tiny_c4l', 'registry')->purge();
    }

    /**
     * The name a category shows: the admin's, or its language string until it is renamed.
     *
     * @param \stdClass $category
     * @return string
     */
    public static function category_name(\stdClass $category): string {
        if ($category->name !== '') {
            return format_string($category->name, true, ['context' => \context_system::instance()]);
        }
        return get_string($category->langkey, 'tiny_c4l');
    }

    /**
     * The name a component shows on its button.
     *
     * @param \stdClass $component
     * @return string
     */
    public static function component_name(\stdClass $component): string {
        if ($component->custom) {
            return format_string($component->buttonname, true, ['context' => \context_system::instance()]);
        }
        return get_string($component->name, 'tiny_c4l');
    }

    /**
     * Every category in order, each with its display name.
     *
     * @return \stdClass[] by id
     */
    public static function categories(): array {
        $categories = [];
        foreach (self::stored()['categories'] as $id => $category) {
            $category = clone $category;
            $category->displayname = self::category_name($category);
            $categories[$id] = $category;
        }
        return $categories;
    }

    /**
     * Every component in display order, each with its display name.
     *
     * A core component the catalogue no longer has is left out.
     *
     * @return \stdClass[] by id
     */
    public static function components(): array {
        $core = core_catalogue::components();
        $components = [];
        foreach (self::stored()['components'] as $id => $component) {
            if (!$component->custom && !isset($core[$component->name])) {
                continue;
            }
            $component = clone $component;
            $component->displayname = self::component_name($component);
            $components[$id] = $component;
        }
        return $components;
    }

    /**
     * One component.
     *
     * @param int $id
     * @return \stdClass
     */
    public static function component(int $id): \stdClass {
        $components = self::components();
        if (!isset($components[$id])) {
            throw new \moodle_exception('invalidrecordunknown', 'error');
        }
        return $components[$id];
    }

    /**
     * The number N of a custom component (its class is c4lv-customcompN).
     *
     * @param \stdClass $component
     * @return int
     */
    public static function custom_number(\stdClass $component): int {
        return (int) substr($component->name, strlen('customcomp'));
    }

    /**
     * What the editor shows a user: the categories with something in them, and their components, in order.
     *
     * Hidden components, and staff only components for a user who is not staff, are left out entirely.
     *
     * @param \context $context Where the editor is open.
     * @return array ['categories' => array[], 'components' => array[]]
     */
    public static function for_user(\context $context): array {
        return self::for_audience(self::is_staff($context));
    }

    /**
     * What the editor shows staff, or everyone else.
     *
     * @param bool $staff
     * @return array ['categories' => array[], 'components' => array[]]
     */
    public static function for_audience(bool $staff): array {
        global $OUTPUT;

        $core = core_catalogue::components();
        $images = null;
        $syscontext = \context_system::instance();
        $components = [];
        $used = [];
        foreach (self::components() as $component) {
            if (!$component->enabled || (!$staff && $component->audience == self::AUDIENCE_STAFF)) {
                continue;
            }
            $type = 'cat' . $component->categoryid;
            if ($component->custom) {
                if (trim((string) $component->buttonname) === '' || trim((string) $component->code) === '') {
                    continue;
                }
                $images ??= custom_html::image_bank();
                $icon = '';
                if ($component->icontype === 'file') {
                    $files = get_file_storage()->get_area_files(
                        $syscontext->id,
                        'tiny_c4l',
                        'componenticon',
                        $component->id,
                        'filename',
                        false
                    );
                    if ($file = reset($files)) {
                        $icon = \moodle_url::make_pluginfile_url(
                            $syscontext->id,
                            'tiny_c4l',
                            'componenticon',
                            $component->id,
                            '/',
                            $file->get_filename()
                        )->out();
                    }
                }
                $faicon = $component->icontype === 'fa' ? (string) $component->iconname : '';
                if ($icon === '' && $faicon === '') {
                    $icon = $OUTPUT->image_url('c4l_customcomponent_icon', 'tiny_c4l')->out();
                }
                $components[] = [
                    'id' => self::CUSTOM_ID_BASE + self::custom_number($component),
                    'name' => $component->name,
                    'custom' => true,
                    'buttonname' => $component->displayname,
                    'type' => $type,
                    'imageClass' => 'c4l-custom-icon',
                    'code' => custom_html::prepare($component->code, $images),
                    'text' => (string) $component->placeholder,
                    'variants' => $component->variants ? ['full-width'] : [],
                    'icon' => $icon,
                    'faicon' => $faicon,
                ];
            } else {
                $definition = $core[$component->name];
                $components[] = [
                    'id' => $definition['id'],
                    'name' => $definition['name'],
                    'custom' => false,
                    'type' => $type,
                    'imageClass' => $definition['imageClass'],
                    'code' => $definition['code'],
                    'text' => $definition['text'],
                    'docs' => $definition['docs'],
                    'variants' => $definition['variants'],
                ];
            }
            $used[$component->categoryid] = true;
        }

        $categories = [];
        foreach (self::categories() as $category) {
            if (isset($used[$category->id])) {
                $categories[] = ['type' => 'cat' . $category->id, 'name' => $category->displayname];
            }
        }

        return ['categories' => $categories, 'components' => $components];
    }

    /**
     * Give a new site its categories and core components.
     *
     * @param string[]|null $studentallowed Core components students may use; null for each one's default.
     */
    public static function install_defaults(?array $studentallowed = null): void {
        global $DB;

        if ($DB->record_exists('tiny_c4l_category', [])) {
            return;
        }
        $transaction = $DB->start_delegated_transaction();
        foreach (core_catalogue::default_categories() as $index => $langkey) {
            $DB->insert_record('tiny_c4l_category', ['name' => '', 'langkey' => $langkey, 'sortorder' => $index + 1]);
        }
        self::sync_core($studentallowed);
        $transaction->allow_commit();
        self::changed();
    }

    /**
     * Give every core component that has no row yet its default place.
     *
     * @param string[]|null $studentallowed Core components students may use; null for each one's default.
     */
    public static function sync_core(?array $studentallowed = null): void {
        global $DB;

        $existing = $DB->get_records_menu('tiny_c4l_component', ['custom' => 0], '', 'name, id');
        $missing = array_diff_key(core_catalogue::components(), $existing);
        if (!$missing) {
            return;
        }
        $categories = $DB->get_records('tiny_c4l_category', null, 'sortorder, id');
        if (!$categories) {
            return;
        }
        $bykey = [];
        foreach ($categories as $category) {
            if ($category->langkey !== null && !isset($bykey[$category->langkey])) {
                $bykey[$category->langkey] = $category->id;
            }
        }
        $fallback = array_key_first($categories);

        $transaction = $DB->start_delegated_transaction();
        foreach ($missing as $name => $definition) {
            $categoryid = $bykey[$definition['category']] ?? $fallback;
            if ($studentallowed === null) {
                $staffonly = $definition['audience'] === 'staff';
            } else {
                $staffonly = !in_array($name, $studentallowed, true);
            }
            $DB->insert_record('tiny_c4l_component', [
                'categoryid' => $categoryid,
                'name' => $name,
                'custom' => 0,
                'enabled' => 1,
                'audience' => $staffonly ? self::AUDIENCE_STAFF : self::AUDIENCE_EVERYONE,
                'sortorder' => self::next_sortorder($categoryid),
                'timemodified' => time(),
            ]);
        }
        $transaction->allow_commit();
        self::changed();
    }

    /**
     * The position after the last component of a category.
     *
     * @param int $categoryid
     * @return int
     */
    private static function next_sortorder(int $categoryid): int {
        global $DB;

        return 1 + (int) $DB->get_field('tiny_c4l_component', 'MAX(sortorder)', ['categoryid' => $categoryid]);
    }

    /**
     * Check a category name and return it trimmed.
     *
     * @param string $name
     * @return string
     */
    private static function clean_category_name(string $name): string {
        $name = trim(clean_param($name, PARAM_TEXT));
        if ($name === '') {
            throw new \moodle_exception('categorynameempty', 'tiny_c4l');
        }
        if (\core_text::strlen($name) > self::CATEGORY_NAME_LENGTH) {
            throw new \moodle_exception('categorynametoolong', 'tiny_c4l', '', self::CATEGORY_NAME_LENGTH);
        }
        return $name;
    }

    /**
     * Add a category at the end.
     *
     * @param string $name
     * @return int Its id.
     */
    public static function add_category(string $name): int {
        global $DB;

        $id = $DB->insert_record('tiny_c4l_category', [
            'name' => self::clean_category_name($name),
            'langkey' => null,
            'sortorder' => 1 + (int) $DB->get_field('tiny_c4l_category', 'MAX(sortorder)', []),
        ]);
        self::changed();
        return $id;
    }

    /**
     * Rename a category.
     *
     * @param int $id
     * @param string $name
     */
    public static function rename_category(int $id, string $name): void {
        global $DB;

        $DB->get_record('tiny_c4l_category', ['id' => $id], 'id', MUST_EXIST);
        $DB->set_field('tiny_c4l_category', 'name', self::clean_category_name($name), ['id' => $id]);
        self::changed();
    }

    /**
     * Delete a category. Its components, if it has any, move to the end of another category first.
     *
     * The last category cannot be deleted, and a category with components needs somewhere to send them.
     *
     * @param int $id
     * @param int|null $targetid Where its components go.
     */
    public static function delete_category(int $id, ?int $targetid = null): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $DB->get_record('tiny_c4l_category', ['id' => $id], 'id', MUST_EXIST);
        if ($DB->count_records('tiny_c4l_category') < 2) {
            throw new \moodle_exception('categorylast', 'tiny_c4l');
        }
        $components = $DB->get_records('tiny_c4l_component', ['categoryid' => $id], 'sortorder, id', 'id');
        if ($components) {
            if (!$targetid || $targetid == $id || !$DB->record_exists('tiny_c4l_category', ['id' => $targetid])) {
                throw new \moodle_exception('categoryneedstarget', 'tiny_c4l');
            }
            $sortorder = self::next_sortorder($targetid);
            foreach ($components as $component) {
                $DB->update_record('tiny_c4l_component', [
                    'id' => $component->id,
                    'categoryid' => $targetid,
                    'sortorder' => $sortorder++,
                ]);
            }
        }
        $DB->delete_records('tiny_c4l_category', ['id' => $id]);
        $transaction->allow_commit();
        self::changed();
    }

    /**
     * Put an id just before another in an ordered list of ids, or at the end.
     *
     * @param int[] $ids The ids in order, without the one being placed.
     * @param int $id
     * @param int $beforeid 0 for the end.
     * @return int[]
     */
    private static function place(array $ids, int $id, int $beforeid): array {
        $ids = array_values(array_diff($ids, [$id]));
        $position = $beforeid ? array_search($beforeid, $ids) : false;
        if ($position === false) {
            $ids[] = $id;
        } else {
            array_splice($ids, $position, 0, [$id]);
        }
        return $ids;
    }

    /**
     * Move a category to just before another, or to the end.
     *
     * @param int $id
     * @param int $beforeid 0 for the end.
     */
    public static function move_category(int $id, int $beforeid = 0): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $ids = array_keys($DB->get_records('tiny_c4l_category', null, 'sortorder, id', 'id'));
        if (!in_array($id, $ids)) {
            throw new \moodle_exception('invalidrecordunknown', 'error');
        }
        foreach (self::place($ids, $id, $beforeid) as $index => $categoryid) {
            $DB->set_field('tiny_c4l_category', 'sortorder', $index + 1, ['id' => $categoryid]);
        }
        $transaction->allow_commit();
        self::changed();
    }

    /**
     * Move a component into a category, just before another component there or at the end.
     *
     * @param int $id
     * @param int $categoryid
     * @param int $beforeid 0 for the end.
     */
    public static function move_component(int $id, int $categoryid, int $beforeid = 0): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $DB->get_record('tiny_c4l_component', ['id' => $id], 'id', MUST_EXIST);
        $DB->get_record('tiny_c4l_category', ['id' => $categoryid], 'id', MUST_EXIST);
        $ids = array_keys($DB->get_records('tiny_c4l_component', ['categoryid' => $categoryid], 'sortorder, id', 'id'));
        foreach (self::place($ids, $id, $beforeid) as $index => $componentid) {
            $DB->update_record('tiny_c4l_component', [
                'id' => $componentid,
                'categoryid' => $categoryid,
                'sortorder' => $index + 1,
            ]);
        }
        $transaction->allow_commit();
        self::changed();
    }

    /**
     * Show or hide a component in the picker.
     *
     * @param int $id
     * @param bool $enabled
     */
    public static function set_enabled(int $id, bool $enabled): void {
        global $DB;

        $DB->get_record('tiny_c4l_component', ['id' => $id], 'id', MUST_EXIST);
        $DB->set_field('tiny_c4l_component', 'enabled', (int) $enabled, ['id' => $id]);
        self::changed();
    }

    /**
     * Set who can use a component.
     *
     * @param int $id
     * @param int $audience One of the AUDIENCE constants.
     */
    public static function set_audience(int $id, int $audience): void {
        global $DB;

        if (!in_array($audience, [self::AUDIENCE_EVERYONE, self::AUDIENCE_STAFF], true)) {
            throw new \coding_exception('Unknown audience');
        }
        $DB->get_record('tiny_c4l_component', ['id' => $id], 'id', MUST_EXIST);
        $DB->set_field('tiny_c4l_component', 'audience', $audience, ['id' => $id]);
        self::changed();
    }

    /**
     * Add a custom component, or change one.
     *
     * A new one takes the next number never used before, so content saved with an older component's class
     * never picks up a newer component's styling.
     *
     * @param \stdClass $data buttonname, code, and optionally id, categoryid, audience, enabled, placeholder,
     *      variants, icontype, iconname, sortorder and number (the last two for the upgrade only).
     * @return int Its id.
     */
    public static function save_custom(\stdClass $data): int {
        global $DB;

        $record = new \stdClass();
        foreach (['categoryid', 'audience', 'enabled', 'variants'] as $field) {
            if (isset($data->$field)) {
                $record->$field = (int) $data->$field;
            }
        }
        foreach (['buttonname', 'code', 'placeholder', 'icontype', 'iconname'] as $field) {
            if (property_exists($data, $field)) {
                $record->$field = $data->$field;
            }
        }
        if (isset($record->buttonname)) {
            $record->buttonname = \core_text::substr(trim($record->buttonname), 0, self::COMPONENT_NAME_LENGTH);
        }
        if (isset($record->icontype)) {
            if (!in_array($record->icontype, ['fa', 'file', 'none'], true)) {
                throw new \coding_exception('Unknown icon type');
            }
            if ($record->icontype === 'fa' && !icon::is_valid((string) ($record->iconname ?? ''))) {
                throw new \moodle_exception('iconunknown', 'tiny_c4l', '', s((string) ($record->iconname ?? '')));
            }
            if ($record->icontype !== 'fa') {
                $record->iconname = null;
            }
        }
        $record->timemodified = time();

        $transaction = $DB->start_delegated_transaction();
        if (!empty($data->id)) {
            $existing = $DB->get_record('tiny_c4l_component', ['id' => $data->id, 'custom' => 1], '*', MUST_EXIST);
            $record->id = $existing->id;
            if (isset($record->categoryid) && $record->categoryid != $existing->categoryid) {
                $DB->get_record('tiny_c4l_category', ['id' => $record->categoryid], 'id', MUST_EXIST);
                $record->sortorder = self::next_sortorder($record->categoryid);
            }
            $DB->update_record('tiny_c4l_component', $record);
            $id = $existing->id;
        } else {
            $next = max(1, (int) get_config('tiny_c4l', 'nextcustomnumber'));
            $number = isset($data->number) ? (int) $data->number : $next;
            $record->name = 'customcomp' . $number;
            $record->custom = 1;
            if (!isset($record->categoryid)) {
                $record->categoryid = self::default_custom_category();
            }
            $DB->get_record('tiny_c4l_category', ['id' => $record->categoryid], 'id', MUST_EXIST);
            $record->audience ??= self::AUDIENCE_STAFF;
            $record->sortorder = isset($data->sortorder) ? (int) $data->sortorder : self::next_sortorder($record->categoryid);
            $id = $DB->insert_record('tiny_c4l_component', $record);
            set_config('nextcustomnumber', max($next, $number + 1), 'tiny_c4l');
        }
        $transaction->allow_commit();
        self::changed();
        return $id;
    }

    /**
     * The category a custom component goes in when none is chosen: the seeded Custom one, else the last.
     *
     * @return int
     */
    public static function default_custom_category(): int {
        $categories = self::stored()['categories'];
        foreach ($categories as $category) {
            if ($category->langkey === core_catalogue::custom_category()) {
                return $category->id;
            }
        }
        return (int) array_key_last($categories);
    }

    /**
     * Delete a custom component and its icon. Content already saved in courses is left as it is.
     *
     * @param int $id
     */
    public static function delete_component(int $id): void {
        global $DB;

        $component = $DB->get_record('tiny_c4l_component', ['id' => $id], '*', MUST_EXIST);
        if (!$component->custom) {
            throw new \moodle_exception('componentcoredelete', 'tiny_c4l');
        }
        $DB->delete_records('tiny_c4l_component', ['id' => $id]);
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'tiny_c4l', 'componenticon', $id);
        self::changed();
    }
}
