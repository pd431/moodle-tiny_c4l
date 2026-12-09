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

/**
 * The core components are exactly the ones 3.3.2 shipped in its JavaScript.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\local\core_catalogue
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\local\core_catalogue::class)]
final class core_catalogue_test extends \basic_testcase {
    /**
     * Moving the definitions from JavaScript to PHP changed none of them.
     */
    public function test_definitions_match_332(): void {
        $old = json_decode(file_get_contents(__DIR__ . '/fixtures/components_332.json'), true);
        $new = core_catalogue::components();

        $this->assertSame(array_column($old, 'name'), array_keys($new));
        foreach ($old as $expected) {
            $actual = $new[$expected['name']];
            $this->assertSame((int) $expected['id'], $actual['id'], $expected['name']);
            $this->assertSame($expected['type'], $actual['category'], $expected['name']);
            foreach (['imageClass', 'code', 'text', 'docs', 'variants'] as $field) {
                $this->assertSame($expected[$field], $actual[$field], $expected['name'] . ' ' . $field);
            }
        }
    }

    /**
     * Every component names a default category that exists, and an audience.
     */
    public function test_defaults_are_usable(): void {
        foreach (core_catalogue::components() as $name => $definition) {
            $this->assertContains($definition['category'], core_catalogue::default_categories(), $name);
            $this->assertContains($definition['audience'], ['everyone', 'staff'], $name);
            $this->assertTrue(get_string_manager()->string_exists($name, 'tiny_c4l'), $name);
        }
        foreach (core_catalogue::default_categories() as $langkey) {
            $this->assertTrue(get_string_manager()->string_exists($langkey, 'tiny_c4l'), $langkey);
        }
    }
}
