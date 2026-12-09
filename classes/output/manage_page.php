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

namespace tiny_c4l\output;

use tiny_c4l\local\registry;

/**
 * The manage components screen: every category with its components.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage_page implements \renderable, \templatable {
    /**
     * A category's name as a field that can be edited in place.
     *
     * @param \stdClass $category A category from the registry.
     * @return \core\output\inplace_editable
     */
    public static function category_name_editable(\stdClass $category): \core\output\inplace_editable {
        return new \core\output\inplace_editable(
            'tiny_c4l',
            'categoryname',
            $category->id,
            true,
            $category->displayname,
            $category->name !== '' ? $category->name : $category->displayname,
            get_string('editcategoryname', 'tiny_c4l', $category->displayname),
            get_string('newcategoryname', 'tiny_c4l', $category->displayname)
        );
    }

    /**
     * The data for the tiny_c4l/manage and tiny_c4l/manage_list templates.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $categories = registry::categories();
        $bycategory = array_fill_keys(array_keys($categories), []);
        foreach (registry::components() as $component) {
            $bycategory[$component->categoryid][] = $component;
        }

        $data = [
            'addcategoryurl' => (new \moodle_url('/lib/editor/tiny/plugins/c4l/category.php'))->out(false),
            'addcomponenturl' => (new \moodle_url('/lib/editor/tiny/plugins/c4l/component.php'))->out(false),
            'categories' => [],
        ];
        foreach ($categories as $category) {
            $components = [];
            foreach ($bycategory[$category->id] as $component) {
                $targets = [];
                foreach ($categories as $target) {
                    if ($target->id != $category->id) {
                        $targets[] = ['id' => $target->id, 'name' => $target->displayname];
                    }
                }
                $components[] = [
                    'id' => $component->id,
                    'name' => $component->displayname,
                    'movetitle' => get_string('movecontent', 'moodle', $component->displayname),
                    'deletetitle' => get_string('deletenamed', 'tiny_c4l', $component->displayname),
                    'audiencetitle' => get_string('whocanusenamed', 'tiny_c4l', $component->displayname),
                    'movetotitle' => get_string('movetocategorynamed', 'tiny_c4l', $component->displayname),
                    'edittitle' => get_string('editsettingsnamed', 'tiny_c4l', $component->displayname),
                    'hidetitle' => get_string('hidenamed', 'tiny_c4l', $component->displayname),
                    'showtitle' => get_string('shownamed', 'tiny_c4l', $component->displayname),
                    'custom' => (bool) $component->custom,
                    'hidden' => !$component->enabled,
                    'everyone' => $component->audience == registry::AUDIENCE_EVERYONE,
                    'staff' => $component->audience == registry::AUDIENCE_STAFF,
                    'editurl' => (new \moodle_url(
                        '/lib/editor/tiny/plugins/c4l/component.php',
                        ['id' => $component->id]
                    ))->out(false),
                    'targets' => $targets,
                    'hastargets' => !empty($targets),
                ];
            }
            $data['categories'][] = [
                'id' => $category->id,
                'name' => $category->displayname,
                'movetitle' => get_string('movecontent', 'moodle', $category->displayname),
                'deletetitle' => get_string('deletenamed', 'tiny_c4l', $category->displayname),
                'nameeditable' => $output->render(self::category_name_editable($category)),
                'candelete' => count($categories) > 1,
                'count' => count($components) === 1
                    ? get_string('componentcountone', 'tiny_c4l')
                    : get_string('componentcount', 'tiny_c4l', count($components)),
                'components' => $components,
                'hascomponents' => !empty($components),
            ];
        }
        return $data;
    }
}
