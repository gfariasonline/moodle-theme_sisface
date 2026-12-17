@theme @theme_sisface @javascript @_file_upload
Feature: Export and import of the theme settings
  In order to copy the look of a site to another or restore it
  As an administrator
  I need to send a settings file, see what would change, and save it only after confirming

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | faqtitle | Old title | theme_sisface |
      | sliderautoplay | 0 | theme_sisface |
    And I log in as "admin"

  Scenario: The tab warns that files are not exported and links to the two pages
    When I visit "/admin/settings.php?section=themesettingsisface"
    And I click on "Export and import" "link" in the ".nav-tabs" "css_element"
    Then ".sf-settings-transfer" "css_element" should exist
    And I should see "Uploaded files are not exported" in the ".sf-settings-transfer" "css_element"
    And "Export settings" "link" should be visible
    And I click on "Import settings" "link"
    And I should see "Choose a settings file exported from this theme"
    And I should see "Uploaded files are not exported"

  Scenario: Nothing is saved until the preview is confirmed, and cancelling keeps the settings as they were
    When I visit "/theme/sisface/import.php"
    And I upload "theme/sisface/tests/fixtures/settings_import.json" file to "Settings file" filemanager
    And I press "Review the file"
    Then ".sf-import-preview" "css_element" should exist
    And I should see "To change: 4" in the ".sf-import-preview" "css_element"
    And I should see "Imported questions" in the "Settings that will change" "table"
    And I should see "faqtitle" in the "Settings that will change" "table"
    And I should see "sliderinterval" in the "Settings with a value that is not valid" "table"
    And I should see "navbarlogo" in the "Ignored settings" "table"
    And I should see "nosuchsetting" in the "Ignored settings" "table"
    When I visit "/admin/settings.php?section=themesettingsisface"
    Then the field with xpath "//input[@name='s_theme_sisface_faqtitle']" matches value "Old title"
    When I visit "/theme/sisface/import.php"
    And I upload "theme/sisface/tests/fixtures/settings_import.json" file to "Settings file" filemanager
    And I press "Review the file"
    And I press "Cancel"
    Then I should see "Choose a settings file exported from this theme"
    When I visit "/admin/settings.php?section=themesettingsisface"
    Then the field with xpath "//input[@name='s_theme_sisface_faqtitle']" matches value "Old title"

  Scenario: Confirming saves the values that are valid
    When I visit "/theme/sisface/import.php"
    And I upload "theme/sisface/tests/fixtures/settings_import.json" file to "Settings file" filemanager
    And I press "Review the file"
    And I press "Confirm and import"
    Then I should see "Settings imported: 4"
    And the field with xpath "//input[@name='s_theme_sisface_faqtitle']" matches value "Imported questions"

  Scenario: A file from another theme is refused and nothing is saved
    When I visit "/theme/sisface/import.php"
    And I upload "theme/sisface/tests/fixtures/settings_wrong_component.json" file to "Settings file" filemanager
    And I press "Review the file"
    Then I should see "The file was not exported from this theme."
    And ".sf-import-preview" "css_element" should not exist
    When I visit "/admin/settings.php?section=themesettingsisface"
    Then the field with xpath "//input[@name='s_theme_sisface_faqtitle']" matches value "Old title"

  Scenario: SCSS that the compiler refuses is listed as not valid and is not saved
    When I visit "/theme/sisface/import.php"
    And I upload "theme/sisface/tests/fixtures/settings_import_scss.json" file to "Settings file" filemanager
    And I press "Review the file"
    Then I should see "To change: 1" in the ".sf-import-preview" "css_element"
    And I should see "scss" in the "Settings with a value that is not valid" "table"
    And I should see "does not compile" in the "Settings with a value that is not valid" "table"
    When I press "Confirm and import"
    Then I should see "Settings imported: 1"
    When I visit "/admin/settings.php?section=themesettingsisface"
    Then the field with xpath "//input[@name='s_theme_sisface_faqtitle']" matches value "Imported questions"

  Scenario: Confirming, cancelling and downloading are refused when asked from an address
    When I visit "/theme/sisface/import.php?confirm=1&token=abc"
    Then I should see "This action can only be sent with the buttons of the page."
    And I should see "Choose a settings file exported from this theme"
    When I visit "/theme/sisface/import.php?cancel=1"
    Then I should see "This action can only be sent with the buttons of the page."
    When I visit "/theme/sisface/export.php?download=1"
    Then I should see "This action can only be sent with the buttons of the page."
    And "Download the settings file" "button" should exist
