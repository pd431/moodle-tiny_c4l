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
 * Add a custom component, or edit one.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tiny_c4l\local\registry;

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = optional_param('id', 0, PARAM_INT);

$pageurl = new moodle_url('/lib/editor/tiny/plugins/c4l/component.php', $id ? ['id' => $id] : []);
admin_externalpage_setup('tiny_c4l_manage', '', null, $pageurl);

$manageurl = new moodle_url('/lib/editor/tiny/plugins/c4l/manage.php');

$component = null;
if ($id) {
    $component = registry::component($id);
    if (!$component->custom) {
        throw new moodle_exception('componentcoreedit', 'tiny_c4l');
    }
}
$title = $component ? get_string('editcomponent', 'tiny_c4l', $component->displayname) : get_string('addcomponent', 'tiny_c4l');
$PAGE->navbar->add($title);

$context = context_system::instance();
$fileoptions = \tiny_c4l\form\component_form::icon_file_options();
$form = new \tiny_c4l\form\component_form($PAGE->url, ['component' => $component]);

if ($form->is_cancelled()) {
    redirect($manageurl);
}
if ($data = $form->get_data()) {
    $data->enabled = !empty($data->enabled);
    $data->variants = !empty($data->variants);
    $data->iconname = $data->icontype === 'fa' ? trim($data->iconname) : null;
    $savedid = registry::save_custom($data);
    if ($data->icontype === 'file') {
        file_save_draft_area_files($data->iconfile, $context->id, 'tiny_c4l', 'componenticon', $savedid, $fileoptions);
    } else {
        get_file_storage()->delete_area_files($context->id, 'tiny_c4l', 'componenticon', $savedid);
    }
    redirect($manageurl);
}

$defaults = new stdClass();
if ($component) {
    $defaults = clone $component;
    $defaults->cssclass = 'c4lv-' . $component->name;
} else {
    $defaults->categoryid = registry::default_custom_category();
    $defaults->audience = registry::AUDIENCE_STAFF;
    $defaults->enabled = 1;
    $defaults->icontype = 'fa';
}
$draftitemid = file_get_submitted_draft_itemid('iconfile');
file_prepare_draft_area($draftitemid, $context->id, 'tiny_c4l', 'componenticon', $component->id ?? null, $fileoptions);
$defaults->iconfile = $draftitemid;
$form->set_data($defaults);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
