@theme @theme_sisface @javascript
Feature: Front page sections
  In order to present the site
  As a visitor or an administrator
  I need the sections around the native front page content, with the drawers still working

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | forcelogin | 0 |  |
      | enablemyhome | 1 |  |
      | defaulthomepage | 0 |  |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |

  Scenario: A visitor sees the introduction and the call to action
    When I visit "/?redirect=0"
    Then "#sf-intro.sf-section" "css_element" should be visible
    And "#sf-cta.sf-section" "css_element" should be visible
    And "#region-main" "css_element" should exist
    And the front page has no horizontal scroll and one h1

  Scenario: With the guests audience a student does not see the sections
    Given the following config values are set as admin:
      | sectionsaudience | guests | theme_sisface |
    When I log in as "student1"
    And I visit "/?redirect=0"
    Then "#region-main" "css_element" should exist
    And "#sf-intro" "css_element" should not exist
    And "#sf-cta" "css_element" should not exist

  Scenario: By default a student sees the sections
    When I log in as "student1"
    And I visit "/?redirect=0"
    Then "#sf-intro.sf-section" "css_element" should be visible
    And "#sf-cta.sf-section" "css_element" should be visible

  Scenario: An administrator edits the page and adds a block with the sections visible
    Given the following config values are set as admin:
      | sectionsaudience | all | theme_sisface |
    And I log in as "admin"
    And I visit "/?redirect=0"
    When I turn editing mode on
    And I add the "Text..." block
    And I set the field "Text block title" to "Front notice"
    And I set the field "Content" to "Shown beside the sections"
    And I press "Save changes"
    Then "#sf-intro.sf-section" "css_element" should be visible
    And "#sf-cta.sf-section" "css_element" should be visible
    And I should see "Front notice" in the "#theme_boost-drawers-blocks" "css_element"
    And I should see "Shown beside the sections" in the "#theme_boost-drawers-blocks" "css_element"
    And the front page has no horizontal scroll and one h1
