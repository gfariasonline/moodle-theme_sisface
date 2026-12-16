@theme @theme_sisface @javascript
Feature: Side rail menu
  In order to move around the site with more room for the content
  As a student
  I need a side menu that stays the way I left it

  Background:
    Given the following config values are set as admin:
      | theme | sisface |
      | forcelogin | 0 |
      | enablemyhome | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Ana | Souza | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course one | C1 |
    And the following "course enrolments" exist:
      | user | course | role |
      | student1 | C1 | student |
    And I change window size to "large"

  Scenario: The rail stays collapsed after reloading the page
    Given I log in as "student1"
    And I visit "/my/"
    And "body.sf-has-rail .sf-rail" "css_element" should exist
    And ".primary-navigation" "css_element" should not be visible
    And the toggle of the side menu is named "Collapse menu"
    When I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    Then "body.sf-rail-collapsed" "css_element" should exist
    And I reload the page
    And "body.sf-has-rail.sf-rail-collapsed .sf-rail" "css_element" should exist
    And "[data-action='sf-rail-toggle'][data-expanded='false']" "css_element" should exist
    And the toggle of the side menu is named "Expand menu"
    And I click on "Expand menu" "button" in the ".sf-rail" "css_element"
    And I reload the page
    And "body.sf-rail-collapsed" "css_element" should not exist

  Scenario: The choice of the menu holds on course pages
    Given I log in as "student1"
    And I am on "Course one" course homepage
    And "body.sf-rail-collapsed" "css_element" should not exist
    And "[data-action='sf-rail-toggle'][data-expanded='true']" "css_element" should exist
    When I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    And I reload the page
    Then "body.sf-has-rail.sf-rail-collapsed" "css_element" should exist
    And "body.sf-rail-open" "css_element" should not exist
    When I click on "Expand menu" "button" in the ".sf-rail" "css_element"
    And I visit "/my/"
    Then "body.sf-has-rail" "css_element" should exist
    And "body.sf-rail-collapsed" "css_element" should not exist

  Scenario: A group of the narrow rail opens the rail
    Given the custom menu items are:
      """
      More help
      -Guide|/help.php
      """
    And I log in as "student1"
    And I visit "/my/"
    And I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    And I am on "Course one" course homepage
    When I click on ".sf-rail summary" "css_element"
    Then "body.sf-rail-open" "css_element" should exist
    And I should see "Guide" in the ".sf-rail" "css_element"

  Scenario: A group of the collapsed rail opens it for a moment and the saved choice stays
    Given the custom menu items are:
      """
      More help
      -Guide|/help.php
      """
    And I log in as "student1"
    And I visit "/my/"
    And I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    And "body.sf-rail-collapsed" "css_element" should exist
    When I click on ".sf-rail summary" "css_element"
    Then "body.sf-rail-collapsed.sf-rail-open" "css_element" should exist
    And I should see "Guide" in the ".sf-rail" "css_element"
    And I press the escape key
    And "body.sf-rail-open" "css_element" should not exist
    And the focused element is "[data-action='sf-rail-toggle']" "css_element"
    And I click on ".sf-rail summary" "css_element"
    And I click on "#region-main" "css_element"
    And "body.sf-rail-open" "css_element" should not exist
    And I reload the page
    And "body.sf-rail-collapsed .sf-rail" "css_element" should exist
    And "[data-action='sf-rail-toggle'][data-expanded='false']" "css_element" should exist

  Scenario: With the menu on top there is no rail
    Given the following config values are set as admin:
      | navposition | top | theme_sisface |
    And I log in as "student1"
    When I visit "/my/"
    Then "body.theme-sisface .sf-rail" "css_element" should not exist
    And ".sf-rail" "css_element" should not exist
    And ".primary-navigation" "css_element" should be visible

  Scenario: On a small screen the native drawer takes the colours of the side menu
    Given I change window size to "mobile"
    And I log in as "student1"
    And I visit "/my/"
    When I click on "Side panel" "button"
    Then "body.sf-side-menu #theme_boost-drawers-primary" "css_element" should be visible
    And the drawer of the primary menu has the background "rgb(255, 255, 255)"

  Scenario: In the colour style the drawer takes the side menu colour
    Given the following config values are set as admin:
      | railstyle | colour | theme_sisface |
    And the stylesheet of the theme is built again
    And I change window size to "mobile"
    And I log in as "student1"
    And I visit "/my/"
    When I click on "Side panel" "button"
    Then "body.sf-side-menu #theme_boost-drawers-primary" "css_element" should be visible
    And the drawer of the primary menu has the background "rgb(8, 38, 93)"

  Scenario: On a small screen the drawer has the entries, icons and courses of the side menu
    Given the following config values are set as admin:
      | enablemycourses | 1 |
    And the custom menu items are:
      """
      More help
      -Guide|/help.php
      """
    And I change window size to "mobile"
    And I log in as "student1"
    And I visit "/my/"
    When I click on "Side panel" "button"
    Then ".drawer-primary .sf-drawer-menu" "css_element" should be visible
    And ".drawer-primary .sf-drawer-menu i.fa-gauge" "css_element" should exist
    And ".drawer-primary .list-group" "css_element" should not exist
    And I should see "My courses" in the ".sf-drawer-menu .sf-rail-heading" "css_element"
    And I click on ".sf-drawer-menu summary" "css_element"
    And I should see "Guide" in the ".sf-drawer-menu" "css_element"
    And I click on "Course one" "link" in the ".sf-drawer-menu" "css_element"
    And I should see "Course one" in the ".page-header-headings" "css_element"

  Scenario: On a tablet the side panel button opens the drawer with the menu
    Given I change window size to "tablet"
    And I log in as "student1"
    And I visit "/my/"
    And ".primary-navigation" "css_element" should not be visible
    When I click on "Side panel" "button"
    Then ".drawer-primary .sf-drawer-menu" "css_element" should be visible
    And I should see "Course one" in the ".sf-drawer-menu" "css_element"

  Scenario: With the menu on top the drawer stays native
    Given I change window size to "mobile"
    And the following config values are set as admin:
      | navposition | top | theme_sisface |
    And I log in as "student1"
    When I visit "/my/"
    Then "body.sf-side-menu" "css_element" should not exist
    And ".sf-drawer-menu" "css_element" should not exist

  Scenario: The panel names the site once and lists the courses of the student
    Given the following config values are set as admin:
      | enablemycourses | 1 |
    And I log in as "student1"
    When I visit "/my/"
    Then "body.sf-has-rail .sf-rail .sf-rail-brand" "css_element" should exist
    And ".navbar.fixed-top .navbar-brand" "css_element" should not be visible
    And I should see "My courses" in the ".sf-rail-heading" "css_element"
    And I should see "Course one" in the ".sf-rail-courses" "css_element"
    And I should see "All courses" in the ".sf-rail-courses" "css_element"
    And I click on "Course one" "link" in the ".sf-rail-courses" "css_element"
    And I should see "Course one" in the ".page-header-headings" "css_element"
    And ".sf-rail-course.active[aria-current='page']" "css_element" should exist

  Scenario: The narrow rail keeps the course links by name
    Given I log in as "student1"
    And I visit "/my/"
    And I click on "Collapse menu" "button" in the ".sf-rail" "css_element"
    When I click on "Course one" "link" in the ".sf-rail-courses" "css_element"
    Then I should see "Course one" in the ".page-header-headings" "css_element"
    And "body.sf-rail-collapsed .sf-rail-course.active" "css_element" should exist

  Scenario: The course list can be turned off
    Given the following config values are set as admin:
      | railcourses | 0 | theme_sisface |
    And I log in as "student1"
    When I visit "/my/"
    Then "body.sf-has-rail .sf-rail-brand" "css_element" should exist
    And ".sf-rail-courses" "css_element" should not exist
