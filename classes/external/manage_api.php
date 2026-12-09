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

use core_external\external_api;
use core_external\external_single_structure;
use core_external\external_value;
use tiny_c4l\output\manage_page;

/**
 * What every web service of the manage components screen shares: who may call it, and what it answers.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class manage_api extends external_api {
    /**
     * Only site admins manage components.
     */
    protected static function guard(): void {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);
    }

    /**
     * The screen as it now stands, for the page to redraw itself.
     *
     * @return array
     */
    protected static function state(): array {
        global $PAGE;

        $data = (new manage_page())->export_for_template($PAGE->get_renderer('core'));
        return ['state' => json_encode($data)];
    }

    /**
     * Every service answers with the screen's new state.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'state' => new external_value(PARAM_RAW, 'JSON for the tiny_c4l/manage_list template'),
        ]);
    }
}
