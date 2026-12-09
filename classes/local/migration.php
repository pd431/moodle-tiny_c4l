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
 * Moves a 3.3 site's settings into the categories and components tables.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class migration {
    /** The most custom components the old settings allowed. */
    const OLD_CUSTOM_LIMIT = 12;

    /** The old per-number custom component settings, without their number. */
    const OLD_CUSTOM_SETTINGS = ['title', 'enable', 'name', 'icon', 'text', 'code', 'variant', 'sortorder'];

    /**
     * Seed the tables so the picker shows each user exactly what it showed before, then remove the old settings.
     *
     * Does nothing on a site that already has its categories.
     */
    public static function from_settings(): void {
        if (registry::categories()) {
            return;
        }
        $config = get_config('tiny_c4l');

        // Students saw a core component only when it was ticked in one of the two lists.
        $studentallowed = null;
        if (isset($config->aimedatstudents) || isset($config->notintendedforstudents)) {
            $studentallowed = array_filter(array_merge(
                explode(',', $config->aimedatstudents ?? ''),
                explode(',', $config->notintendedforstudents ?? '')
            ));
        }
        registry::install_defaults($studentallowed);

        // Custom components keep their number, so content saved with their class keeps its styling.
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $count = min(self::OLD_CUSTOM_LIMIT, (int) ($config->customcompcount ?? 0));
        for ($number = 1; $number <= $count; $number++) {
            $name = trim($config->{"customcompname$number"} ?? '');
            $code = trim($config->{"customcompcode$number"} ?? '');
            if ($name === '' && $code === '') {
                continue;
            }
            $icons = $fs->get_area_files($contextid, 'tiny_c4l', "customcompicon$number", 0, 'filename', false);
            $icon = !empty($config->{"customcompicon$number"}) ? reset($icons) : false;
            $id = registry::save_custom((object) [
                'number' => $number,
                'buttonname' => $name,
                'code' => $config->{"customcompcode$number"} ?? '',
                'placeholder' => $config->{"customcomptext$number"} ?? '',
                'variants' => ($config->{"customcompvariant$number"} ?? '') === '1',
                // Half filled components were never shown.
                'enabled' => ($config->{"customcompenable$number"} ?? '') === '1' && $name !== '' && $code !== '',
                // Students never saw custom components.
                'audience' => registry::AUDIENCE_STAFF,
                'sortorder' => (int) ($config->{"customcompsortorder$number"} ?? $number),
                'icontype' => $icon ? 'file' : 'none',
            ]);
            if ($icon) {
                $fs->create_file_from_storedfile(['filearea' => 'componenticon', 'itemid' => $id], $icon);
            }
        }
        // Numbers of the old slots are never handed out again.
        set_config('nextcustomnumber', max($count + 1, (int) get_config('tiny_c4l', 'nextcustomnumber')), 'tiny_c4l');

        foreach (['aimedatstudents', 'notintendedforstudents', 'customcompcount'] as $setting) {
            unset_config($setting, 'tiny_c4l');
        }
        for ($number = 1; $number <= self::OLD_CUSTOM_LIMIT; $number++) {
            foreach (self::OLD_CUSTOM_SETTINGS as $setting) {
                unset_config("customcomp$setting$number", 'tiny_c4l');
            }
            $fs->delete_area_files($contextid, 'tiny_c4l', "customcompicon$number");
        }
    }
}
