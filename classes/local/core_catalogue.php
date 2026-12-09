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
 * The components the plugin ships with, and the categories a new site starts with.
 *
 * The definitions are written once, in data/core_components.json. Everything else, the editor included,
 * gets them from here.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_catalogue {
    /** @var array|null The decoded definitions, by short name. */
    private static $components = null;

    /**
     * Every core component, by short name, in its default order.
     *
     * Each has: id (the number users' variant preferences are saved under), name, category (key of its default
     * category), audience ('everyone' or 'staff' by default), imageClass, code, text, docs and variants.
     *
     * @return array[]
     */
    public static function components(): array {
        global $CFG;

        if (self::$components === null) {
            $json = file_get_contents($CFG->dirroot . '/lib/editor/tiny/plugins/c4l/data/core_components.json');
            self::$components = array_column(json_decode($json, true, 16, JSON_THROW_ON_ERROR), null, 'name');
        }
        return self::$components;
    }

    /**
     * The categories a new site starts with, in order. Each key is also the language string of its name.
     *
     * @return string[]
     */
    public static function default_categories(): array {
        return ['contextual', 'procedural', 'evaluative', 'helper', 'custom'];
    }

    /**
     * The category new custom components land in when none is chosen.
     *
     * @return string
     */
    public static function custom_category(): string {
        return 'custom';
    }
}
