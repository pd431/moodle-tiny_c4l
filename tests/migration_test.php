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

namespace tiny_c4l;

use tiny_c4l\local\migration;
use tiny_c4l\local\registry;

/**
 * Upgrading a 3.3 site: the picker shows each user what it showed before.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\local\migration
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\local\migration::class)]
final class migration_test extends \advanced_testcase {
    /**
     * Put the site in the state a 3.3 site is in just after its tables are created.
     *
     * @param array $settings The 3.3 settings.
     */
    private function become_33_site(array $settings): void {
        global $DB;

        $DB->delete_records('tiny_c4l_component');
        $DB->delete_records('tiny_c4l_category');
        unset_config('nextcustomnumber', 'tiny_c4l');
        \cache::make('tiny_c4l', 'registry')->purge();
        foreach ($settings as $name => $value) {
            set_config($name, $value, 'tiny_c4l');
        }
    }

    /**
     * Give an old custom component its icon file.
     *
     * @param int $number
     * @param string $filename
     */
    private function add_old_icon(int $number, string $filename): void {
        get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'tiny_c4l',
            'filearea' => "customcompicon$number",
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], 'image');
        set_config("customcompicon$number", "/$filename", 'tiny_c4l');
    }

    /**
     * Component names by category name, as the editor gets them.
     *
     * @param bool $staff
     * @return array[]
     */
    private function picker(bool $staff): array {
        $data = registry::for_audience($staff);
        $names = array_column($data['categories'], 'name', 'type');
        $picker = array_fill_keys($names, []);
        foreach ($data['components'] as $component) {
            $picker[$names[$component['type']]][] = $component['name'];
        }
        return $picker;
    }

    /**
     * Student ticks, custom components, their order, numbers and icons all carry over; the old settings go.
     */
    public function test_settings_carry_over(): void {
        $this->resetAfterTest();
        $code = '<div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div>';
        $this->become_33_site([
            // Students: tip was unticked, due date was ticked.
            'aimedatstudents' => 'keyconcept,reminder,quote',
            'notintendedforstudents' => 'duedate',
            'customcompcount' => 4,
            // Number 1: shown, second in order, with an icon and the variant.
            'customcompenable1' => '1', 'customcompname1' => 'One', 'customcompcode1' => $code,
            'customcomptext1' => 'Text one', 'customcompvariant1' => '1', 'customcompsortorder1' => 2,
            // Number 2: never filled in.
            'customcompenable2' => '0', 'customcompname2' => '', 'customcompcode2' => '', 'customcompsortorder2' => 2,
            // Number 3: switched off.
            'customcompenable3' => '0', 'customcompname3' => 'Three', 'customcompcode3' => $code,
            'customcompvariant3' => '0', 'customcompsortorder3' => 3,
            // Number 4: shown, first in order.
            'customcompenable4' => '1', 'customcompname4' => 'Four', 'customcompcode4' => $code,
            'customcompvariant4' => '0', 'customcompsortorder4' => 1,
        ]);
        $this->add_old_icon(1, 'one.png');

        migration::from_settings();

        // Staff see every core component where it was, and the enabled custom ones in their old order.
        $staff = $this->picker(true);
        $this->assertSame(['Contextual', 'Procedural', 'Evaluative', 'Helper', 'Custom'], array_keys($staff));
        $this->assertCount(23, array_merge($staff['Contextual'], $staff['Procedural'], $staff['Evaluative'], $staff['Helper']));
        $this->assertSame(['customcomp4', 'customcomp1'], $staff['Custom']);

        // Students see exactly the ticked core components, and no custom ones.
        $this->assertSame(
            ['Contextual' => ['keyconcept', 'reminder', 'quote'], 'Procedural' => ['duedate']],
            $this->picker(false)
        );

        // The switched off one is kept, hidden; the empty slot is not.
        $custom = [];
        foreach (registry::components() as $component) {
            if ($component->custom) {
                $custom[$component->name] = $component;
            }
        }
        $this->assertSame(['customcomp4', 'customcomp1', 'customcomp3'], array_keys($custom));
        $this->assertEquals(0, $custom['customcomp3']->enabled);
        $this->assertSame('Three', $custom['customcomp3']->buttonname);
        $this->assertSame('Text one', $custom['customcomp1']->placeholder);
        $this->assertEquals(1, $custom['customcomp1']->variants);
        $this->assertEquals(registry::AUDIENCE_STAFF, $custom['customcomp1']->audience);

        // The icon moved with its component.
        $sent = array_column(registry::for_audience(true)['components'], null, 'name');
        $expected = '/tiny_c4l/componenticon/' . $custom['customcomp1']->id . '/one.png';
        $this->assertStringEndsWith($expected, $sent['customcomp1']['icon']);
        $this->assertStringContainsString('c4l_customcomponent_icon', $sent['customcomp4']['icon']);
        $fs = get_file_storage();
        $this->assertTrue($fs->is_area_empty(\context_system::instance()->id, 'tiny_c4l', 'customcompicon1'));

        // The old settings are gone.
        $config = (array) get_config('tiny_c4l');
        foreach (array_keys($config) as $name) {
            $this->assertDoesNotMatchRegularExpression('/^(customcomp|aimedatstudents|notintendedforstudents)/', $name);
        }

        // A new custom component never takes an old slot's number, not even the empty one.
        $id = registry::save_custom((object) ['buttonname' => 'New', 'code' => $code]);
        $this->assertSame('customcomp5', registry::component($id)->name);
    }

    /**
     * Running it again changes nothing.
     */
    public function test_runs_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->become_33_site(['aimedatstudents' => 'tip', 'notintendedforstudents' => '', 'customcompcount' => 0]);

        migration::from_settings();
        $categories = $DB->get_records('tiny_c4l_category', null, 'id');
        $components = $DB->get_records('tiny_c4l_component', null, 'id');

        // Settings that would give a different answer if they were read again.
        set_config('aimedatstudents', 'keyconcept,tip,reminder', 'tiny_c4l');
        migration::from_settings();

        $this->assertEquals($categories, $DB->get_records('tiny_c4l_category', null, 'id'));
        $this->assertEquals($components, $DB->get_records('tiny_c4l_component', null, 'id'));
        $this->assertSame(['Contextual' => ['tip']], $this->picker(false));
    }

    /**
     * A 3.3 site whose settings were never saved gets the defaults 3.3 applied.
     */
    public function test_site_without_saved_settings(): void {
        $this->resetAfterTest();
        $this->become_33_site([]);
        unset_config('aimedatstudents', 'tiny_c4l');
        unset_config('notintendedforstudents', 'tiny_c4l');

        migration::from_settings();

        $this->assertCount(12, array_merge(...array_values($this->picker(false))));
        $this->assertCount(23, array_merge(...array_values($this->picker(true))));
    }
}
