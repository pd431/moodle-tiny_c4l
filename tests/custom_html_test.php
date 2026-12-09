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

use tiny_c4l\local\custom_html;

/**
 * Preparing a custom component's HTML for the editor.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tiny_c4l\local\custom_html
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tiny_c4l\local\custom_html::class)]
final class custom_html_test extends \advanced_testcase {
    /**
     * Add a file to the custom images bank.
     *
     * @param string $filename
     * @return \stored_file
     */
    private function add_image(string $filename): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'tiny_c4l',
            'filearea' => 'customimagesbank',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], 'image');
    }

    /**
     * The markers survive cleaning, inline styles and scripts do not.
     */
    public function test_markers_kept_and_code_cleaned(): void {
        $this->resetAfterTest();
        $code = '<div class="{{CUSTOMCLASS}} box" style="color: red" onclick="x()">{{PLACEHOLDER}}<script>x()</script></div>';
        $this->assertSame(
            '<div class="{{CUSTOMCLASS}} box">{{PLACEHOLDER}}</div>',
            custom_html::prepare($code, [])
        );
    }

    /**
     * An image bank file name becomes that file's URL; an unknown name becomes nothing.
     */
    public function test_image_bank_names_become_urls(): void {
        $this->resetAfterTest();
        $this->add_image('warning.png');
        $images = custom_html::image_bank();
        $this->assertSame(['warning.png'], array_keys($images));

        $code = '<div class="{{CUSTOMCLASS}}"><img src="{{warning.png}}" alt="{{nothere.png}}"></div>';
        $html = custom_html::prepare($code, $images);
        $contextid = \context_system::instance()->id;
        $this->assertStringContainsString(
            'src="https://www.example.com/moodle/pluginfile.php/' . $contextid . '/tiny_c4l/customimagesbank/0/warning.png"',
            $html
        );
        $this->assertStringContainsString('alt=""', $html);
        $this->assertStringContainsString('class="{{CUSTOMCLASS}}"', $html);
    }
}
