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

use tiny_c4l\local\registry;

/**
 * The web services of the manage components screen.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\external\manage_api
 * @covers     \tiny_c4l\external\get_manage_state
 * @covers     \tiny_c4l\external\move_component
 * @covers     \tiny_c4l\external\move_category
 * @covers     \tiny_c4l\external\set_component_visible
 * @covers     \tiny_c4l\external\set_component_audience
 * @covers     \tiny_c4l\external\delete_category
 * @covers     \tiny_c4l\external\delete_component
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\manage_api::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\get_manage_state::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\move_component::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\move_category::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\set_component_visible::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\set_component_audience::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\delete_category::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\external\delete_component::class)]
final class manage_services_test extends \advanced_testcase {
    /**
     * Every service with arguments that would work for an admin.
     *
     * @return array[]
     */
    private function calls(): array {
        $components = array_column(registry::components(), 'id', 'name');
        $categories = array_column(registry::categories(), 'id', 'displayname');
        $custom = registry::save_custom((object) [
            'buttonname' => 'Mine',
            'code' => '<p class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</p>',
        ]);
        return [
            [get_manage_state::class, []],
            [move_component::class, [$components['tip'], $categories['Helper'], 0]],
            [move_category::class, [$categories['Helper'], $categories['Contextual']]],
            [set_component_visible::class, [$components['reminder'], false]],
            [set_component_audience::class, [$components['quote'], registry::AUDIENCE_STAFF]],
            [delete_category::class, [$categories['Evaluative'], $categories['Procedural']]],
            [delete_component::class, [$custom]],
        ];
    }

    /**
     * An admin's calls work and each answers with the new state of the screen.
     */
    public function test_admin_calls(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        foreach ($this->calls() as [$class, $arguments]) {
            $result = \core_external\external_api::clean_returnvalue($class::execute_returns(), $class::execute(...$arguments));
            $state = json_decode($result['state'], true);
            $this->assertNotEmpty($state['categories'], $class);
        }

        // The last answer shows every change.
        $names = array_column($state['categories'], 'name');
        $this->assertSame(['Helper', 'Contextual', 'Procedural', 'Custom'], $names);
        $bycategory = [];
        foreach ($state['categories'] as $category) {
            $bycategory[$category['name']] = array_column($category['components'], null, 'name');
        }
        $this->assertArrayHasKey('Tip', $bycategory['Helper']);
        $this->assertTrue($bycategory['Contextual']['Reminder']['hidden']);
        $this->assertTrue($bycategory['Contextual']['Quote']['staff']);
        $this->assertArrayHasKey('Grading value', $bycategory['Procedural']);
        $this->assertSame([], $bycategory['Custom']);
    }

    /**
     * Nobody but a site admin can call any of them, and nothing changes when they try.
     */
    public function test_other_users_are_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $calls = $this->calls();
        $before = [$DB->get_records('tiny_c4l_category'), $DB->get_records('tiny_c4l_component')];

        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        foreach ($calls as [$class, $arguments]) {
            try {
                $class::execute(...$arguments);
                $this->fail("$class let a teacher in");
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
        $this->assertEquals($before, [$DB->get_records('tiny_c4l_category'), $DB->get_records('tiny_c4l_component')]);
    }

    /**
     * Renaming a category in place is for site admins too.
     */
    public function test_rename_in_place(): void {
        global $CFG;
        require_once($CFG->dirroot . '/lib/editor/tiny/plugins/c4l/lib.php');
        $this->resetAfterTest();
        $id = array_column(registry::categories(), 'id', 'displayname')['Helper'];

        $this->setAdminUser();
        $editable = tiny_c4l_inplace_editable('categoryname', $id, 'Building blocks');
        $this->assertInstanceOf(\core\output\inplace_editable::class, $editable);
        $this->assertSame('Building blocks', registry::categories()[$id]->displayname);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        tiny_c4l_inplace_editable('categoryname', $id, 'Mine now');
    }
}
