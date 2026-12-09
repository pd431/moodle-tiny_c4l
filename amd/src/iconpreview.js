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

/**
 * Shows the Font Awesome icon an admin is typing the name of, on the custom component form.
 *
 * @module      tiny_c4l/iconpreview
 * @copyright   2026 onwards the tiny_c4l contributors
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Keep the preview in step with the icon name field.
 */
export const init = () => {
    const input = document.querySelector('input[name="iconname"]');
    const preview = document.querySelector('.tiny_c4l-iconpreview');
    if (!input || !preview) {
        return;
    }
    const show = () => {
        const name = input.value.trim();
        preview.replaceChildren();
        if (/^fa-[a-z0-9]+(-[a-z0-9]+)*$/.test(name)) {
            const icon = document.createElement('i');
            icon.className = 'icon fa fa-fw ' + name;
            preview.append(icon);
        }
    };
    input.addEventListener('input', show);
    show();
};
