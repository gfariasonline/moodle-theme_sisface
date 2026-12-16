@theme @theme_sisface
Feature: VLibras of the theme
  In order to read the site in Brazilian Sign Language
  As an administrator
  I need the theme to load VLibras only when I turn it on, and never where passwords are typed or the site is administered

  # No scenario runs JavaScript: only the printed page is checked, and nothing is asked of the outside service.

  Background:
    Given the following config values are set as admin:
      | theme | sisface |
      | forcelogin | 0 |
      | enablemyhome | 1 |
    And the following config values are set as admin:
      | enabled | 0 | local_vlibras |
      | enabled | 0 | local_sisaccessibility |

  Scenario: Off by default
    Given I log in as "admin"
    When I visit "/my/"
    Then "#sf-a11y-root" "css_element" should exist
    And "script#sf-vlibras" "css_element" should not exist

  Scenario: Turned on, it is loaded with the chosen side and avatar, except on sign in, account and administration pages
    Given the following config values are set as admin:
      | vlibrasenabled  | 1     | theme_sisface |
      | vlibrasposition | L     | theme_sisface |
      | vlibrasavatar   | guga  | theme_sisface |
    When I visit "/login/index.php"
    Then "#sf-a11y-root" "css_element" should exist
    And "script#sf-vlibras" "css_element" should not exist
    When I log in as "admin"
    And I visit "/my/"
    Then "body.sf-vlibras-left" "css_element" should exist
    And "script#sf-vlibras[data-position='L'][data-avatar='guga']" "css_element" should exist
    When I visit "/user/edit.php"
    Then "script#sf-vlibras" "css_element" should not exist
    When I visit "/admin/search.php"
    Then "script#sf-vlibras" "css_element" should not exist
    When I visit "/report/security/index.php"
    Then "script#sf-vlibras" "css_element" should not exist
    When I visit "/cohort/index.php"
    Then "script#sf-vlibras" "css_element" should not exist
