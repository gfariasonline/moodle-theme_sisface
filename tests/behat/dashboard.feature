@theme @theme_sisface @javascript
Feature: Dashboard band
  In order to go back to what I was studying
  As a student
  I need a band on the dashboard with the last course I opened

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

  Scenario: A student goes back to the last course from the dashboard
    Given I log in as "student1"
    And I am on "Course one" course homepage
    And I visit "/my/"
    And I should see "Course one" in the ".sf-dashband" "css_element"
    When I click on "Continue" "link" in the ".sf-dashband" "css_element"
    Then I should see "Course one" in the ".page-header-headings" "css_element"
    And ".sf-dashband" "css_element" should not exist

  Scenario: A student moves a block of the dashboard while editing
    Given I log in as "student1"
    And I visit "/my/"
    And I turn editing mode on
    And ".sf-dashband" "css_element" should exist
    And "Course overview" "block" should appear before "Timeline" "block"
    When I click on "Move Timeline block" "menuitem" in the "Timeline" "block"
    And I click on "To item \"Course overview\"" "button"
    And I reload the page
    Then "Timeline" "block" should appear before "Course overview" "block"
