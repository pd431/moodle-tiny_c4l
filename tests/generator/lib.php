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

/**
 * Test data for tiny_c4l.
 *
 * @package    tiny_c4l
 * @category   test
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tiny_c4l_generator extends component_generator_base {
    /**
     * Add a category to the picker.
     *
     * @param array $data name
     * @return int Its id.
     */
    public function create_category(array $data): int {
        return \tiny_c4l\local\registry::add_category($data['name']);
    }

    /**
     * Add a custom component.
     *
     * @param array $data name, and optionally code, category (name), audience (Everyone or Staff only), icon.
     * @return int Its id.
     */
    public function create_custom_component(array $data): int {
        $record = (object) [
            'buttonname' => $data['name'],
            'code' => $data['code'] ?? '<div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div>',
        ];
        if (isset($data['category'])) {
            $record->categoryid = array_column(\tiny_c4l\local\registry::categories(), 'id', 'displayname')[$data['category']];
        }
        if (isset($data['audience'])) {
            $record->audience = $data['audience'] === 'Everyone'
                ? \tiny_c4l\local\registry::AUDIENCE_EVERYONE
                : \tiny_c4l\local\registry::AUDIENCE_STAFF;
        }
        if (isset($data['icon'])) {
            $record->icontype = 'fa';
            $record->iconname = $data['icon'];
        }
        return \tiny_c4l\local\registry::save_custom($record);
    }
}
