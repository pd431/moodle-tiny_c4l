@editor @tiny @editor_tiny @tiny_c4l @javascript
Feature: Site admins manage C4L categories and components
  In order to fit Components for Learning to our courses
  As a site admin
  I need to choose which components exist, where they appear and who can use them

  Background:
    Given the following "courses" exist:
      | shortname | fullname |
      | C1        | Course 1 |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name      | intro     | introformat | course | contentformat | idnumber |
      | forum    | Forum1    | ForumDesc | 1           | C1     | 1             | forum1   |
      | page     | PageName1 | PageDesc1 | 1           | C1     | 1             | page1    |

  Scenario: A fresh site shows the default categories in order
    Given I log in as "admin"
    When I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    Then "Contextual" "tiny_c4l > category" should appear before "Procedural" "tiny_c4l > category"
    And "Procedural" "tiny_c4l > category" should appear before "Evaluative" "tiny_c4l > category"
    And "Evaluative" "tiny_c4l > category" should appear before "Helper" "tiny_c4l > category"
    And "Helper" "tiny_c4l > category" should appear before "Custom" "tiny_c4l > category"
    And I should see "No components" in the "Custom" "tiny_c4l > category"

  Scenario: Add a category and it appears as a tab when it holds a component
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Add category" "link"
    And I set the field "Name" to "Assessment info"
    And I press "Save changes"
    And I move the "Due date" tiny_c4l component to the "Assessment info" category from its menu
    Then "Due date" "tiny_c4l > component" should exist in the "Assessment info" "tiny_c4l > category"
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And I should see "Assessment info" in the ".c4l-buttons-filters" "css_element"

  Scenario: An empty category is not shown in the editor
    Given the following "tiny_c4l > categories" exist:
      | name      |
      | Empty one |
    When I am on the PageName1 "page activity editing" page logged in as admin
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    Then I should see "Contextual" in the ".c4l-buttons-filters" "css_element"
    And I should not see "Empty one" in the ".c4l-buttons-filters" "css_element"
    And I should not see "Custom" in the ".c4l-buttons-filters" "css_element"

  Scenario: Rename a default category
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I set the field "Edit name of Contextual" to "In the text"
    Then "In the text" "tiny_c4l > category" should exist
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And I should see "In the text" in the ".c4l-buttons-filters" "css_element"
    And I should not see "Contextual" in the ".c4l-buttons-filters" "css_element"

  Scenario: Reorder categories from the Move dialogue
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Move Procedural" "button" in the "Procedural" "tiny_c4l > category"
    And I click on "To the top of the list" "link" in the "Move Procedural" "dialogue"
    Then "Procedural" "tiny_c4l > category" should appear before "Contextual" "tiny_c4l > category"
    And I reload the page
    And "Procedural" "tiny_c4l > category" should appear before "Contextual" "tiny_c4l > category"

  Scenario: Reorder a component inside its category from the Move dialogue
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Move Tip" "button" in the "Tip" "tiny_c4l > component"
    And I click on "To the top of \"Contextual\"" "link" in the "Move Tip" "dialogue"
    Then "Tip" "tiny_c4l > component" should appear before "Key concept" "tiny_c4l > component"
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And "Tip" "button" should appear before "Key concept" "button"

  Scenario: Deleting a category that holds components moves them first
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Delete Helper" "button"
    And I set the field "Move its components to" to "Contextual"
    And I click on "Delete" "button" in the "Delete Helper" "dialogue"
    Then "Helper" "tiny_c4l > category" should not exist
    And "All-purpose card" "tiny_c4l > component" should exist in the "Contextual" "tiny_c4l > category"

  Scenario: The last category cannot be deleted
    Given only the "Contextual" tiny_c4l category is left
    And I log in as "admin"
    When I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    Then "Delete Contextual" "button" should not exist
    And "All-purpose card" "tiny_c4l > component" should exist in the "Contextual" "tiny_c4l > category"

  Scenario: A hidden core component is hidden from everyone
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Hide Tip" "button"
    Then I should see "Hidden" in the "Tip" "tiny_c4l > component"
    And "Show Tip" "button" should exist
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And "Key concept" "button" should exist in the ".c4l-buttons-grid" "css_element"
    And "Tip" "button" should not exist in the ".c4l-buttons-grid" "css_element"

  Scenario: Move a core component to another category
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I move the "Tip" tiny_c4l component to the "Helper" category from its menu
    Then "Tip" "tiny_c4l > component" should exist in the "Helper" "tiny_c4l > category"
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And I click on "Helper" "button" in the ".c4l-buttons-filters" "css_element"
    And "Tip" "button" should be visible

  Scenario: Set who can use a component from the manage screen
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I set the field "Who can use Tip" to "Staff only"
    And I reload the page
    Then the field "Who can use Tip" matches value "Staff only"
    And the field "Who can use Key concept" matches value "Everyone"

  Scenario: A staff-only component is hidden from students but shown to teachers
    Given the following tiny_c4l components have audience:
      | component  | audience   |
      | tip        | Staff only |
      | keyconcept | Everyone   |
    When I am on the "Forum1" "forum activity" page logged in as "student1"
    And I click on "Add discussion topic" "link"
    And I click on the "C4L" button for the "Message" TinyMCE editor
    Then "Key concept" "button" should exist in the ".c4l-buttons-grid" "css_element"
    And "Tip" "button" should not exist in the ".c4l-buttons-grid" "css_element"
    And I log out
    And I am on the "Forum1" "forum activity" page logged in as "teacher1"
    And I click on "Add discussion topic" "link"
    And I click on the "C4L" button for the "Message" TinyMCE editor
    And "Tip" "button" should exist in the ".c4l-buttons-grid" "css_element"

  Scenario: Add a custom component without touching a count setting
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Add custom component" "link"
    And I set the following fields to these values:
      | Name                  | Warning box                                        |
      | Category              | Custom                                             |
      | Who can use it        | Everyone                                           |
      | HTML code             | <div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div> |
      | Standard custom icon  | 1                                                  |
    And I press "Save changes"
    Then "Warning box" "tiny_c4l > component" should exist in the "Custom" "tiny_c4l > category"
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And I click on "Custom" "button" in the ".c4l-buttons-filters" "css_element"
    And I click on "Warning box" "button"
    And I press "Save and display"
    And "div.c4lv-customcomp1" "css_element" should exist

  Scenario: A custom component can use a Font Awesome icon
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Add custom component" "link"
    And I set the following fields to these values:
      | Name                   | Warning box                                        |
      | HTML code              | <div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div> |
      | Font Awesome icon      | 1                                                  |
      | Font Awesome icon name | fa-triangle-exclamation                            |
    Then ".tiny_c4l-iconpreview .fa-triangle-exclamation" "css_element" should exist
    And I press "Save changes"
    And I am on the PageName1 "page activity editing" page
    And I click on the "C4L" button for the "Page content" TinyMCE editor
    And I click on "Custom" "button" in the ".c4l-buttons-filters" "css_element"
    And "button[data-id='customcomp1'] .fa-triangle-exclamation" "css_element" should be visible

  Scenario: A Font Awesome icon name that does not exist is refused
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Add custom component" "link"
    And I set the following fields to these values:
      | Name                   | Warning box                                        |
      | HTML code              | <div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div> |
      | Font Awesome icon      | 1                                                  |
      | Font Awesome icon name | fa-not-a-real-icon                                 |
    And I press "Save changes"
    Then I should see "is not a Font Awesome icon on this site"

  Scenario: More than twelve custom components can exist
    Given 13 tiny_c4l custom components exist
    And I log in as "admin"
    When I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    Then "Custom 13" "tiny_c4l > component" should exist in the "Custom" "tiny_c4l > category"
    And I should see "13 components" in the "Custom" "tiny_c4l > category"

  Scenario: Name and HTML code are required for a custom component
    Given I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Add custom component" "link"
    And I set the field "Standard custom icon" to "1"
    And I press "Save changes"
    Then I should see "Required" in the "Name" "form_row"
    And I should see "Required" in the "HTML code" "form_row"

  Scenario: Core components cannot be deleted or have their code edited
    Given the following "tiny_c4l > custom components" exist:
      | name  |
      | First |
    And I log in as "admin"
    When I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    Then "Delete First" "button" should exist
    And "Edit settings of First" "link" should exist
    And "Delete Tip" "button" should not exist
    And "Edit settings of Tip" "link" should not exist

  Scenario: A deleted custom component's number is not reused
    Given the following "tiny_c4l > custom components" exist:
      | name   |
      | First  |
      | Second |
    And I log in as "admin"
    And I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Manage components" in site administration
    When I click on "Delete Second" "button"
    And I click on "Delete" "button" in the "Delete Second" "dialogue"
    And "Second" "tiny_c4l > component" should not exist
    And I click on "Add custom component" "link"
    And I set the following fields to these values:
      | Name                 | Third                                              |
      | HTML code            | <div class="{{CUSTOMCLASS}}">{{PLACEHOLDER}}</div> |
      | Standard custom icon | 1                                                  |
    And I press "Save changes"
    Then the tiny_c4l custom component "Third" should have number 3
    And I click on "Edit settings of Third" "link"
    And I should see "c4lv-customcomp3"

  Scenario: The numbered custom component settings are gone
    Given I log in as "admin"
    When I navigate to "Plugins > Text editors > TinyMCE editor > Components for Learning (C4L) > Settings" in site administration
    Then I should not see "Number of custom components"
    And I should not see "Aimed at Students"
    And I should see "Enable preview"
    And I should see "Bank of images"
