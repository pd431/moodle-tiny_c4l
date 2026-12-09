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
 * Font Awesome icon names an admin may give a custom component.
 *
 * @package    tiny_c4l
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class icon {
    /** @var string[]|null Icon names the site ships, without the fa- prefix. */
    private static $names = null;

    /**
     * Whether the name is a solid Font Awesome icon this site can show.
     *
     * @param string $name For example fa-triangle-exclamation.
     * @return bool
     */
    public static function is_valid(string $name): bool {
        if (!preg_match('/^fa-[a-z0-9]+(-[a-z0-9]+)*$/', $name)) {
            return false;
        }
        $names = self::names();
        // A site whose Font Awesome list cannot be read accepts any well formed name.
        return !$names || in_array(substr($name, 3), $names, true);
    }

    /**
     * The icon names in the Font Awesome set that comes with this Moodle.
     *
     * @return string[]
     */
    public static function names(): array {
        global $CFG;

        if (self::$names !== null) {
            return self::$names;
        }
        self::$names = [];
        $candidates = [
            ($CFG->root ?? $CFG->dirroot) . '/lib/bundles/fontawesome/scss/_variables.scss',
            $CFG->dirroot . '/theme/boost/scss/fontawesome/_variables.scss',
        ];
        foreach ($candidates as $file) {
            if (!is_readable($file)) {
                continue;
            }
            // The solid and regular icons are the map $fa-icons; brands are a separate map and need another class.
            if (preg_match('/^\$fa-icons:\s*\((.*?)^\);/ms', file_get_contents($file), $map)) {
                preg_match_all('/^\s*"([a-z0-9-]+)"\s*:/m', $map[1], $found);
                self::$names = $found[1];
                break;
            }
        }
        return self::$names;
    }
}
