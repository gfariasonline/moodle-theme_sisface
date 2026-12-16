@theme @theme_sisface @javascript
Feature: Course page
  In order to know where I am in a course
  As a student
  I need the course band with my progress and the next activity

  Background:
    Given the following config values are set as admin:
      | theme | sisface |
      | forcelogin | 0 |
      | enablemyhome | 1 |
      | enablecompletion | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Ana | Souza | student1@example.com |
      | teacher1 | Bruno | Lima | teacher1@example.com |
    And the following "course" exists:
      | fullname | Course one |
      | shortname | C1 |
      | format | topics |
      | numsections | 2 |
      | initsections | 1 |
      | enablecompletion | 1 |
    And the following "course enrolments" exist:
      | user | course | role |
      | student1 | C1 | student |
      | teacher1 | C1 | editingteacher |
    And the following "activities" exist:
      | activity | name | course | idnumber | section | completion |
      | page | Reading one | C1 | p1 | 1 | 1 |
      | page | Reading two | C1 | p2 | 1 | 1 |
    And I change window size to "large"

  Scenario: A student starts the course and continues with the next activity
    Given I log in as "student1"
    When I am on "Course one" course homepage
    Then I should see "Reading one" in the ".sf-courseband" "css_element"
    And I click on "Start" "link" in the ".sf-courseband" "css_element"
    And I press "Mark as done"
    And "[data-toggletype='manual:undo']" "css_element" should exist
    And I am on "Course one" course homepage
    And I should see "50% complete" in the ".sf-courseband" "css_element"
    And I should see "Reading two" in the ".sf-courseband" "css_element"
    And "Continue" "link" should exist in the ".sf-courseband" "css_element"

  Scenario: A teacher sees the band without progress
    Given I log in as "teacher1"
    When I am on "Course one" course homepage
    Then ".sf-courseband" "css_element" should exist
    And ".sf-courseband-status" "css_element" should not exist
    And "body.sf-section-cards" "css_element" should exist

  Scenario: A teacher moves a section and adds an activity while editing
    Given I log in as "teacher1"
    And I am on "Course one" course homepage with editing mode on
    And ".sf-courseband-editing" "css_element" should exist
    When I open section "1" edit menu
    And I click on "Move" "link" in the "Section 1" "section"
    And I click on "Section 2" "link" in the "Move section" "dialogue"
    Then "Section 1" "section" should appear after "Section 2" "section"
    And I add a "page" activity to course "Course one" section "1" and I fill the form with:
      | Name | Reading three |
      | Page content | Text |
    And I should see "Reading three"
    And ".sf-courseband" "css_element" should exist

  Scenario: A teacher moves an activity and selects it in bulk while editing
    Given I log in as "teacher1"
    And I am on "Course one" course homepage with editing mode on
    When I open "Reading one" actions menu
    And I click on "Move" "link" in the "Reading one" activity
    And I click on "Reading two" "link" in the "Move activity" "dialogue"
    Then "Reading one" "activity" should appear after "Reading two" "activity"
    And I click on "Bulk actions" "button"
    And I click on "Select activity Reading one" "checkbox"
    And I should see "1 selected"

  Scenario: The floating buttons cover no control on a phone and while editing
    Given I change window size to "mobile"
    And I log in as "student1"
    When I am on "Course one" course homepage
    Then no floating button covers a control of the page
    And I change window size to "large"
    And I log out
    And I log in as "teacher1"
    And I am on "Course one" course homepage with editing mode on
    And no floating button covers a control of the page
