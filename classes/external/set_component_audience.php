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
 * Sets who can use a component.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_component_audience extends manage_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'The component'),
            'audience' => new external_value(PARAM_INT, '0 everyone, 1 staff only'),
        ]);
    }

    /**
     * Sets who can use a component.
     *
     * @param int $id The component
     * @param int $audience 0 everyone, 1 staff only
     * @return array The screen's new state.
     */
    public static function execute(int $id, int $audience): array {
        $params = self::validate_parameters(self::execute_parameters(), ['id' => $id, 'audience' => $audience]);
        self::guard();
        registry::set_audience($params['id'], $params['audience']);
        return self::state();
    }
}
