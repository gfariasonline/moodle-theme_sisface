@theme @theme_sisface @javascript
Feature: Front page FAQ
  In order to find quick answers
  As a visitor
  I need questions that open with the mouse or the keyboard, one at a time, without anything sticking out

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | forcelogin | 0 |  |
      | enablemyhome | 1 |  |
      | defaulthomepage | 0 |  |
      | frontpage | 6 |  |
      | frontpageloggedin | 6 |  |
      | faqcount | 3 | theme_sisface |
      | faqenabled | 1 | theme_sisface |
      | faqtitle | Frequently asked questions | theme_sisface |
      | faqquestion1 | First question | theme_sisface |
      | faqanswer1 | <p>First answer text</p> | theme_sisface |
      | faqquestion2 | Second question | theme_sisface |
      | faqanswer2 | <p>Second answer text</p> | theme_sisface |
      | faqquestion3 | Third question | theme_sisface |
      | faqanswer3 | <p>Third answer text</p> | theme_sisface |

  Scenario: A visitor opens a question with the keyboard only and the other answers stay closed
    When I visit "/?redirect=0"
    Then "#sf-faq.sf-section-faq" "css_element" should exist
    And I should see "Frequently asked questions" in the "#sf-faq h2" "css_element"
    And FAQ question 1 should be closed
    And FAQ question 2 should be closed
    And FAQ question 3 should be closed
    And the FAQ questions are at least 44 pixels high and stay inside the window
    # The last stop before the FAQ is the call to action; one Tab reaches the first question.
    When I set the focus on the "#sf-cta a:last-of-type" "css_element"
    And I press the tab key
    Then the focused element is "#sf-faq details:nth-of-type(1) summary" "css_element"
    When I press the enter key
    Then FAQ question 1 should be open
    And FAQ question 1 should show the answer "First answer text"
    And FAQ question 2 should be closed
    And FAQ question 3 should be closed
    When I press the tab key
    Then the focused element is "#sf-faq details:nth-of-type(2) summary" "css_element"
    When I press the space key
    Then FAQ question 2 should be open
    And FAQ question 2 should show the answer "Second answer text"
    And FAQ question 3 should be closed
    When I press the shift tab key
    And I press the enter key
    Then FAQ question 1 should be closed
    And FAQ question 2 should be open
    And the front page has no horizontal scroll and one h1

  Scenario: The FAQ is the last section, after the call to action
    When I visit "/?redirect=0"
    Then "#sf-cta" "css_element" should exist
    And "//section[@id='sf-cta']/following-sibling::section[@id='sf-faq']" "xpath_element" should exist

  Scenario: Wide content in an answer does not make the page scroll sideways
    Given the following config values are set as admin:
      | faqcount | 1 | theme_sisface |
      | faqanswer1 | <p>Wide answer</p><p>Averyveryveryveryveryveryveryveryveryveryveryveryveryveryveryveryveryveryverylongwordwithoutanyspace</p><img src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" width="2400" height="300" alt=""><table><tr><td>Column one is wide</td><td>Column two is wide</td><td>Column three is wide</td><td>Column four is wide</td><td>Column five</td></tr></table><iframe src="about:blank" width="1600" height="400" title="Frame"></iframe> | theme_sisface |
    When I change window size to "375x800"
    And I visit "/?redirect=0"
    And I click on "First question" "text" in the "#sf-faq" "css_element"
    Then FAQ question 1 should be open
    And FAQ question 1 should show the answer "Wide answer"
    And the FAQ questions are at least 44 pixels high and stay inside the window
    And the front page has no horizontal scroll and one h1

  Scenario: Without questions the section is not on the page
    Given the following config values are set as admin:
      | faqcount | 0 | theme_sisface |
    When I visit "/?redirect=0"
    Then "#sf-cta" "css_element" should exist
    And "#sf-faq" "css_element" should not exist

  Scenario: The section can be switched off
    Given the following config values are set as admin:
      | faqenabled | 0 | theme_sisface |
    When I visit "/?redirect=0"
    Then "#sf-cta" "css_element" should exist
    And "#sf-faq" "css_element" should not exist
