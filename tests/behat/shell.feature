@theme @theme_sisface @javascript
Feature: Tools of the top bar in the side menu
  In order to have the whole height of the window for the page
  As a user
  I need the search, my menu, notifications, messages and edit mode in the side menu, or in a bar at the bottom of small screens

  Background:
    Given the following config values are set as admin:
      | theme | sisface |
      | forcelogin | 0 |
      | enablemyhome | 1 |
      | enablemycourses | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Ana | Souza | student1@example.com |
      | teacher1 | Bruno | Lima | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course one | C1 |
      | Course two | C2 |
    And the following "course enrolments" exist:
      | user | course | role |
      | student1 | C1 | student |
      | teacher1 | C1 | editingteacher |
    And I change window size to "large"

  Scenario: There is no top bar and the tools sit in the foot of the side menu
    Given I log in as "student1"
    When I visit "/my/"
    Then the content of the page starts within 24 pixels of the top of the window
    And "#user-menu-toggle" "css_element" lies in the foot of the side menu and inside the window
    And ".popover-region-notifications .popover-region-toggle" "css_element" lies in the foot of the side menu and inside the window
    And "a[id^='message-drawer-toggle']" "css_element" lies in the foot of the side menu and inside the window
    And "body.sf-has-rail .navbar.fixed-top .navbar-brand" "css_element" should not be visible
    And I click on "#user-menu-toggle" "css_element"
    And "#user-action-menu" "css_element" lies beside the side menu and inside the window
    And I click on "#user-menu-toggle" "css_element"
    And I follow "Preferences" in the user menu
    And I should see "Preferred language"

  Scenario: The narrow side menu keeps the tools as a column of icons
    Given I log in as "student1"
    And I visit "/my/"
    When I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    Then "#user-menu-toggle" "css_element" lies in the foot of the side menu and inside the window
    And I open the notification popover
    And ".popover-region-notifications .popover-region-container" "css_element" lies beside the side menu and inside the window
    And I open messaging
    And "[data-region='right-hand-drawer']" "css_element" lies beside the side menu and inside the window
    And I click on "[data-region='right-hand-drawer'] [data-action='closedrawer']" "css_element"
    And I follow "Profile" in the user menu
    And I should see "Ana Souza" in the ".page-header-headings" "css_element"

  Scenario: Edit mode is switched in the foot of the side menu
    Given I log in as "teacher1"
    And I am on "Course one" course homepage
    And ".editmode-switch-form" "css_element" lies in the foot of the side menu and inside the window
    When I turn editing mode on
    Then "body.editing.sf-has-rail" "css_element" should exist
    And I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    And ".editmode-switch-form" "css_element" lies in the foot of the side menu and inside the window
    And I turn editing mode off
    And "body.editing" "css_element" should not exist

  Scenario: The side menu searches the courses, also when it is narrow
    Given I log in as "student1"
    And I visit "/my/"
    And I set the field "Search courses" to "Course two"
    When I press the enter key
    Then I should see "Course two" in the "#region-main" "css_element"
    And I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    And ".sf-rail-search-input" "css_element" should not be visible
    And I click on "Search courses" "link" in the ".sf-rail" "css_element"
    And "body.sf-rail-open" "css_element" should exist
    And the focused element is "#sf-rail-search-input" "css_element"

  Scenario: The side menu uses the site-wide search when it is on
    Given the following config values are set as admin:
      | enableglobalsearch | 1 |
    And I log in as "student1"
    When I visit "/my/"
    Then "form.sf-rail-search[action$='/search/index.php'] input[name='q']" "css_element" should exist
    And "#usernavigation .simplesearchform" "css_element" should not exist

  Scenario: On a small screen the tools are in a bar at the bottom
    Given I change window size to "mobile"
    And I log in as "student1"
    When I visit "/my/"
    Then ".navbar-toggler" "css_element" lies in the bar at the bottom and inside the window
    And ".sf-bar-link[href*='/my/courses.php']" "css_element" lies in the bar at the bottom and inside the window
    And ".sf-bar-link[href*='redirect=0']" "css_element" lies in the bar at the bottom and inside the window
    And "#user-menu-toggle" "css_element" lies in the bar at the bottom and inside the window
    And I open the notification popover
    And ".popover-region-notifications .popover-region-container" "css_element" lies above the bar at the bottom and inside the window
    And I click on "Side panel" "button"
    And "#sf-drawer-search-input" "css_element" should be visible
    And I click on ".sf-bar-link[href*='/my/courses.php']" "css_element"
    And I should see "My courses" in the ".page-header-headings" "css_element"
    And I follow "Profile" in the user menu
    And I should see "Ana Souza" in the ".page-header-headings" "css_element"

  Scenario: With the menu on top the bar stays at the top
    Given the following config values are set as admin:
      | navposition | top | theme_sisface |
    And I log in as "student1"
    When I visit "/my/"
    Then ".navbar.fixed-top .primary-navigation" "css_element" should be visible
    And ".sf-bar-link" "css_element" should not exist
