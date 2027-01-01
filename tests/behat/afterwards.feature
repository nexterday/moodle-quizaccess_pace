@mod @mod_quiz @quizaccess @quizaccess_pace @javascript @accessibility
Feature: Seeing where the time of a quiz went
  In order to plan better next time
  As a student or a teacher
  I need to see how long the questions took

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | petra    | Petra     | Vogt     |
      | ines     | Ines      | Tutor    |
      | jonas    | Jonas     | Brandt   |
      | mira     | <b>Mira   | A & B    |
    And the following "courses" exist:
      | fullname      | shortname |
      | Electronics 1 | EL1       |
    And the following "course enrolments" exist:
      | user  | course | role           |
      | petra | EL1    | editingteacher |
      | ines  | EL1    | teacher        |
      | jonas | EL1    | student        |
      | mira  | EL1    | student        |
    And the following "activities" exist:
      | activity | name     | course | idnumber | timelimit | pace_preset | groupmode |
      | quiz     | Circuits | EL1    | circuits | 3600      | coach       | 1         |
    And the following "question categories" exist:
      | contextlevel    | reference | name |
      | Activity module | circuits  | Exam |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext          |
      | Exam             | truefalse | Q1   | A coil stores energy. |
      | Exam             | truefalse | Q2   | A diode is a wire.    |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | EL1    | A        |
      | Group B | EL1    | B        |
    And the following "group members" exist:
      | user | group |
      | ines | A     |
    And quiz "Circuits" contains the following questions:
      | question | page | maxmark |
      | Q1       | 1    | 1       |
      | Q2       | 2    | 2       |
    And user "mira" has attempted "Circuits" with responses:
      | slot | response |
      | 1    | True     |

  Scenario: A student looks back at an attempt
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "jonas"
    And I press "Attempt quiz"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I set the field "True" to "1"
    And I wait "2" seconds
    And I press "Next page"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    When I follow "Look back: where the time went"
    Then I should see "You see how long each question was on the screen"
    And I should see "18:00" in the "1" "table_row"
    And I should see "0 of 2" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards
    And I am on the "Circuits" "mod_quiz > View" page
    And I should see "Look back at the time of your last attempt"
    And I should not see "Weights and milestones"

  Scenario: A teacher sees figures only from five people on
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "petra"
    When I follow "Time per question"
    Then I should see "Figures appear as soon as 5 people have finished the quiz."
    And I should not see "Download"
    And the "region-main" "region" should meet accessibility standards

  Scenario: A tutor is offered the own group only
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "ines"
    When I follow "Time per question"
    Then I should see "Group A" in the "region-main" "region"
    And I should not see "Group B"
    And I should not see "All participants"
    And I should not see "Weights and milestones"
