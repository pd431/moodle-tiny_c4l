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

namespace tiny_c4l\external;

use core_external\external_function_parameters;
use core_external\external_value;
use tiny_c4l\local\registry;

/**
 * Moves a component into a category, before another component or to the end.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class move_component extends manage_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'The component'),
            'categoryid' => new external_value(PARAM_INT, 'The category it goes in'),
            'beforeid' => new external_value(PARAM_INT, 'The component it goes before, 0 for the end'),
        ]);
    }

    /**
     * Moves a component into a category, before another component or to the end.
     *
     * @param int $id The component
     * @param int $categoryid The category it goes in
     * @param int $beforeid The component it goes before, 0 for the end
     * @return array The screen's new state.
     */
    public static function execute(int $id, int $categoryid, int $beforeid): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['id' => $id, 'categoryid' => $categoryid, 'beforeid' => $beforeid]
        );
        self::guard();
        registry::move_component($params['id'], $params['categoryid'], $params['beforeid']);
        return self::state();
    }
}
