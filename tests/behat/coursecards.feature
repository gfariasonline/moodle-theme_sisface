@theme @theme_sisface @javascript
Feature: Course cards on the front page
  In order to choose a course
  As a visitor or a student
  I need cards with a price on the front page, without courses I may not see

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | forcelogin | 0 |  |
      | enablemyhome | 1 |  |
      | defaulthomepage | 0 |  |
      | frontpage | 6 |  |
      | frontpageloggedin | 6 |  |
      | enrol_plugins_enabled | manual,self,fee |  |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | summary | visible |
      | Open course | OPEN | An open course | 1 |
      | Secret course | SECRET | A hidden course | 0 |
    And I set the paid enrolment "100.00" "BRL" in "OPEN"

  Scenario: A visitor sees a card with the price and a link to the course
    When I visit "/?redirect=0"
    Then "#frontpage-available-course-list .sf-course-card[data-type='1']" "css_element" should be visible
    And I should see "Open course" in the "#frontpage-available-course-list" "css_element"
    And I should see "Price" in the "#frontpage-available-course-list .sf-course-price" "css_element"
    And I should see "100.00" in the "#frontpage-available-course-list .sf-course-price" "css_element"
    And I should not see "Secret course"
    And the front page has no horizontal scroll and one h1
    And "#frontpage-available-course-list .sf-course-link[href*='/course/view.php?id=']" "css_element" should exist

  Scenario: A student does not see a hidden course
    When I log in as "student1"
    And I visit "/?redirect=0"
    Then "#frontpage-available-course-list .sf-course-card" "css_element" should be visible
    And I should not see "Secret course"

  Scenario: A student follows the card to the enrolment page
    When I log in as "student1"
    And I visit "/?redirect=0"
    And I click on "Open course" "link" in the "#frontpage-available-course-list" "css_element"
    Then the current page is the enrolment page of the course "OPEN"
    And I should see "100.00"
