@theme @theme_sisface @javascript
Feature: Front page banner
  In order to present the site
  As a visitor
  I need a banner whose slides I can change with the mouse or the keyboard, and that never moves by itself unless asked

  Background:
    Given the following config values are set as admin:
      | theme | sisface |  |
      | forcelogin | 0 |  |
      | enablemyhome | 1 |  |
      | defaulthomepage | 0 |  |
      | frontpage | 6 |  |
      | frontpageloggedin | 6 |  |

  Scenario: A single slide has no controls
    Given the following config values are set as admin:
      | slidercount | 1 | theme_sisface |
      | slide1title | The only slide | theme_sisface |
      | slide1text | Plain text of the only slide | theme_sisface |
    When I visit "/?redirect=0"
    Then "#sf-hero.sf-hero" "css_element" should be visible
    And I should see "The only slide" in the "#sf-hero h2" "css_element"
    And "#sf-hero .sf-hero-arrow" "css_element" should not exist
    And "#sf-hero .carousel-indicators" "css_element" should not exist
    And "#sf-hero .sf-hero-pause" "css_element" should not exist
    And the banner image is decoration and loaded
    And the front page has no horizontal scroll and one h1

  Scenario: A visitor moves to the next slide with the button
    Given the following config values are set as admin:
      | slidercount | 3 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
      | slide3title | Third slide | theme_sisface |
    When I visit "/?redirect=0"
    Then the banner shows slide 1 of 3 titled "First slide"
    And "#sf-hero .sf-hero-pause" "css_element" should not exist
    When I press "Next slide"
    Then the banner shows slide 2 of 3 titled "Second slide"
    When I press "Go to slide 3 of 3"
    Then the banner shows slide 3 of 3 titled "Third slide"
    When I press "Next slide"
    Then the banner shows slide 1 of 3 titled "First slide"
    And the front page has no horizontal scroll and one h1

  Scenario: A visitor moves between slides with the keyboard
    Given the following config values are set as admin:
      | slidercount | 3 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
      | slide3title | Third slide | theme_sisface |
    When I visit "/?redirect=0"
    And I set the focus on the "Next slide" "button"
    And I press the right key
    Then the banner shows slide 2 of 3 titled "Second slide"
    When I press the right key
    Then the banner shows slide 3 of 3 titled "Third slide"
    When I press the left key
    Then the banner shows slide 2 of 3 titled "Second slide"
    When I set the focus on the "Previous slide" "button"
    And I press enter
    Then the banner shows slide 1 of 3 titled "First slide"
    And the banner controls are at least 24 pixels wide and high

  Scenario: The slides change by themselves when asked and the pause button stops it for good
    Given the following config values are set as admin:
      | slidercount | 3 | theme_sisface |
      | sliderautoplay | 1 | theme_sisface |
      | sliderinterval | 5 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
      | slide3title | Third slide | theme_sisface |
    When I visit "/?redirect=0"
    Then the banner announces slide changes "no"
    And "Pause automatic slide change" "button" should exist
    And the banner shows slide 2 of 3 titled "Second slide" within 9 seconds
    When I press "Pause automatic slide change"
    Then "Start automatic slide change" "button" should exist
    And the banner announces slide changes "yes"
    # A click on an arrow must not start the timer again, and neither must the pointer leaving the banner.
    When I press "Next slide"
    Then the banner shows slide 3 of 3 titled "Third slide"
    And the banner stays on slide 3 for 7 seconds
    # The pointer is still over the banner, which holds it; moving away lets it go on.
    When I press "Start automatic slide change"
    And I hover "#region-main" "css_element"
    Then the banner shows slide 1 of 3 titled "First slide" within 9 seconds
    And the banner announces slide changes "no"

  Scenario: Without automatic change the slides stay where they are
    Given the following config values are set as admin:
      | slidercount | 2 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
    When I visit "/?redirect=0"
    Then "#sf-hero" "css_element" should exist
    And "Pause automatic slide change" "button" should not exist
    And the banner stays on slide 1 for 7 seconds

  Scenario: Automatic change holds while focus is inside the banner
    Given the following config values are set as admin:
      | slidercount | 2 | theme_sisface |
      | sliderautoplay | 1 | theme_sisface |
      | sliderinterval | 5 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
    When I visit "/?redirect=0"
    And I set the focus on the "Next slide" "button"
    Then the banner stays on slide 1 for 7 seconds
    # The pause button itself does not hold the slides, so they go on.
    When I set the focus on the "Pause automatic slide change" "button"
    And I hover "#region-main" "css_element"
    Then the banner shows slide 2 of 2 titled "Second slide" within 9 seconds

  Scenario: Automatic change holds while the pointer is over the banner
    Given the following config values are set as admin:
      | slidercount | 2 | theme_sisface |
      | sliderautoplay | 1 | theme_sisface |
      | sliderinterval | 5 | theme_sisface |
      | slide1title | First slide | theme_sisface |
      | slide2title | Second slide | theme_sisface |
    When I visit "/?redirect=0"
    And I hover "#sf-hero .sf-hero-title" "css_element"
    Then the banner stays on slide 1 for 7 seconds
    When I hover "#region-main" "css_element"
    Then the banner shows slide 2 of 2 titled "Second slide" within 9 seconds
