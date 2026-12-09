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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use tiny_c4l\local\registry;

/**
 * Steps for the manage components screen.
 *
 * @package    tiny_c4l
 * @category   test
 * @copyright  2026 onwards the tiny_c4l contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tiny_c4l extends behat_base {
    /**
     * "tiny_c4l > category" and "tiny_c4l > component": a block or row of the manage components screen, by name.
     *
     * @return behat_component_named_selector[]
     */
    public static function get_partial_named_selectors(): array {
        return [
            new behat_component_named_selector('category', [
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' tiny_c4l-category ')]"
                    . "[@data-category-name = %locator%]",
            ]),
            new behat_component_named_selector('component', [
                "//tr[contains(concat(' ', normalize-space(@class), ' '), ' tiny_c4l-component ')]"
                    . "[@data-component-name = %locator%]",
            ]),
        ];
    }

    /**
     * The id of a component by the name on its button.
     *
     * @param string $name
     * @return int
     */
    private function component_id(string $name): int {
        foreach (registry::components() as $component) {
            if ($component->displayname === $name || $component->name === $name) {
                return $component->id;
            }
        }
        throw new Exception("No tiny_c4l component called '$name'");
    }

    /**
     * Send a component to another category from its "Move to category" menu.
     *
     * @When I move the :component tiny_c4l component to the :category category from its menu
     * @param string $component
     * @param string $category
     */
    public function i_move_the_component_to_the_category_from_its_menu(string $component, string $category): void {
        $this->execute('behat_general::i_click_on_in_the', [
            get_string('movetocategorynamed', 'tiny_c4l', $component), 'button', $component, 'tiny_c4l > component',
        ]);
        $this->execute('behat_general::i_click_on_in_the', [$category, 'link', $component, 'tiny_c4l > component']);
    }

    /**
     * Set who can use core components.
     *
     * @Given the following tiny_c4l components have audience:
     * @param TableNode $table Columns component and audience (Everyone or Staff only).
     */
    public function the_following_components_have_audience(TableNode $table): void {
        foreach ($table->getHash() as $row) {
            registry::set_audience(
                $this->component_id($row['component']),
                $row['audience'] === 'Everyone' ? registry::AUDIENCE_EVERYONE : registry::AUDIENCE_STAFF
            );
        }
    }

    /**
     * Delete every category but one, moving all components into it.
     *
     * @Given only the :name tiny_c4l category is left
     * @param string $name
     */
    public function only_the_category_is_left(string $name): void {
        $categories = array_column(registry::categories(), 'id', 'displayname');
        foreach ($categories as $other => $id) {
            if ($other !== $name) {
                registry::delete_category($id, $categories[$name]);
            }
        }
    }

    /**
     * Create numbered custom components.
     *
     * @Given :count tiny_c4l custom components exist
     * @param int $count
     */
    public function custom_components_exist(int $count): void {
        for ($i = 1; $i <= $count; $i++) {
            registry::save_custom((object) [
                'buttonname' => "Custom $i",
                'code' => '<div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div>',
            ]);
        }
    }

    /**
     * Check the number a custom component's CSS class carries.
     *
     * @Then the tiny_c4l custom component :name should have number :number
     * @param string $name
     * @param int $number
     */
    public function the_custom_component_should_have_number(string $name, int $number): void {
        \cache::make('tiny_c4l', 'registry')->purge();
        $actual = registry::custom_number(registry::component($this->component_id($name)));
        if ($actual !== $number) {
            throw new Exception("'$name' has number $actual, not $number");
        }
    }
}
