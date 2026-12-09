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

use tiny_c4l\local\core_catalogue;
use tiny_c4l\local\registry;

/**
 * The categories and components: what each user gets, and every change an admin can make.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\local\registry
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\local\registry::class)]
final class registry_test extends \advanced_testcase {
    /** @var string[] The components 3.3.2 let students use on a site with default settings. */
    const STUDENT_DEFAULTS_332 = [
        'keyconcept', 'tip', 'reminder', 'quote', 'dodontcards', 'readingcontext', 'example', 'figure', 'tag',
        'inlinetag', 'attention', 'allpurposecard',
    ];

    /**
     * Component names by category name, as the editor gets them.
     *
     * @param bool $staff
     * @return array[]
     */
    private function picker(bool $staff): array {
        $data = registry::for_audience($staff);
        $picker = [];
        foreach ($data['categories'] as $category) {
            $picker[$category['type']] = ['name' => $category['name'], 'components' => []];
        }
        foreach ($data['components'] as $component) {
            $this->assertArrayHasKey($component['type'], $picker, 'A component sits in a category that is sent');
            $picker[$component['type']]['components'][] = $component['name'];
        }
        return array_column($picker, 'components', 'name');
    }

    /**
     * The id of a category by its display name.
     *
     * @param string $name
     * @return int
     */
    private function category(string $name): int {
        foreach (registry::categories() as $category) {
            if ($category->displayname === $name) {
                return $category->id;
            }
        }
        $this->fail("No category $name");
    }

    /**
     * The id of a component by its stored name.
     *
     * @param string $name
     * @return int
     */
    private function component(string $name): int {
        foreach (registry::components() as $component) {
            if ($component->name === $name) {
                return $component->id;
            }
        }
        $this->fail("No component $name");
    }

    /**
     * Add a custom component.
     *
     * @param string $name
     * @param array $more
     * @return int
     */
    private function add_custom(string $name, array $more = []): int {
        return registry::save_custom((object) ($more + [
            'buttonname' => $name,
            'code' => '<div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div>',
        ]));
    }

    /**
     * A new site shows staff and students what 3.3.2 showed them, in the same tabs and order.
     */
    public function test_new_site_matches_332(): void {
        $this->resetAfterTest();

        $old = json_decode(file_get_contents(__DIR__ . '/fixtures/components_332.json'), true);
        $staff = [];
        $students = [];
        foreach ($old as $component) {
            $tab = get_string($component['type'], 'tiny_c4l');
            $staff[$tab][] = $component['name'];
            if (in_array($component['name'], self::STUDENT_DEFAULTS_332)) {
                $students[$tab][] = $component['name'];
            }
        }

        $this->assertSame($staff, $this->picker(true));
        $this->assertSame($students, $this->picker(false));
        // The empty Custom category exists but is not sent.
        $this->assertSame(
            ['Contextual', 'Procedural', 'Evaluative', 'Helper', 'Custom'],
            array_column(registry::categories(), 'displayname')
        );
    }

    /**
     * Staff are the people who can view the grader report where the editor is open.
     */
    public function test_staff_and_students(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $context = \context_course::instance($course->id);

        $this->setUser($teacher);
        $this->assertTrue(registry::is_staff($context));
        $this->assertCount(23, registry::for_user($context)['components']);

        $this->setUser($student);
        $this->assertFalse(registry::is_staff($context));
        $this->assertCount(12, registry::for_user($context)['components']);
    }

    /**
     * A hidden component reaches nobody; a staff only one does not reach students.
     */
    public function test_hidden_and_staff_only(): void {
        $this->resetAfterTest();

        registry::set_enabled($this->component('tip'), false);
        registry::set_audience($this->component('reminder'), registry::AUDIENCE_STAFF);
        registry::set_audience($this->component('duedate'), registry::AUDIENCE_EVERYONE);

        $staff = array_merge(...array_values($this->picker(true)));
        $students = array_merge(...array_values($this->picker(false)));
        $this->assertNotContains('tip', $staff);
        $this->assertNotContains('tip', $students);
        $this->assertContains('reminder', $staff);
        $this->assertNotContains('reminder', $students);
        $this->assertContains('duedate', $students);

        registry::set_enabled($this->component('tip'), true);
        $this->assertContains('tip', array_merge(...array_values($this->picker(false))));
    }

    /**
     * Components move within a category and across categories; a category with nothing to show is left out.
     */
    public function test_move_component(): void {
        $this->resetAfterTest();
        $helper = $this->category('Helper');
        $contextual = $this->category('Contextual');

        // To the end of another category.
        registry::move_component($this->component('tip'), $helper);
        $this->assertSame(['allpurposecard', 'tip'], $this->picker(true)['Helper']);
        $this->assertNotContains('tip', $this->picker(true)['Contextual']);

        // Before another component there.
        registry::move_component($this->component('reminder'), $helper, $this->component('tip'));
        $this->assertSame(['allpurposecard', 'reminder', 'tip'], $this->picker(true)['Helper']);

        // Within its own category.
        registry::move_component($this->component('quote'), $contextual, $this->component('keyconcept'));
        $this->assertSame(['quote', 'keyconcept'], array_slice($this->picker(true)['Contextual'], 0, 2));

        // Emptying a category removes its tab.
        registry::move_component($this->component('allpurposecard'), $contextual);
        registry::move_component($this->component('reminder'), $contextual);
        registry::move_component($this->component('tip'), $contextual);
        $this->assertArrayNotHasKey('Helper', $this->picker(true));
    }

    /**
     * Categories can be added, renamed and reordered.
     */
    public function test_categories(): void {
        $this->resetAfterTest();

        $new = registry::add_category('  Assessment info ');
        $this->assertSame('Assessment info', registry::categories()[$new]->displayname);
        $this->assertArrayNotHasKey('Assessment info', $this->picker(true));

        registry::move_component($this->component('duedate'), $new);
        $this->assertSame(['duedate'], $this->picker(true)['Assessment info']);

        registry::rename_category($this->category('Contextual'), 'In the text');
        $this->assertSame('In the text', array_key_first($this->picker(true)));

        registry::move_category($new, $this->category('In the text'));
        $this->assertSame('Assessment info', array_key_first($this->picker(true)));
        registry::move_category($new);
        $this->assertSame('Assessment info', array_key_last($this->picker(true)));
    }

    /**
     * A category name must say something and fit.
     */
    public function test_category_name_rules(): void {
        $this->resetAfterTest();
        try {
            registry::add_category('   ');
            $this->fail('An empty name was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('categorynameempty', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        registry::rename_category($this->category('Helper'), str_repeat('a', registry::CATEGORY_NAME_LENGTH + 1));
    }

    /**
     * Deleting a category moves its components to the chosen category first.
     */
    public function test_delete_category_moves_components(): void {
        $this->resetAfterTest();

        registry::delete_category($this->category('Helper'), $this->category('Contextual'));

        $picker = $this->picker(true);
        $this->assertArrayNotHasKey('Helper', $picker);
        $this->assertSame('allpurposecard', end($picker['Contextual']));
        $this->assertCount(4, registry::categories());
    }

    /**
     * A category that holds components is not deleted without somewhere to send them, and nothing changes.
     */
    public function test_delete_category_needs_target(): void {
        global $DB;
        $this->resetAfterTest();
        $before = $DB->get_records('tiny_c4l_component', null, 'id');

        foreach ([null, $this->category('Helper'), 987654] as $target) {
            try {
                registry::delete_category($this->category('Helper'), $target);
                $this->fail('Deleted without a valid target');
            } catch (\moodle_exception $e) {
                $this->assertSame('categoryneedstarget', $e->errorcode);
            }
        }
        $this->assertEquals($before, $DB->get_records('tiny_c4l_component', null, 'id'));
        $this->assertCount(5, registry::categories());

        // An empty one needs no target.
        registry::delete_category($this->category('Custom'));
        $this->assertCount(4, registry::categories());
    }

    /**
     * The last category stays.
     */
    public function test_last_category_cannot_be_deleted(): void {
        $this->resetAfterTest();
        $keep = $this->category('Contextual');
        foreach (['Procedural', 'Evaluative', 'Helper', 'Custom'] as $name) {
            registry::delete_category($this->category($name), $keep);
        }
        $this->assertCount(23, $this->picker(true)['Contextual']);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('categorylast', 'tiny_c4l'));
        registry::delete_category($keep);
    }

    /**
     * A custom component reaches the editor with its class number, cleaned code and icon.
     */
    public function test_custom_component(): void {
        $this->resetAfterTest();

        $id = $this->add_custom('Warning box', [
            'code' => '<div class="{{CUSTOMCLASS}} box" style="color:red">{{PLACEHOLDER}}</div>',
            'placeholder' => 'Careful',
            'variants' => 1,
            'icontype' => 'fa',
            'iconname' => 'fa-triangle-exclamation',
        ]);

        $this->assertSame(['customcomp1'], $this->picker(true)['Custom']);
        // New custom components are staff only until an admin says otherwise.
        $this->assertArrayNotHasKey('Custom', $this->picker(false));

        $sent = array_column(registry::for_audience(true)['components'], null, 'name')['customcomp1'];
        $this->assertSame(registry::CUSTOM_ID_BASE + 1, $sent['id']);
        $this->assertTrue($sent['custom']);
        $this->assertSame('Warning box', $sent['buttonname']);
        $this->assertSame('<div class="{{CUSTOMCLASS}} box">{{PLACEHOLDER}}</div>', $sent['code']);
        $this->assertSame('Careful', $sent['text']);
        $this->assertSame(['full-width'], $sent['variants']);
        $this->assertSame('fa-triangle-exclamation', $sent['faicon']);
        $this->assertSame('', $sent['icon']);

        // Edited: everyone, another category, the standard icon.
        registry::save_custom((object) [
            'id' => $id,
            'buttonname' => 'Warning',
            'audience' => registry::AUDIENCE_EVERYONE,
            'categoryid' => $this->category('Helper'),
            'icontype' => 'none',
            'variants' => 0,
        ]);
        $this->assertSame(['allpurposecard', 'customcomp1'], $this->picker(false)['Helper']);
        $sent = array_column(registry::for_audience(false)['components'], null, 'name')['customcomp1'];
        $this->assertSame('Warning', $sent['buttonname']);
        $this->assertSame('', $sent['faicon']);
        $this->assertStringContainsString('c4l_customcomponent_icon', $sent['icon']);
        $this->assertSame([], $sent['variants']);
    }

    /**
     * An uploaded icon is served from the component's own file area.
     */
    public function test_custom_component_file_icon(): void {
        $this->resetAfterTest();
        $id = $this->add_custom('Pictured', ['icontype' => 'file']);
        $contextid = \context_system::instance()->id;
        get_file_storage()->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'tiny_c4l',
            'filearea' => 'componenticon',
            'itemid' => $id,
            'filepath' => '/',
            'filename' => 'icon.png',
        ], 'image');

        $sent = array_column(registry::for_audience(true)['components'], null, 'name')['customcomp1'];
        $this->assertStringEndsWith("/pluginfile.php/$contextid/tiny_c4l/componenticon/$id/icon.png", $sent['icon']);

        $file = tiny_c4l_pluginfile(null, null, \context_system::instance(), 'componenticon', [$id, 'icon.png'], false);
        $this->assertInstanceOf(\stored_file::class, $file);

        // Deleting the component deletes its icon.
        registry::delete_component($id);
        $this->assertTrue(get_file_storage()->is_area_empty($contextid, 'tiny_c4l', 'componenticon', $id));
    }

    /**
     * There is no limit of twelve, and a deleted component's number is never handed out again.
     */
    public function test_custom_numbers_are_never_reused(): void {
        $this->resetAfterTest();
        $ids = [];
        for ($i = 1; $i <= 13; $i++) {
            $ids[$i] = $this->add_custom("Custom $i");
        }
        $this->assertSame('customcomp13', registry::component($ids[13])->name);

        registry::delete_component($ids[13]);
        registry::delete_component($ids[2]);
        $next = $this->add_custom('Next');
        $this->assertSame('customcomp14', registry::component($next)->name);
        $this->assertSame(14, registry::custom_number(registry::component($next)));
    }

    /**
     * A Font Awesome icon must be one the site has.
     */
    public function test_custom_component_unknown_icon(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        $this->add_custom('Bad icon', ['icontype' => 'fa', 'iconname' => 'fa-not-a-real-icon']);
    }

    /**
     * Core components are hidden, never deleted.
     */
    public function test_core_component_cannot_be_deleted(): void {
        $this->resetAfterTest();
        try {
            registry::delete_component($this->component('tip'));
            $this->fail('A core component was deleted');
        } catch (\moodle_exception $e) {
            $this->assertSame('componentcoredelete', $e->errorcode);
        }
        $this->assertContains('tip', $this->picker(true)['Contextual']);
    }

    /**
     * A core component a newer release adds takes its default place; existing choices are left alone.
     */
    public function test_sync_core_adds_only_what_is_missing(): void {
        global $DB;
        $this->resetAfterTest();

        registry::move_component($this->component('tip'), $this->category('Helper'));
        registry::set_audience($this->component('tip'), registry::AUDIENCE_STAFF);
        $DB->delete_records('tiny_c4l_component', ['name' => 'duedate']);
        \cache::make('tiny_c4l', 'registry')->purge();

        registry::sync_core();

        $picker = $this->picker(true);
        $this->assertSame('duedate', end($picker['Procedural']));
        $this->assertContains('tip', $picker['Helper']);
        $this->assertNotContains('duedate', array_merge(...array_values($this->picker(false))));
        $this->assertCount(count(core_catalogue::components()), registry::components());
    }

    /**
     * Opening an editor reads no tables once the registry is cached.
     */
    public function test_reads_are_cached(): void {
        global $DB;
        $this->resetAfterTest();
        registry::for_audience(true);

        $reads = $DB->perf_get_reads();
        registry::categories();
        registry::components();
        $this->assertSame($reads, $DB->perf_get_reads());
    }
}
