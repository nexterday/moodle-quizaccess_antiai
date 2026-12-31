@mod @mod_quiz @quizaccess @quizaccess_antiai
Feature: Questions stay on the server until the browser has been checked
  In order to keep my questions out of answer collections
  As a teacher
  I need the quiz to stop when an answer extension is found

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | mira     | Mira      | Keller   |
    And the following "courses" exist:
      | fullname | shortname |
      | Botany   | BOT1      |
    And the following "course enrolments" exist:
      | user | course | role    |
      | mira | BOT1   | student |
    And the following "activities" exist:
      | activity | name        | course | idnumber | antiai_mode |
      | quiz     | Leaf test   | BOT1   | leaf     | 2                |
      | quiz     | Record test | BOT1   | record   | 1                |
    And the following "question categories" exist:
      | contextlevel    | reference | name |
      | Activity module | leaf      | Leaf |
    And the following "questions" exist:
      | questioncategory | qtype     | name  | questiontext          |
      | Leaf             | truefalse | Oak   | Oaks lose their leaves |
      | Leaf             | truefalse | Holly | Holly is evergreen    |
      | Leaf             | truefalse | Fern  | Ferns make seeds      |
    And quiz "Leaf test" contains the following questions:
      | question | page |
      | Oak      | 1    |
      | Holly    | 1    |
      | Fern     | 2    |
    And quiz "Record test" contains the following questions:
      | question | page |
      | Oak      | 1    |
      | Holly    | 1    |

  @javascript
  Scenario: A learner without the extension sees the questions after the check
    Given I am on the "Leaf test" "mod_quiz > View" page logged in as "mira"
    And I should see "Your browser is checked before questions are shown"
    When I press "Attempt quiz"
    And I wait until "Oaks lose their leaves" "text" exists
    And a script should not be able to fetch "Oaks lose their leaves" in the background
    And I click on "True" "radio" in the "Oaks lose their leaves" "question"
    And I press "Next page"
    Then I should see "Ferns make seeds"

  @javascript
  Scenario: The questions go when the extension appears, and the answers are kept
    Given I am on the "Leaf test" "mod_quiz > View" page logged in as "mira"
    And I press "Attempt quiz"
    And I wait until "Oaks lose their leaves" "text" exists
    And I click on "True" "radio" in the "Oaks lose their leaves" "question"
    When an answer extension adds its element to the page
    And I wait until "Oaks lose their leaves" "text" does not exist
    And I wait until "Oaks lose their leaves" "text" exists
    Then the field "True" matches value "1"

  @javascript
  Scenario: The questions go when a script answers them
    Given I am on the "Leaf test" "mod_quiz > View" page logged in as "mira"
    And I press "Attempt quiz"
    And I wait until "Oaks lose their leaves" "text" exists
    When a script answers every question on the page
    Then I wait until "Checking your browser" "text" exists

  @javascript
  Scenario: Recording never takes the questions away
    Given I am on the "Record test" "mod_quiz > View" page logged in as "mira"
    And I press "Attempt quiz"
    And I should see "Oaks lose their leaves"
    When an answer extension stores data in the browser
    And an answer extension adds its element to the page
    Then only the data of the answer extension should be deleted
    And I should see "Oaks lose their leaves"
