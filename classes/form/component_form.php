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

namespace tiny_c4l\form;

use tiny_c4l\local\icon;
use tiny_c4l\local\registry;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The form that adds or edits a custom component.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class component_form extends \moodleform {
    /**
     * What the icon file picker accepts.
     *
     * @return array
     */
    public static function icon_file_options(): array {
        return ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => ['image']];
    }

    /**
     * The fields.
     */
    protected function definition() {
        global $PAGE;

        $mform = $this->_form;
        $component = $this->_customdata['component'] ?? null;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'generalhdr', get_string('general'));

        $mform->addElement(
            'text',
            'buttonname',
            get_string('name'),
            ['maxlength' => registry::COMPONENT_NAME_LENGTH, 'size' => 20]
        );
        $mform->setType('buttonname', PARAM_TEXT);
        $mform->addRule('buttonname', get_string('required'), 'required', null, 'client');
        $mform->addRule(
            'buttonname',
            get_string('maximumchars', '', registry::COMPONENT_NAME_LENGTH),
            'maxlength',
            registry::COMPONENT_NAME_LENGTH,
            'client'
        );
        $mform->addHelpButton('buttonname', 'componentname', 'tiny_c4l');

        $categories = [];
        foreach (registry::categories() as $category) {
            $categories[$category->id] = $category->displayname;
        }
        $mform->addElement('select', 'categoryid', get_string('category'), $categories);

        $mform->addElement('select', 'audience', get_string('whocanuse', 'tiny_c4l'), [
            registry::AUDIENCE_EVERYONE => get_string('audienceeveryone', 'tiny_c4l'),
            registry::AUDIENCE_STAFF => get_string('audiencestaff', 'tiny_c4l'),
        ]);
        $mform->addHelpButton('audience', 'whocanuse', 'tiny_c4l');

        $mform->addElement('advcheckbox', 'enabled', get_string('visibility', 'tiny_c4l'), get_string('showinpicker', 'tiny_c4l'));

        $mform->addElement('header', 'contenthdr', get_string('content'));
        $mform->setExpanded('contenthdr');

        $mform->addElement('textarea', 'code', get_string('htmlcode', 'tiny_c4l'), ['rows' => 8, 'cols' => 80]);
        $mform->setType('code', PARAM_RAW);
        $mform->addRule('code', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('code', 'htmlcode', 'tiny_c4l');

        $mform->addElement('textarea', 'placeholder', get_string('placeholdertext', 'tiny_c4l'), ['rows' => 2, 'cols' => 80]);
        $mform->setType('placeholder', PARAM_TEXT);
        $mform->addHelpButton('placeholder', 'placeholdertext', 'tiny_c4l');

        $radios = [
            $mform->createElement('radio', 'icontype', '', get_string('iconfa', 'tiny_c4l'), 'fa'),
            $mform->createElement('radio', 'icontype', '', get_string('iconfile', 'tiny_c4l'), 'file'),
            $mform->createElement('radio', 'icontype', '', get_string('iconnone', 'tiny_c4l'), 'none'),
        ];
        $mform->addGroup($radios, 'icontypegroup', get_string('icon'), '<br>', false);
        $mform->setDefault('icontype', 'fa');

        $preview = \html_writer::tag('span', '', ['class' => 'tiny_c4l-iconpreview ms-2 ml-2', 'aria-hidden' => 'true']);
        $faname = [
            $mform->createElement('text', 'iconname', get_string('iconname', 'tiny_c4l'), ['size' => 30, 'maxlength' => 100]),
            $mform->createElement('static', 'iconpreview', '', $preview),
        ];
        $mform->addGroup($faname, 'iconnamegroup', get_string('iconname', 'tiny_c4l'), ' ', false);
        $mform->setType('iconname', PARAM_ALPHANUMEXT);
        $mform->addHelpButton('iconnamegroup', 'iconname', 'tiny_c4l');
        $mform->hideIf('iconnamegroup', 'icontype', 'neq', 'fa');

        $mform->addElement('filemanager', 'iconfile', get_string('iconimage', 'tiny_c4l'), null, self::icon_file_options());
        $mform->addHelpButton('iconfile', 'iconimage', 'tiny_c4l');
        $mform->hideIf('iconfile', 'icontype', 'neq', 'file');

        $mform->addElement('advcheckbox', 'variants', get_string('variants', 'tiny_c4l'), get_string('allowfullwidth', 'tiny_c4l'));

        if ($component) {
            $mform->addElement('static', 'cssclass', get_string('cssclass', 'tiny_c4l'));
            $mform->addHelpButton('cssclass', 'cssclass', 'tiny_c4l');
        }

        $this->add_action_buttons();

        $PAGE->requires->js_call_amd('tiny_c4l/iconpreview', 'init');
    }

    /**
     * The code and name must say something, and a Font Awesome icon must be one this site has.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (['buttonname', 'code'] as $field) {
            if (trim($data[$field]) === '') {
                $errors[$field] = get_string('required');
            }
        }
        if ($data['icontype'] === 'fa' && !icon::is_valid(trim($data['iconname']))) {
            $errors['iconnamegroup'] = get_string('iconunknown', 'tiny_c4l', s(trim($data['iconname'])));
        }
        return $errors;
    }
}
