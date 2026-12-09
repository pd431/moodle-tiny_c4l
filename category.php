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
 * Add a category to the picker.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('tiny_c4l_manage', '', null, new moodle_url('/lib/editor/tiny/plugins/c4l/category.php'));

$manageurl = new moodle_url('/lib/editor/tiny/plugins/c4l/manage.php');
$PAGE->navbar->add(get_string('addcategory', 'tiny_c4l'));

$form = new \tiny_c4l\form\category_form();
if ($form->is_cancelled()) {
    redirect($manageurl);
}
if ($data = $form->get_data()) {
    \tiny_c4l\local\registry::add_category($data->name);
    redirect($manageurl);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('addcategory', 'tiny_c4l'));
$form->display();
echo $OUTPUT->footer();
