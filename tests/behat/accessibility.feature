@theme @theme_sisface @javascript
Feature: Accessibility bar of the theme
  In order to read and use the site in the way that suits me
  As a person using the site
  I need tools to adjust the presentation, without installing anything else

  Background:
    Given the following config values are set as admin:
      | theme | sisface |
      | forcelogin | 0 |
      | enablemyhome | 1 |
    And the following config values are set as admin:
      | enabled | 0 | local_sisaccessibility |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Ana | Souza | student1@example.com |
    And I change window size to "large"

  Scenario: Open from the top bar, keep a choice after reloading and reset it
    Given I log in as "student1"
    And I visit "/my/"
    And "#usernavigation #sf-a11y-navbar-launcher" "css_element" should be visible
    When I click on "#sf-a11y-navbar-launcher" "css_element"
    Then "#sf-a11y-panel[open]" "css_element" should exist
    When I click on "#sf-a11y-panel [data-tool='bold']" "css_element"
    Then "#sf-a11y-panel [data-tool='bold'][aria-pressed='true']" "css_element" should exist
    When I reload the page
    And I click on "#sf-a11y-navbar-launcher" "css_element"
    Then "#sf-a11y-panel [data-tool='bold'][aria-pressed='true']" "css_element" should exist
    When I click on "#sf-a11y-panel .sf-a11y-reset" "css_element"
    Then "#sf-a11y-panel [data-tool='bold'][aria-pressed='false']" "css_element" should exist

  Scenario: Open with Alt+A, close with Escape and get the focus back on the icon
    Given I log in as "student1"
    And I visit "/my/"
    And "#sf-a11y-navbar-launcher" "css_element" should be visible
    When I press the alt a key
    Then "#sf-a11y-panel[open]" "css_element" should exist
    When I press the escape key
    Then "#sf-a11y-panel[open]" "css_element" should not exist
    And the focused element is "#sf-a11y-navbar-launcher" "css_element"

  Scenario: The login page has the floating button
    Given I visit "/login/index.php"
    And "#page.sf-login" "css_element" should exist
    When I click on "#sf-a11y-root .sf-a11y-launcher" "css_element"
    Then "#sf-a11y-panel[open]" "css_element" should exist
    When I press the escape key
    Then "#sf-a11y-panel[open]" "css_element" should not exist
    And the focused element is "#sf-a11y-root .sf-a11y-launcher" "css_element"

  Scenario: The installed plugin keeps its own bar and the theme stays quiet
    Given the plugin local_sisaccessibility is installed
    And the following config values are set as admin:
      | enabled | 1 | local_sisaccessibility |
    And I log in as "student1"
    When I visit "/my/"
    Then "body.sf-has-rail" "css_element" should exist
    And "#sf-a11y-root" "css_element" should not exist
    And "#sf-a11y-navbar-launcher" "css_element" should not exist
