<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Tiny C4L plugin settings.
 *
 * @package     tiny_c4l
 * @copyright   2022 Marc Català <reskit@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('editortiny', new admin_category('tiny_c4l', new lang_string('pluginname', 'tiny_c4l')));

$ADMIN->add('tiny_c4l', new admin_externalpage(
    'tiny_c4l_manage',
    new lang_string('managecomponents', 'tiny_c4l'),
    new moodle_url('/lib/editor/tiny/plugins/c4l/manage.php')
));

$settings = new admin_settingpage('tiny_c4l_settings', new lang_string('settings'));

if ($ADMIN->fulltree) {
    // Custom components settings.
    $settings->add(new admin_setting_heading('tiny_c4l/generalsettings', new lang_string('generalsettings', 'tiny_c4l'), ''));

    // Configure component preview.
    $name = get_string('enablepreview', 'tiny_c4l');
    $desc = get_string('enablepreview_desc', 'tiny_c4l');
    $default = 1;
    $setting = new admin_setting_configcheckbox('tiny_c4l/enablepreview', $name, $desc, $default);
    $settings->add($setting);

    // Configure component docs.
    $name = get_string('enabledocs', 'tiny_c4l');
    $desc = get_string('enabledocs_desc', 'tiny_c4l');
    $default = 1;
    $setting = new admin_setting_configcheckbox('tiny_c4l/enabledocs', $name, $desc, $default);
    $settings->add($setting);

    // Custom components settings.
    $settings->add(new admin_setting_heading('tiny_c4l/customcomponents', new lang_string('customcomponents', 'tiny_c4l'), ''));

    // CSS for preview content inside editor.
    $name = 'tiny_c4l/custompreviewcss';
    $title = get_string('custompreviewcss', 'tiny_c4l');
    $url = new moodle_url('/admin/settings.php', ['section' => 'additionalhtml']);
    $link = html_writer::link($url, get_string('additionalhtml', 'tiny_c4l'), ['target' => '_blank']);
    $description = get_string('custompreviewcssdesc', 'tiny_c4l', $link);
    $setting = new admin_setting_configtextarea($name, $title, $description, '');
    $settings->add($setting);

    // Images bank.
    $fileareaid = 'customimagesbank';
    $name = 'tiny_c4l/customimagesbank';
    $title = get_string('customimagesbank', 'tiny_c4l');
    $description = get_string('customimagesbankdesc', 'tiny_c4l');
    $options = ['accepted_types' => ['image'], 'maxfiles' => -1];
    $setting = new admin_setting_configstoredfile($name, $title, $description, $fileareaid, 0, $options);
    $settings->add($setting);
}

// Both pages sit under the plugin's own category.
$ADMIN->add('tiny_c4l', $settings);
$settings = null;
