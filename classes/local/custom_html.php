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

namespace tiny_c4l\local;

/**
 * Prepares the HTML an admin wrote for a custom component so the editor can insert it.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_html {
    /**
     * The images in the custom images bank, by file name.
     *
     * @return \stored_file[]
     */
    public static function image_bank(): array {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'tiny_c4l',
            'customimagesbank',
            false,
            'itemid',
            false
        );
        $byname = [];
        foreach ($files as $file) {
            $byname[$file->get_filename()] = $file;
        }
        return $byname;
    }

    /**
     * Turn the admin's code into the HTML the editor inserts.
     *
     * Image bank file names in double curly brackets become the file's URL, the HTML is cleaned, inline styles
     * are removed, and the CUSTOMCLASS and PLACEHOLDER markers are kept for the editor to fill in.
     *
     * @param string $code The code as the admin wrote it.
     * @param \stored_file[] $images Image bank files by file name.
     * @return string
     */
    public static function prepare(string $code, array $images): string {
        // Replace {} before searching for images and cleaning code (FORMAT_HTML).
        $html = str_replace('{{CUSTOMCLASS}}', '~~CUSTOMCLASS~~', $code);
        $html = str_replace('{{PLACEHOLDER}}', '~~PLACEHOLDER~~', $html);

        // Set url images.
        $html = preg_replace_callback(
            '/{{([^}]*)}}/',
            function ($matches) use ($images) {
                if (isset($matches[1]) && isset($images[$matches[1]])) {
                    $file = $images[$matches[1]];
                    return \moodle_url::make_pluginfile_url(
                        $file->get_contextid(),
                        $file->get_component(),
                        $file->get_filearea(),
                        $file->get_itemid(),
                        $file->get_filepath(),
                        $file->get_filename(),
                        false
                    )->out();
                }
                return '';
            },
            $html
        );

        // Clean HTML code.
        $html = format_text($html, FORMAT_HTML);
        $html = preg_replace('/ style=("|\')(.*?)("|\')/', '', $html);

        // Restore {}.
        $html = str_replace('~~CUSTOMCLASS~~', '{{CUSTOMCLASS}}', $html);
        $html = str_replace('~~PLACEHOLDER~~', '{{PLACEHOLDER}}', $html);

        return $html;
    }
}
