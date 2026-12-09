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

use tiny_c4l\local\icon;

/**
 * Font Awesome icon names for custom components.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\local\icon
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\local\icon::class)]
final class icon_test extends \basic_testcase {
    /**
     * The site's own Font Awesome list can be read.
     */
    public function test_names_are_found(): void {
        $this->assertGreaterThan(1000, count(icon::names()));
    }

    /**
     * Names and whether they are accepted.
     *
     * @return array[]
     */
    public static function names_provider(): array {
        return [
            'a solid icon' => ['fa-triangle-exclamation', true],
            'another solid icon' => ['fa-book', true],
            'not an icon' => ['fa-not-a-real-icon', false],
            'a brand icon needs another class' => ['fa-github', false],
            'no prefix' => ['book', false],
            'two classes' => ['fa-book fa-spin', false],
            'markup' => ['fa-book"><script>', false],
            'empty' => ['', false],
        ];
    }

    /**
     * Only a single, known, solid icon name is accepted.
     */
    public function test_is_valid(): void {
        foreach (self::names_provider() as $case => [$name, $valid]) {
            $this->assertSame($valid, icon::is_valid($name), $case);
        }
    }
}
