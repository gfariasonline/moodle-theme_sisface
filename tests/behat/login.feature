@theme @theme_sisface @javascript
Feature: Login in three models
  In order to enter the site
  As a visitor
  I need the same native forms inside each of the three login models

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | forcelogin | 0 |  |
      | enablemyhome | 1 |  |
      | registerauth | email |  |
      | logo | /logo.png | core_admin |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |

  Scenario Outline: Log in with the right password
    Given the following config values are set as admin:
      | loginvariant | <variant> | theme_sisface |
    When I visit "/login/index.php"
    Then "body.pagelayout-login #page.sf-login-<variant>" "css_element" should exist
    And ".login-layout-left" "css_element" should not exist
    And "#page .sf-login-logo img" "css_element" should exist
    And "(//div[@id='page']//img[contains(@src, '/core_admin/logo/')])[2]" "xpath_element" should not exist
    And "#loginlogo" "css_element" should not exist
    And I set the field "Username" to "student1"
    And I set the field "Password" to "student1"
    And I press "Log in"
    And I should see "Dashboard"

    Examples:
      | variant |
      | centre |
      | left |
      | split |

  Scenario Outline: A wrong password shows the error and allows another try
    Given the following config values are set as admin:
      | loginvariant | <variant> | theme_sisface |
    When I visit "/login/index.php"
    And I set the field "Username" to "student1"
    And I set the field "Password" to "not-the-password"
    And I press "Log in"
    Then I should see "Unable to log in"
    And "#loginerrormessage" "css_element" should be visible
    And "#page.sf-login-<variant>" "css_element" should exist
    And I set the field "Username" to "student1"
    And I set the field "Password" to "student1"
    And I press "Log in"
    And I should see "Dashboard"

    Examples:
      | variant |
      | centre |
      | left |
      | split |

  Scenario Outline: The password recovery page keeps the frame and has one title
    Given the following config values are set as admin:
      | loginvariant | <variant> | theme_sisface |
    When I visit "/login/index.php"
    And I click on "Forgot password?" "link"
    Then I should see "Forgotten password" in the ".sf-login-title" "css_element"
    And "#page.sf-login-<variant>" "css_element" should exist
    And ".login-layout-left" "css_element" should not exist
    And "(//h1)[2]" "xpath_element" should not exist
    And "(//div[@id='page']//img[contains(@src, '/core_admin/logo/')])[2]" "xpath_element" should not exist

    Examples:
      | variant |
      | centre |
      | left |
      | split |

  Scenario Outline: The sign up page opens in the same frame
    Given the following config values are set as admin:
      | loginvariant | <variant> | theme_sisface |
    When I visit "/login/index.php"
    And I click on "Sign up" "link"
    Then I should see "New account" in the "#region-main" "css_element"
    And "#page.sf-login-<variant>.is-signup" "css_element" should exist
    And ".login-layout-left" "css_element" should not exist
    And "(//h1)[2]" "xpath_element" should not exist

    Examples:
      | variant |
      | centre |
      | left |
      | split |

  Scenario Outline: Authentication instructions are visible once on a wide screen
    Given the following config values are set as admin:
      | loginvariant | <variant> | theme_sisface |
      | auth_instructions | Use your school account to enter. |  |
    And I change viewport size to "1280x900"
    When I visit "/login/index.php"
    Then I should see "Use your school account to enter."
    And ".sf-login-instructions" "css_element" should be visible
    And ".loginform .d-lg-none" "css_element" should not be visible
    And I change viewport size to "375x900"
    And ".loginform .d-lg-none" "css_element" should be visible
    And ".sf-login-instructions" "css_element" should not be visible

    Examples:
      | variant |
      | centre |
      | left |
      | split |
