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
 * Web services of the manage components screen.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'tiny_c4l_get_manage_state' => [
        'classname' => 'tiny_c4l\\external\\get_manage_state',
        'description' => 'Reads the manage components screen.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_move_component' => [
        'classname' => 'tiny_c4l\\external\\move_component',
        'description' => 'Moves a component into a category, before another component or to the end.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_move_category' => [
        'classname' => 'tiny_c4l\\external\\move_category',
        'description' => 'Moves a category before another, or to the end.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_set_component_visible' => [
        'classname' => 'tiny_c4l\\external\\set_component_visible',
        'description' => 'Shows or hides a component in the picker.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_set_component_audience' => [
        'classname' => 'tiny_c4l\\external\\set_component_audience',
        'description' => 'Sets who can use a component.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_delete_category' => [
        'classname' => 'tiny_c4l\\external\\delete_category',
        'description' => 'Deletes a category, moving its components to another first.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    'tiny_c4l_delete_component' => [
        'classname' => 'tiny_c4l\\external\\delete_component',
        'description' => 'Deletes a custom component.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
];
